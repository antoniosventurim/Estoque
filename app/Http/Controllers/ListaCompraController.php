<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurchaseListAddRequest;
use App\Models\Product;
use App\Models\PurchaseListItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ListaCompraController extends Controller
{
    public function index(): View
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

        return view('lista-compra', [
            'rows' => $rows,
            'pendingProductIds' => $openProductIds,
            'nearProducts' => $nearProducts,
            'generateRows' => $generateRows,
        ]);
    }

    public function addItems(PurchaseListAddRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $quantities = $data['quantities'];

        $listedIds = PurchaseListItem::whereIn('product_id', $data['product_ids'])->pluck('product_id');

        // Ignora abaixo do mínimo (entram automaticamente) e já presentes na lista.
        $candidates = Product::whereIn('id', $data['product_ids'])
            ->where('is_active', true)
            ->whereNotIn('id', $listedIds)
            ->whereColumn('stock', '>', 'min_stock')
            ->get();

        $added = 0;

        foreach ($candidates as $product) {
            $quantity = (int) ($quantities[$product->id] ?? 0);

            if ($quantity < 1) {
                continue;
            }

            PurchaseListItem::firstOrCreate(
                ['product_id' => $product->id],
                ['quantity' => $quantity, 'user_id' => auth()->id()]
            );

            $added++;
        }

        if ($added === 0) {
            return redirect()->route('lista-compra.index')->with('error', 'Nenhum item novo para adicionar.');
        }

        return redirect()->route('lista-compra.index')->with('status', "{$added} item(ns) adicionado(s) à lista de compra.");
    }

    /**
     * Busca de produtos para o modal de adição manual (JSON).
     */
    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->input('q', ''));

        if (mb_strlen($query) < 2) {
            return response()->json([]);
        }

        $listedIds = PurchaseListItem::pluck('product_id');

        $products = Product::with('unitModel')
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

        return response()->json($products);
    }

    /**
     * Adição manual de itens buscados no modal (qualquer produto ativo).
     */
    public function addManual(PurchaseListAddRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $quantities = $data['quantities'];

        $listedIds = PurchaseListItem::whereIn('product_id', $data['product_ids'])->pluck('product_id');

        $candidates = Product::whereIn('id', $data['product_ids'])
            ->where('is_active', true)
            ->whereNotIn('id', $listedIds)
            ->get();

        $added = 0;

        foreach ($candidates as $product) {
            $quantity = (int) ($quantities[$product->id] ?? 0);

            if ($quantity < 1) {
                $quantity = max(1, $product->quantity_to_order);
            }

            PurchaseListItem::firstOrCreate(
                ['product_id' => $product->id],
                ['quantity' => $quantity, 'user_id' => auth()->id()]
            );

            $added++;
        }

        if ($added === 0) {
            return redirect()->route('lista-compra.index')->with('error', 'Nenhum item novo para adicionar.');
        }

        return redirect()->route('lista-compra.index')->with('status', "{$added} item(ns) adicionado(s) à lista de compra.");
    }

    public function destroyItem(int $id): RedirectResponse
    {
        $item = PurchaseListItem::findOrFail($id);

        $isPending = PurchaseRequestItem::where('product_id', $item->product_id)
            ->whereHas('request', function ($q) {
                $q->whereIn('status', [PurchaseRequest::STATUS_PENDING, PurchaseRequest::STATUS_PARTIAL]);
            })
            ->exists();

        if ($isPending) {
            return redirect()->route('lista-compra.index')
                ->with('error', 'Este item está aguardando recebimento. Exclua a solicitação para removê-lo da lista.');
        }

        $item->delete();

        return redirect()->route('lista-compra.index')->with('status', 'Item removido da lista de compra.');
    }
}
