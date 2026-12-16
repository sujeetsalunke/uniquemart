<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderPaymentRequest;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class OrderPaymentController extends Controller
{
    public function __construct(protected OrderService $orderService) {}

    public function store(StoreOrderPaymentRequest $request, Order $order): RedirectResponse
    {
        $this->ensurePermission('payments', 'create', 'Recording payments is restricted to Finance and Management.');
        if ($order->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized company access.');
        }

        $payment = $this->orderService->recordPayment($order, $request->validated());

        return back()->with('success', "Receipt {$payment->receipt_number} recorded successfully.");
    }

    public function destroy(Order $order, OrderPayment $payment): RedirectResponse
    {
        $this->ensurePermission('payments', 'delete', 'Removing payments is restricted to Finance and Management.');
        if ($order->company_id !== Auth::user()->company_id || $payment->order_id !== $order->id) {
            abort(403, 'Unauthorized access.');
        }

        $this->orderService->deletePayment($order, $payment);

        return back()->with('success', "Receipt {$payment->receipt_number} removed and balance recalculated.");
    }
}
