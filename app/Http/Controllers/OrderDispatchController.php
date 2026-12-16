<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderDispatchRequest;
use App\Models\DispatchMethod;
use App\Models\Order;
use App\Models\OrderDispatch;
use App\Models\PackagingType;
use App\Models\Warehouse;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class OrderDispatchController extends Controller
{
    public function __construct(protected OrderService $orderService) {}

    public function queue(): Response
    {
        $this->ensurePermission('dispatch', 'view');
        $companyId = Auth::user()->company_id;

        $orders = Order::where('company_id', $companyId)
            ->whereIn('status', ['ready_for_dispatch', 'partially_dispatched', 'dispatched'])
            ->with(['customer', 'dispatches.dispatchMethod'])
            ->latest()
            ->get();

        return Inertia::render('Orders/Dispatch', [
            'orders' => $orders,
            'dispatchMethods' => DispatchMethod::where('company_id', $companyId)->where('is_active', true)->get(),
            'packagingTypes' => PackagingType::where('company_id', $companyId)->where('is_active', true)->get(),
            'warehouses' => Warehouse::where('company_id', $companyId)->where('is_active', true)->get(),
        ]);
    }

    public function store(StoreOrderDispatchRequest $request, Order $order): RedirectResponse
    {
        $this->ensurePermission('dispatch', 'create');
        if ($order->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized company access.');
        }

        $dispatch = $this->orderService->createDispatch($order, $request->validated());

        return back()->with('success', "Delivery Challan {$dispatch->challan_number} generated successfully.");
    }

    public function downloadChallanPdf(Order $order, OrderDispatch $dispatch)
    {
        $this->ensurePermission('dispatch', 'export');
        if ($order->company_id !== Auth::user()->company_id || $dispatch->order_id !== $order->id) {
            abort(403, 'Unauthorized access.');
        }

        $pdf = $this->orderService->generateChallanPdf($dispatch);
        $safeName = str_replace('/', '_', $dispatch->challan_number) . '.pdf';

        return $pdf->download($safeName);
    }

    public function markDelivered(Request $request, Order $order, OrderDispatch $dispatch): RedirectResponse
    {
        $this->ensurePermission('dispatch', 'update');
        if ($order->company_id !== Auth::user()->company_id || $dispatch->order_id !== $order->id) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'recipient_name' => ['nullable', 'string', 'max:191'],
        ]);

        $this->orderService->markDispatchDelivered($dispatch, $validated['recipient_name'] ?? null);

        return back()->with('success', "Challan {$dispatch->challan_number} marked as delivered.");
    }
}
