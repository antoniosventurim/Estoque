<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Exports\SolicitacaoExport;
use App\Http\Requests\PurchaseRequestDeliverRequest;
use App\Http\Requests\PurchaseRequestStoreRequest;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Services\PurchaseRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PurchaseRequestController extends Controller
{
    public function __construct(private readonly PurchaseRequestService $purchaseRequests) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status', 'all');

        $requests = $this->purchaseRequests->search($search, $status);
        $counts = $this->purchaseRequests->statusCounts();

        return view('solicitacoes.index', [
            'requests' => $requests,
            'search' => $search,
            'status' => $status,
            'pendingCount' => $counts['pending'],
            'partialCount' => $counts['partial'],
            'deliveredCount' => $counts['delivered'],
        ]);
    }

    public function store(PurchaseRequestStoreRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->purchaseRequests->generate($data['note'] ?? null, $request->quantities(), $request->productIds());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('solicitacoes.index')->with('status', 'Solicitação de compra criada com sucesso.');
    }

    public function show(PurchaseRequest $purchaseRequest): View
    {
        $purchaseRequest->load(['user', 'deliveredBy', 'items.product.category', 'items.product.unitModel']);

        return view('solicitacoes.show', compact('purchaseRequest'));
    }

    public function export(PurchaseRequest $purchaseRequest): BinaryFileResponse
    {
        return Excel::download(
            new SolicitacaoExport($purchaseRequest),
            'lista-compra-'.now()->format('d-m-Y').'.xlsx'
        );
    }

    public function deliver(PurchaseRequestDeliverRequest $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        try {
            $partial = $this->purchaseRequests->deliver(
                $purchaseRequest,
                $request->receivedQuantities(),
                $request->expirationDates()
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($partial) {
            return redirect()->route('solicitacoes.show', $purchaseRequest)->with('status', 'Recebimento parcial registrado. Itens faltantes continuam pendentes.');
        }

        return redirect()->route('solicitacoes.index')->with('status', 'Material recebido. Estoque atualizado automaticamente.');
    }

    public function destroy(PurchaseRequest $purchaseRequest): RedirectResponse
    {
        try {
            $this->purchaseRequests->destroy($purchaseRequest);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('solicitacoes.index')->with('status', 'Solicitação excluída.');
    }

    public function destroyItem(PurchaseRequest $purchaseRequest, PurchaseRequestItem $item): RedirectResponse
    {
        try {
            $this->purchaseRequests->destroyItem($purchaseRequest, $item);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (! $purchaseRequest->exists) {
            return redirect()->route('solicitacoes.index')->with('status', 'Item removido. A solicitação foi excluída por não possuir itens.');
        }

        return redirect()->route('solicitacoes.show', $purchaseRequest)->with('status', 'Item removido da solicitação.');
    }
}
