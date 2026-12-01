<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Movement;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseListItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use Illuminate\Support\Facades\DB;

class PurchaseRequestService
{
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
     */
    public function generate(?string $note, array $quantities = []): PurchaseRequest
    {
        $openProductIds = PurchaseRequestItem::whereHas('request', function ($q) {
            $q->whereIn('status', [PurchaseRequest::STATUS_PENDING, PurchaseRequest::STATUS_PARTIAL]);
        })->pluck('product_id');

        $products = Product::with('unitModel')
            ->where('is_active', true)
            ->whereColumn('stock', '<=', 'min_stock')
            ->whereNotIn('id', $openProductIds)
            ->orderBy('name')
            ->get();

        // Itens manuais da lista (mesmo acima do mínimo); ignora produto excluído, inativo e pendente.
        $manualItems = PurchaseListItem::with('product')
            ->whereHas('product')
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
            throw new DomainException('Nenhum item selecionado para solicitar. Informe ao menos uma quantidade maior que zero.');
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
