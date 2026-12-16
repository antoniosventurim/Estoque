<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Movement;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseListItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PurchaseRequestService
{
    /**
     * Lista paginada de solicitações com busca por produto e filtro de status.
     */
    public function search(string $search, string $status): LengthAwarePaginator
    {
        return PurchaseRequest::with(['user', 'items.product'])
            ->withCount('items')
            ->orderByDesc('id')
            ->when(
                in_array($status, [PurchaseRequest::STATUS_PENDING, PurchaseRequest::STATUS_PARTIAL, PurchaseRequest::STATUS_DELIVERED], true),
                fn ($query) => $query->where('status', $status)
            )
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('items.product', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                });
            })
            ->paginate(10)
            ->withQueryString();
    }

    /**
     * Contagem de solicitações por status para os atalhos da listagem.
     *
     * @return array{pending: int, partial: int, delivered: int}
     */
    public function statusCounts(): array
    {
        $counts = PurchaseRequest::query()
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'pending' => (int) ($counts[PurchaseRequest::STATUS_PENDING] ?? 0),
            'partial' => (int) ($counts[PurchaseRequest::STATUS_PARTIAL] ?? 0),
            'delivered' => (int) ($counts[PurchaseRequest::STATUS_DELIVERED] ?? 0),
        ];
    }

    /**
     * Gera uma solicitação de compra a partir dos produtos com estoque baixo
     * e dos itens adicionados manualmente à lista de compra.
     *
     * Os itens de `purchase_list_items` **permanecem** na lista durante toda a
     * solicitação — o badge da tabela passa a exibir "Aguardando recebimento".
     * Eles só saem quando o item é recebido (`deliver`) ou quando a lista é
     * editada pelo usuário.
     *
     * @param  array<int|string, int>  $quantities  quantidades personalizadas por product_id
     * @param  array<int>  $productIds  whitelist de produtos marcados no modal — os demais não entram
     */
    public function generate(?string $note, array $quantities = [], array $productIds = []): PurchaseRequest
    {
        $selected = array_map('intval', $productIds);

        $openProductIds = PurchaseRequestItem::whereHas('request', function ($q) {
            $q->whereIn('status', [PurchaseRequest::STATUS_PENDING, PurchaseRequest::STATUS_PARTIAL]);
        })->pluck('product_id');

        $products = Product::with('unitModel')
            ->where('is_active', true)
            ->whereColumn('stock', '<=', 'min_stock')
            ->whereNotIn('id', $openProductIds)
            ->whereIn('id', $selected)
            ->orderBy('name')
            ->get();

        // Itens manuais da lista (mesmo acima do mínimo); ignora produto excluído, inativo, pendente e não marcado.
        $manualItems = PurchaseListItem::with('product')
            ->whereHas('product')
            ->whereIn('product_id', $selected)
            ->get()
            ->reject(fn (PurchaseListItem $item) => $openProductIds->contains($item->product_id)
                || ! $item->product->is_active)
            ->keyBy('product_id');

        if ($products->isEmpty() && $manualItems->isEmpty()) {
            throw new DomainException('Nenhum produto novo para solicitar. Verifique as solicitações pendentes.');
        }

        $items = [];

        foreach ($products as $product) {
            $default = $this->defaultQuantity($product, $manualItems->get($product->id));

            $qty = array_key_exists($product->id, $quantities)
                ? min((int) $quantities[$product->id], $default)
                : $default;

            if ($qty <= 0) {
                continue;
            }

            $items[] = ['product_id' => $product->id, 'quantity' => $qty];
        }

        foreach ($manualItems as $item) {
            if (in_array($item->product_id, array_column($items, 'product_id'), true)) {
                continue;
            }

            $default = max(1, (int) $item->quantity);

            $qty = array_key_exists($item->product_id, $quantities)
                ? min((int) $quantities[$item->product_id], $default)
                : $default;

            if ($qty <= 0) {
                continue;
            }

            $items[] = ['product_id' => $item->product_id, 'quantity' => $qty];
        }

        if (empty($items)) {
            throw new DomainException('Selecione ao menos um item para gerar a solicitação.');
        }

        return DB::transaction(function () use ($items, $note) {
            $purchaseRequest = PurchaseRequest::create([
                'user_id' => auth()->id(),
                'status' => PurchaseRequest::STATUS_PENDING,
                'note' => $note,
            ]);

            foreach ($items as $item) {
                $purchaseRequest->items()->create($item);
            }

            return $purchaseRequest;
        });
    }

    /**
     * Recebe uma solicitação (total ou parcial) e atualiza o estoque.
     *
     * @param  array<int|string, int>|null  $receivedInput  quantidades recebidas por item id
     * @param  array<int|string, string>  $expirationDates  validade por item id (lote criado automaticamente)
     * @return bool true se o recebimento ficou parcial
     */
    public function deliver(PurchaseRequest $purchaseRequest, ?array $receivedInput = null, array $expirationDates = []): bool
    {
        if (! $purchaseRequest->isReceivable()) {
            throw new DomainException('Esta solicitação já foi recebida.');
        }

        $purchaseRequest->load('items.product.category');
        $hasPartialInput = $receivedInput !== null;
        $receivedInput = $receivedInput ?? [];

        $partial = false;

        DB::transaction(function () use ($purchaseRequest, $receivedInput, $hasPartialInput, $expirationDates, &$partial) {
            foreach ($purchaseRequest->items as $item) {
                $missing = $item->missing_quantity;

                if ($missing <= 0) {
                    continue;
                }

                $qty = $hasPartialInput
                    ? min((int) ($receivedInput[$item->id] ?? 0), $missing)
                    : $missing;

                if ($qty <= 0) {
                    $partial = true;

                    continue;
                }

                $product = $item->product;
                $expirationDate = $expirationDates[$item->id] ?? null;
                $before = $product->stock;
                $product->update(['stock' => $before + $qty]);

                Movement::create([
                    'product_id' => $product->id,
                    'type' => Movement::TYPE_IN,
                    'quantity' => $qty,
                    'stock_before' => $before,
                    'stock_after' => $product->stock,
                    'user_id' => auth()->id(),
                    'expiration_date' => $expirationDate,
                ]);

                if ($expirationDate !== null) {
                    ProductBatch::create([
                        'product_id' => $product->id,
                        'quantity' => $qty,
                        'remaining' => $qty,
                        'expiration_date' => $expirationDate,
                        'received_at' => now(),
                    ]);
                }

                $item->update(['received_quantity' => $item->received_quantity + $qty]);

                // Sincroniza a lista de compra: falta restante ou saída do item.
                $listItem = PurchaseListItem::where('product_id', $item->product_id)->first();

                if ($item->missing_quantity > 0) {
                    $partial = true;
                    $listItem?->update(['quantity' => $item->missing_quantity]);
                } else {
                    $listItem?->delete();
                }
            }

            $complete = $purchaseRequest->items->fresh()->every(fn (PurchaseRequestItem $item) => $item->isFullyReceived());

            $purchaseRequest->update([
                'status' => $complete ? PurchaseRequest::STATUS_DELIVERED : PurchaseRequest::STATUS_PARTIAL,
                'delivered_at' => $complete ? ($purchaseRequest->delivered_at ?? now()) : $purchaseRequest->delivered_at,
                'delivered_by' => $complete ? auth()->id() : $purchaseRequest->delivered_by,
            ]);
        });

        return $partial;
    }

    public function destroy(PurchaseRequest $purchaseRequest): void
    {
        if (! $purchaseRequest->isPending()) {
            throw new DomainException('Solicitações recebidas não podem ser excluídas.');
        }

        $items = $purchaseRequest->items()->get();

        DB::transaction(function () use ($purchaseRequest, $items) {
            $purchaseRequest->delete();

            $this->restoreListItems($items);
        });
    }

    /**
     * Remove um item de uma solicitação pendente ou parcial.
     *
     * Itens com qualquer quantidade já recebida (parciais) não podem ser
     * removidos; apenas os que ainda têm `received_quantity = 0`.
     *
     * O produto volta à lista de compra automaticamente apenas se estiver
     * com estoque baixo (`stock <= min_stock`) — o cálculo da própria lista
     * já o traz de volta. Produtos acima do mínimo não têm row recriada.
     *
     * Se for o último item restante, a solicitação inteira é excluída.
     */
    public function destroyItem(PurchaseRequest $purchaseRequest, PurchaseRequestItem $item): void
    {
        if (! $purchaseRequest->isReceivable()) {
            throw new DomainException('Itens só podem ser removidos de solicitações pendentes ou parciais.');
        }

        if ($item->purchase_request_id !== $purchaseRequest->id) {
            throw new DomainException('Este item não pertence a esta solicitação.');
        }

        if ($item->received_quantity > 0) {
            throw new DomainException('Itens parcialmente recebidos não podem ser removidos.');
        }

        DB::transaction(function () use ($purchaseRequest, $item) {
            $item->delete();

            if ($purchaseRequest->items()->count() === 0) {
                $purchaseRequest->delete();
            }
        });
    }

    /**
     * Garante que, ao excluir a solicitação, os produtos dela voltem à lista
     * de compra — inclusive os acima do mínimo, que só aparecem quando existe
     * um `purchase_list_items`.
     *
     * Produtos abaixo do mínimo são ignorados: o cálculo automático da lista
     * já os traz de volta. Itens já listados (comportamento normal do fluxo)
     * também são ignorados para não duplicar.
     *
     * @param  \Illuminate\Support\Collection<int, PurchaseRequestItem>  $items
     */
    private function restoreListItems(iterable $items): void
    {
        $items = collect($items);

        if ($items->isEmpty()) {
            return;
        }

        $openProductIds = PurchaseRequestItem::whereHas('request', function ($q) {
            $q->whereIn('status', [PurchaseRequest::STATUS_PENDING, PurchaseRequest::STATUS_PARTIAL]);
        })->pluck('product_id');

        $listedProductIds = PurchaseListItem::pluck('product_id');

        $products = Product::query()
            ->whereIn('id', $items->pluck('product_id'))
            ->where('is_active', true)
            ->whereNotIn('id', $openProductIds)
            ->whereNotIn('id', $listedProductIds)
            ->whereColumn('stock', '>', 'min_stock')
            ->get();

        $quantities = $items->keyBy('product_id');

        foreach ($products as $product) {
            PurchaseListItem::create([
                'product_id' => $product->id,
                'quantity' => max(1, (int) $quantities[$product->id]->quantity),
                'user_id' => auth()->id(),
            ]);
        }
    }

    private function defaultQuantity(Product $product, ?PurchaseListItem $manualItem = null): int
    {
        if ($manualItem !== null) {
            return max(1, (int) $manualItem->quantity);
        }

        if ($product->quantity_to_order > 0) {
            return $product->quantity_to_order;
        }

        return max(1, $product->min_stock - $product->stock);
    }
}
