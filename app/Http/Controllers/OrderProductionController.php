<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderProductionStage;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class OrderProductionController extends Controller
{
    public function __construct(protected OrderService $orderService) {}

    public function store(Request $request, Order $order): RedirectResponse
    {
        $this->ensurePermission('production', 'create');
        if ($order->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized company access.');
        }

        $companyId = Auth::user()->company_id;

        $validated = $request->validate([
            'production_stage_id' => ['nullable', 'integer', Rule::exists('masters_production_stages', 'id')->where('company_id', $companyId)],
            'stage_name' => ['required_without:production_stage_id', 'nullable', 'string', 'max:128'],
            'vendor_id' => ['nullable', 'integer', Rule::exists('masters_vendors', 'id')->where('company_id', $companyId)],
            'target_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->orderService->addProductionStage($order, $validated);

        return back()->with('success', 'Production stage added to order.');
    }

    public function update(Request $request, Order $order, OrderProductionStage $stage): RedirectResponse
    {
        $this->ensurePermission('production', 'update');
        if ($order->company_id !== Auth::user()->company_id || $stage->order_id !== $order->id) {
            abort(403, 'Unauthorized access.');
        }

        $companyId = Auth::user()->company_id;

        $validated = $request->validate([
            'vendor_id' => ['nullable', 'integer', Rule::exists('masters_vendors', 'id')->where('company_id', $companyId)],
            'status' => ['nullable', 'in:pending,in_progress,completed,skipped'],
            'target_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->orderService->updateProductionStage($stage, $validated);

        return back()->with('success', "Stage '{$stage->stage_name}' updated.");
    }
}
