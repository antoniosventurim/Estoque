<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Product;
use App\Models\PurchaseListItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class PurchaseListService
{
    /**
     * Dados da página da lista de compra: linhas (automáticas + manuais),
     * produtos próximos ao mínimo (adição manual) e candidatos do modal de geração.
     *
     * @return array{
     *     rows: Collection<int, array{product: Product, manual: ?PurchaseListItem}>,
     *     pendingProductIds: Collection<int, int>,
     *     nearProducts: Collection<int, Product>,
     *     generateRows: Collection<int, array{product: Product, quantity: int, manual: bool}>
     * }
     */
    public function listing(): array
    {
        $alertMargin = (int) Setting::get('alerta_estoque_acima_minimo', 30);

        $openProductIds = PurchaseRequestItem::whereHas('request', function ($q) {
            $q->whereIn('status', [PurchaseRequest::STATUS_PENDING, PurchaseRequest::STATUS_PARTIAL]);
        })->pluck('product_id');

        $manualItems = PurchaseListItem::with(['product.category', 'product.unitModel'])
            ->get()
            ->filter(fn (PurchaseListItem $item) => $item->product !== null && $item->product->is_active)
            ->values();
        $manualProductIds = $manualItems->pluck('product_id');

        // Abaixo do mínimo (automática), sem duplicar os itens manuais da lista.
        $lowStock = Product::with('category', 'unitModel')
            ->where('is_active', true)
            ->whereColumn('stock', '<=', 'min_stock')
            ->whereNotIn('id', $manualProductIds)
            ->orderBy('name')
            ->get();

        $rows = $lowStock
            ->map(fn (Product $product) => ['product' => $product, 'manual' => null])
            ->concat($manualItems->map(fn (PurchaseListItem $item) => ['product' => $item->product, 'manual' => $item]))
            ->values();

        // Próximos ao mínimo, elegíveis à adição manual (exclui pendentes e já listados).
        $nearProducts = Product::with('category', 'unitModel')
            ->where('is_active', true)
            ->where('min_stock', '>', 0)
            ->whereColumn('stock', '>', 'min_stock')
            ->whereRaw('stock * 100 <= min_stock * (100 + ?)', [$alertMargin])
            ->whereNotIn('id', $openProductIds)
            ->whereNotIn('id', $manualProductIds)
            ->orderBy('name')
            ->get();

        // Itens do modal de geração: abaixo do mínimo (não pendentes) + manuais (não pendentes).
        $generateRows = $lowStock
            ->reject(fn (Product $product) => $openProductIds->contains($product->id))
            ->map(fn (Product $product) => [
                'product' => $product,
                'quantity' => $product->quantity_to_order > 0 ? $product->quantity_to_order : max(1, $product->min_stock - $product->stock),
                'manual' => false,
            ])
            ->concat(
                $manualItems
                    ->reject(fn (PurchaseListItem $item) => $openProductIds->contains($item->product_id))
                    ->map(fn (PurchaseListItem $item) => [
                        'product' => $item->product,
                        'quantity' => max(1, (int) $item->quantity),
                        'manual' => true,
                    ])
            )
            ->sortBy('product.name')
            ->values();

        return [
            'rows' => $rows,
            'pendingProductIds' => $openProductIds,
            'nearProducts' => $nearProducts,
            'generateRows' => $generateRows,
        ];
    }

    /**
     * Adição em lote pelo modal de geração: só produtos acima do mínimo,
     * ativos e ainda não listados.
     *
     * @return int quantidade de itens realmente adicionados
     */
    public function addItems(array $productIds, array $quantities): int
    {
        $listedIds = PurchaseListItem::whereIn('product_id', $productIds)->pluck('product_id');

        $candidates = Product::whereIn('id', $productIds)
            ->where('is_active', true)
            ->whereNotIn('id', $listedIds)
            ->whereColumn('stock', '>', 'min_stock')
            ->get();

        return $this->attachItems($candidates, $quantities, false);
    }

    /**
     * Adição manual de itens buscados: qualquer produto ativo ainda não listado.
     *
     * @return int quantidade de itens realmente adicionados
     */
    public function addManual(array $productIds, array $quantities): int
    {
        $listedIds = PurchaseListItem::whereIn('product_id', $productIds)->pluck('product_id');

        $candidates = Product::whereIn('id', $productIds)
            ->where('is_active', true)
            ->whereNotIn('id', $listedIds)
            ->get();

        return $this->attachItems($candidates, $quantities, true);
    }

    /**
     * Busca de produtos para o modal de adição manual (mínimo de 2 caracteres).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function searchProducts(string $query): Collection
    {
        if (mb_strlen($query) < 2) {
            return collect();
        }

        $listedIds = PurchaseListItem::pluck('product_id');

        return Product::with('unitModel')
            ->where('is_active', true)
            ->whereNotIn('id', $listedIds)
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('barcode', 'like', "%{$query}%");
            })
            ->orderBy('name')
            ->limit(15)
            ->get()
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'barcode' => $product->barcode,
                'stock' => $product->stock,
                'min_stock' => $product->min_stock,
                'max_stock' => $product->max_stock,
                'unit' => $product->unitModel?->name ?? $product->unit,
                'category' => $product->category?->name,
                'quantity' => max(1, $product->quantity_to_order),
            ]);
    }

    /**
     * Remove um item manual da lista de compra.
     *
     * @throws DomainException quando o item está aguardando recebimento
     */
    public function destroyItem(int $id): void
    {
        $item = PurchaseListItem::findOrFail($id);

        $isPending = PurchaseRequestItem::where('product_id', $item->product_id)
            ->whereHas('request', function ($q) {
                $q->whereIn('status', [PurchaseRequest::STATUS_PENDING, PurchaseRequest::STATUS_PARTIAL]);
            })
            ->exists();

        if ($isPending) {
            throw new DomainException('Este item está aguardando recebimento. Exclua a solicitação para removê-lo da lista.');
        }

        $item->delete();
    }

    /**
     * @param  EloquentCollection<int, Product>  $candidates
     * @return int quantidade de itens criados
     */
    private function attachItems(EloquentCollection $candidates, array $quantities, bool $fallbackToAutoQuantity): int
    {
        $added = 0;

        foreach ($candidates as $product) {
            $quantity = (int) ($quantities[$product->id] ?? 0);

            if ($quantity < 1) {
                if (! $fallbackToAutoQuantity) {
                    continue;
                }

                $quantity = max(1, $product->quantity_to_order);
            }

            PurchaseListItem::firstOrCreate(
                ['product_id' => $product->id],
                ['quantity' => $quantity, 'user_id' => auth()->id()]
            );

            $added++;
        }

        return $added;
    }
}
