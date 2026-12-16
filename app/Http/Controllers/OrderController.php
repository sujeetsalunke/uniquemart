<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\BankAccount;
use App\Models\Customer;
use App\Models\DispatchMethod;
use App\Models\Order;
use App\Models\PackagingType;
use App\Models\PaymentMode;
use App\Models\PrintPosition;
use App\Models\Product;
use App\Models\ProductionStage;
use App\Models\Quotation;
use App\Models\Vendor;
use App\Models\Warehouse;
use App\Services\OrderService;
use App\Services\PermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
        protected PermissionService $permissionService
    ) {}

    public function index(Request $request): Response
    {
        $this->ensurePermission('orders', 'view');

        $user = Auth::user();
        $companyId = $user->company_id;

        $ordersQuery = Order::where('company_id', $companyId)
            ->with(['customer', 'quotation', 'createdBy']);

        $this->permissionService->applyOwnerScope($ordersQuery, $user, 'orders', 'view', ['created_by_id', 'assigned_to_id']);
        $orders = $ordersQuery->latest()->get();

        return Inertia::render('Orders/Index', [
            'orders' => $orders,
        ]);
    }

    public function create(Request $request): Response
    {
        $this->ensurePermission('orders', 'create');

        $companyId = Auth::user()->company_id;

        $acceptedQuotations = Quotation::where('company_id', $companyId)
            ->where('customer_acceptance', 'accepted')
            ->whereDoesntHave('order')
            ->with(['customer', 'lead', 'items.product'])
            ->latest()
            ->get();

        $customers = Customer::where('company_id', $companyId)
            ->where('status', 'active')
            ->orderBy('company_name')
            ->get();

        $products = Product::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $printPositions = PrintPosition::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $selectedQuotation = null;
        if ($request->filled('quotation_id')) {
            $selectedQuotation = Quotation::where('company_id', $companyId)
                ->with(['customer', 'lead', 'items.product'])
                ->find($request->integer('quotation_id'));
        }

        return Inertia::render('Orders/Create', [
            'acceptedQuotations' => $acceptedQuotations,
            'customers' => $customers,
            'products' => $products,
            'printPositions' => $printPositions,
            'initialQuotation' => $selectedQuotation,
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $this->ensurePermission('orders', 'create');

        $validated = $request->validated();

        if ($request->hasFile('po_document')) {
            $validated['po_document_path'] = $request->file('po_document')->store('orders/po_documents', 'public');
        }

        if (! empty($validated['quotation_id'])) {
            $quotation = Quotation::where('company_id', Auth::user()->company_id)
                ->with(['items.product', 'items.variant', 'lead'])
                ->findOrFail($validated['quotation_id']);

            $order = $this->orderService->convertQuotationToOrder($quotation, $validated);
        } else {
            $order = $this->orderService->createDirectOrder($validated, $validated['items'] ?? []);
        }

        return redirect()->route('orders.show', $order->id)
            ->with('success', "Order {$order->order_number} confirmed successfully!");
    }

    public function show(Order $order): Response
    {
        $this->ensureRecordScope('orders', 'view', [$order->created_by_id, $order->assigned_to_id], $order->company_id);

        $companyId = Auth::user()->company_id;

        $order->load([
            'customer',
            'quotation',
            'lead',
            'createdBy',
            'items.product',
            'artworkProofs.uploadedBy',
            'productionStages.vendor',
            'dispatches.dispatchMethod',
            'dispatches.packagingType',
            'dispatches.warehouse',
            'payments.paymentMode',
            'payments.bankAccount',
            'payments.recordedBy',
        ]);

        return Inertia::render('Orders/Show', [
            'order' => $order,
            'productionStagesMaster' => ProductionStage::where('company_id', $companyId)->where('is_active', true)->orderBy('sort_order')->get(),
            'vendors' => Vendor::where('company_id', $companyId)->where('is_active', true)->orderBy('name')->get(),
            'dispatchMethods' => DispatchMethod::where('company_id', $companyId)->where('is_active', true)->get(),
            'packagingTypes' => PackagingType::where('company_id', $companyId)->where('is_active', true)->get(),
            'warehouses' => Warehouse::where('company_id', $companyId)->where('is_active', true)->get(),
            'paymentModes' => PaymentMode::where('company_id', $companyId)->where('is_active', true)->get(),
            'bankAccounts' => BankAccount::where('company_id', $companyId)->where('is_active', true)->orderByDesc('is_primary')->get(),
            'emailTemplates' => \App\Models\EmailTemplate::where('company_id', $companyId)->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $this->ensureRecordScope('orders', 'update', [$order->created_by_id, $order->assigned_to_id], $order->company_id);

        $validated = $request->validate([
            'po_number' => ['nullable', 'string', 'max:128'],
            'po_date' => ['nullable', 'date'],
            'target_dispatch_date' => ['nullable', 'date'],
            'require_artwork_approval' => ['nullable', 'boolean'],
            'delivery_address' => ['nullable', 'string', 'max:1000'],
            'delivery_city' => ['nullable', 'string', 'max:64'],
            'delivery_pincode' => ['nullable', 'string', 'max:10'],
            'special_instructions' => ['nullable', 'string', 'max:2000'],
        ]);

        $order->update($validated);

        return back()->with('success', "Order {$order->order_number} details updated.");
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $this->ensureRecordScope('orders', 'update', [$order->created_by_id, $order->assigned_to_id], $order->company_id);

        $validated = $request->validate([
            'status' => ['required', 'in:confirmed,in_production,ready_for_dispatch,partially_dispatched,dispatched,delivered,cancelled'],
            'cancellation_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->orderService->updateStatus(
            $order,
            $validated['status'],
            $validated['cancellation_reason'] ?? null
        );

        return back()->with('success', 'Order status updated successfully.');
    }
}
