<?php

namespace App\Http\Controllers;

use App\Models\Movement;
use App\Models\Product;
use App\Models\PurchaseListItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Setting;
use App\Support\PermissionMap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->can('dashboard.view')) {
            $fallback = PermissionMap::firstAccessibleRoute($user);

            abort_if($fallback === null, 403);

            return redirect()->to($fallback);
        }

        $alertMargin = (int) Setting::get('alerta_estoque_acima_minimo', 30);

        $totalProducts = Product::count();
        $totalStock = Product::sum('stock');

        $lowStock = Product::with('category')
            ->where('is_active', true)
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('name')
            ->get();

        $nearMinStock = Product::with('category')
            ->where('is_active', true)
            ->where('min_stock', '>', 0)
            ->whereColumn('stock', '>', 'min_stock')
            ->whereRaw('stock * 100 <= min_stock * (100 + ?)', [$alertMargin])
            ->orderBy('name')
            ->get();

        // Status de pedido por produto: em solicitação aberta ou apenas na lista de compra.
        $orderedProductIds = PurchaseRequestItem::whereHas('request', function ($q) {
            $q->whereIn('status', [PurchaseRequest::STATUS_PENDING, PurchaseRequest::STATUS_PARTIAL]);
        })->pluck('product_id');

        $listedProductIds = PurchaseListItem::pluck('product_id');

        $todayOut = Movement::query()
            ->where('type', Movement::TYPE_OUT)
            ->whereDate('created_at', today())
            ->sum('quantity');

        $latestMovements = Movement::query()
            ->with(['product', 'employee', 'user'])
            ->latest()
            ->take(8)
            ->get();

        return view('dashboard', compact(
            'totalProducts',
            'totalStock',
            'lowStock',
            'nearMinStock',
            'orderedProductIds',
            'listedProductIds',
            'todayOut',
            'latestMovements',
        ));
    }
}
