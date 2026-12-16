<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Http\Requests\PurchaseListAddRequest;
use App\Services\PurchaseListService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ListaCompraController extends Controller
{
    public function __construct(private readonly PurchaseListService $purchaseList) {}

    public function index(): View
    {
        return view('lista-compra', $this->purchaseList->listing());
    }

    public function addItems(PurchaseListAddRequest $request): RedirectResponse
    {
        $data = $request->validated();

        return $this->addedRedirect(
            $this->purchaseList->addItems($data['product_ids'], $data['quantities'])
        );
    }

    /**
     * Busca de produtos para o modal de adição manual (JSON).
     */
    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->input('q', ''));

        return response()->json($this->purchaseList->searchProducts($query));
    }

    /**
     * Adição manual de itens buscados no modal (qualquer produto ativo).
     */
    public function addManual(PurchaseListAddRequest $request): RedirectResponse
    {
        $data = $request->validated();

        return $this->addedRedirect(
            $this->purchaseList->addManual($data['product_ids'], $data['quantities'])
        );
    }

    public function destroyItem(int $id): RedirectResponse
    {
        try {
            $this->purchaseList->destroyItem($id);
        } catch (DomainException $e) {
            return redirect()->route('lista-compra.index')->with('error', $e->getMessage());
        }

        return redirect()->route('lista-compra.index')->with('status', 'Item removido da lista de compra.');
    }

    private function addedRedirect(int $added): RedirectResponse
    {
        if ($added === 0) {
            return redirect()->route('lista-compra.index')->with('error', 'Nenhum item novo para adicionar.');
        }

        return redirect()->route('lista-compra.index')->with('status', "{$added} item(ns) adicionado(s) à lista de compra.");
    }
}
