<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Customer;
use App\Models\LeadActivity;
use App\Models\Order;
use App\Models\OrderArtworkProof;
use App\Models\OrderDispatch;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\OrderProductionStage;
use App\Models\PaymentMode;
use App\Models\Product;
use App\Models\ProductionStage;
use App\Models\Quotation;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        protected SequenceService $sequenceService,
        protected LeadService $leadService
    ) {}

    /**
     * Convert an accepted Quotation into a Confirmed Order.
     */
    public function convertQuotationToOrder(Quotation $quotation, array $data = []): Order
    {
        return DB::transaction(function () use ($quotation, $data) {
            if ($quotation->customer_acceptance !== 'accepted') {
                throw ValidationException::withMessages([
                    'quotation_id' => 'Only client-accepted quotations can be converted into a confirmed order.',
                ]);
            }

            if (in_array($quotation->internal_approval_status, ['pending', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'quotation_id' => 'Internal discount approval must be completed before converting this quotation.',
                ]);
            }

            $existingActiveOrder = Order::where('company_id', $quotation->company_id)
                ->where('quotation_id', $quotation->id)
                ->where('status', '!=', 'cancelled')
                ->first();

            if ($existingActiveOrder) {
                throw ValidationException::withMessages([
                    'quotation_id' => "An active order ({$existingActiveOrder->order_number}) already exists for this quotation.",
                ]);
            }

            // Auto-convert Lead to Customer if quotation was issued to a Lead only
            $customerId = $quotation->customer_id;
            if (! $customerId && $quotation->lead_id && $quotation->lead) {
                $customer = $this->leadService->convertToCustomer($quotation->lead);
                $customerId = $customer->id;
                $quotation->update(['customer_id' => $customerId]);
            }

            if (! $customerId) {
                throw ValidationException::withMessages([
                    'customer_id' => 'A valid customer account is required to create an order.',
                ]);
            }

            $customer = Customer::findOrFail($customerId);
            $quotation->loadMissing(['items.product', 'items.variant']);

            $orderNumber = $this->sequenceService->generate($quotation->company_id, 'ORD');

            $hasCustomization = $quotation->items->contains(fn ($item) => $item->customization_option_id !== null
                || (float) $item->customization_setup_cost > 0
                || (float) $item->customization_unit_cost > 0
                || ! empty($item->print_position_name)
            );

            $orderType = $data['order_type'] ?? ($hasCustomization ? 'custom' : 'stock');

            $customizationAmount = $quotation->items->sum(fn ($item) => (float) $item->customization_setup_cost + ((float) $item->customization_unit_cost * (int) $item->quantity)
            );
            $cgstAmount = $quotation->items->sum('cgst_amount');
            $sgstAmount = $quotation->items->sum('sgst_amount');
            $igstAmount = $quotation->items->sum('igst_amount');
            $taxableAmount = $quotation->items->sum('taxable_amount');

            $order = Order::create([
                'company_id' => $quotation->company_id,
                'quotation_id' => $quotation->id,
                'customer_id' => $customerId,
                'lead_id' => $quotation->lead_id,
                'created_by_id' => Auth::id() ?? $quotation->created_by_id,
                'assigned_to_id' => $data['assigned_to_id'] ?? Auth::id(),
                'order_number' => $orderNumber,
                'po_number' => $data['po_number'] ?? null,
                'po_date' => $data['po_date'] ?? null,
                'po_document_path' => $data['po_document_path'] ?? null,
                'order_type' => $orderType,
                'require_artwork_approval' => (bool) ($data['require_artwork_approval'] ?? false),
                'status' => 'confirmed',
                'target_dispatch_date' => $data['target_dispatch_date'] ?? now()->addDays(12)->toDateString(),
                'is_igst' => (bool) $quotation->is_igst,
                'subtotal_amount' => $quotation->subtotal_amount ?? 0,
                'customization_amount' => $customizationAmount,
                'discount_amount' => $quotation->discount_amount ?? 0,
                'taxable_amount' => $taxableAmount,
                'cgst_amount' => $cgstAmount,
                'sgst_amount' => $sgstAmount,
                'igst_amount' => $igstAmount,
                'tax_amount' => $quotation->tax_amount ?? 0,
                'round_off_amount' => $quotation->round_off_amount ?? 0,
                'total_amount' => $quotation->total_amount ?? 0,
                'paid_amount' => 0,
                'balance_amount' => $quotation->total_amount ?? 0,
                'payment_status' => 'pending',
                'delivery_address' => $data['delivery_address'] ?? ($customer->shipping_address ?: $customer->billing_address),
                'delivery_city' => $data['delivery_city'] ?? $customer->city,
                'delivery_state_code' => $data['delivery_state_code'] ?? $customer->state_code,
                'delivery_pincode' => $data['delivery_pincode'] ?? $customer->pincode,
                'special_instructions' => $data['special_instructions'] ?? null,
                'confirmed_at' => now(),
            ]);

            foreach ($quotation->items as $item) {
                $variantSnapshot = $item->variant ? [
                    'color' => $item->variant->color,
                    'size' => $item->variant->size,
                    'variant_sku' => $item->variant->variant_sku,
                ] : null;

                OrderItem::create([
                    'company_id' => $order->company_id,
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                    'customization_option_id' => $item->customization_option_id,
                    'print_position_id' => $item->print_position_id,
                    'print_position_name' => $item->print_position_name,
                    'product_name_snapshot' => $item->product_name_snapshot,
                    'sku_snapshot' => $item->sku_snapshot,
                    'uom' => $item->product?->uom ?? 'PCS',
                    'variant_attributes_snapshot' => $variantSnapshot,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'discount_percent' => $item->discount_percent ?? 0,
                    'customization_setup_cost' => $item->customization_setup_cost ?? 0,
                    'customization_unit_cost' => $item->customization_unit_cost ?? 0,
                    'hsn_code' => $item->hsn_code,
                    'gst_rate' => $item->gst_rate,
                    'taxable_amount' => $item->taxable_amount,
                    'cgst_amount' => $item->cgst_amount,
                    'sgst_amount' => $item->sgst_amount,
                    'igst_amount' => $item->igst_amount,
                    'tax_amount' => $item->tax_amount,
                    'total_amount' => $item->total_amount,
                ]);
            }

            if ($order->order_type === 'custom') {
                $this->initializeProductionStages($order);
            }

            if ($quotation->lead_id) {
                LeadActivity::create([
                    'company_id' => $order->company_id,
                    'lead_id' => $quotation->lead_id,
                    'user_id' => Auth::id() ?? $order->created_by_id,
                    'action_by_name' => Auth::user()?->name ?? 'System',
                    'activity_type' => 'order_created',
                    'description' => "Order {$order->order_number} confirmed from Quotation {$quotation->quotation_number}.",
                ]);
            }

            $assigneeId = $order->assigned_to_id ?? $order->created_by_id;
            if ($assigneeId) {
                app(NotificationService::class)->notify(
                    (int) $order->company_id,
                    (int) $assigneeId,
                    'order_assigned',
                    "Order Assigned: {$order->order_number}",
                    "Confirmed order {$order->order_number} is assigned for fulfillment.",
                    "/orders/{$order->id}"
                );
            }

            app(EmailCenterEventService::class)->trigger((int) $order->company_id, 'order_confirmation', $order->id);
            return $order->load(['items', 'customer', 'quotation', 'productionStages']);
        });
    }

    /**
     * Create a Direct Purchase Order without a prior Quotation.
     */
    public function createDirectOrder(array $data, array $items): Order
    {
        return DB::transaction(function () use ($data, $items) {
            $companyId = Auth::user()->company_id;
            $company = Company::find($companyId);
            $customer = Customer::where('company_id', $companyId)->findOrFail($data['customer_id']);

            $orderNumber = $this->sequenceService->generate($companyId, 'ORD');
            $companyStateCode = $company?->state_code ?: '27';
            $isIgst = $customer->state_code && ($customer->state_code !== $companyStateCode);

            $order = Order::create([
                'company_id' => $companyId,
                'customer_id' => $customer->id,
                'created_by_id' => Auth::id(),
                'assigned_to_id' => $data['assigned_to_id'] ?? Auth::id(),
                'order_number' => $orderNumber,
                'po_number' => $data['po_number'] ?? null,
                'po_date' => $data['po_date'] ?? null,
                'po_document_path' => $data['po_document_path'] ?? null,
                'order_type' => $data['order_type'] ?? 'custom',
                'require_artwork_approval' => (bool) ($data['require_artwork_approval'] ?? false),
                'status' => 'confirmed',
                'target_dispatch_date' => $data['target_dispatch_date'] ?? now()->addDays(12)->toDateString(),
                'is_igst' => $isIgst,
                'delivery_address' => $data['delivery_address'] ?? ($customer->shipping_address ?: $customer->billing_address),
                'delivery_city' => $data['delivery_city'] ?? $customer->city,
                'delivery_state_code' => $data['delivery_state_code'] ?? $customer->state_code,
                'delivery_pincode' => $data['delivery_pincode'] ?? $customer->pincode,
                'special_instructions' => $data['special_instructions'] ?? null,
                'confirmed_at' => now(),
            ]);

            $subtotal = 0;
            $customizationTotal = 0;
            $taxableTotal = 0;
            $cgstTotal = 0;
            $sgstTotal = 0;
            $igstTotal = 0;
            $taxTotal = 0;

            foreach ($items as $item) {
                $product = ! empty($item['product_id']) ? Product::find($item['product_id']) : null;
                $qty = (int) $item['quantity'];
                $unitPrice = (float) $item['unit_price'];
                $setupCost = (float) ($item['customization_setup_cost'] ?? 0);
                $unitCustomCost = (float) ($item['customization_unit_cost'] ?? 0);
                $discountPct = (float) ($item['discount_percent'] ?? 0);

                $baseAmount = $qty * $unitPrice;
                $customCost = $setupCost + ($unitCustomCost * $qty);
                $lineSubtotal = $baseAmount + $customCost;
                $discountAmt = ($lineSubtotal * $discountPct) / 100;
                $taxable = $lineSubtotal - $discountAmt;

                $gstRate = (float) ($item['gst_rate'] ?? ($product?->gst_rate ?? 18));
                $taxAmt = round(($taxable * $gstRate) / 100, 2);
                $cgst = $isIgst ? 0 : round($taxAmt / 2, 2);
                $sgst = $isIgst ? 0 : round($taxAmt / 2, 2);
                $igst = $isIgst ? $taxAmt : 0;
                $lineTotal = $taxable + $taxAmt;

                OrderItem::create([
                    'company_id' => $companyId,
                    'order_id' => $order->id,
                    'product_id' => $product?->id,
                    'variant_id' => $item['variant_id'] ?? null,
                    'customization_option_id' => $item['customization_option_id'] ?? null,
                    'print_position_id' => $item['print_position_id'] ?? null,
                    'print_position_name' => $item['print_position_name'] ?? null,
                    'product_name_snapshot' => $item['product_name_snapshot'] ?? ($product?->name ?? 'Custom Item'),
                    'sku_snapshot' => $item['sku_snapshot'] ?? ($product?->sku ?? 'CUSTOM'),
                    'uom' => $item['uom'] ?? ($product?->uom ?? 'PCS'),
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'discount_percent' => $discountPct,
                    'customization_setup_cost' => $setupCost,
                    'customization_unit_cost' => $unitCustomCost,
                    'hsn_code' => $item['hsn_code'] ?? ($product?->hsn_code ?? '6105'),
                    'gst_rate' => $gstRate,
                    'taxable_amount' => $taxable,
                    'cgst_amount' => $cgst,
                    'sgst_amount' => $sgst,
                    'igst_amount' => $igst,
                    'tax_amount' => $taxAmt,
                    'total_amount' => $lineTotal,
                ]);

                $subtotal += $baseAmount;
                $customizationTotal += $customCost;
                $taxableTotal += $taxable;
                $cgstTotal += $cgst;
                $sgstTotal += $sgst;
                $igstTotal += $igst;
                $taxTotal += $taxAmt;
            }

            $grandTotal = round($taxableTotal + $taxTotal, 2);

            $order->update([
                'subtotal_amount' => $subtotal,
                'customization_amount' => $customizationTotal,
                'taxable_amount' => $taxableTotal,
                'cgst_amount' => $cgstTotal,
                'sgst_amount' => $sgstTotal,
                'igst_amount' => $igstTotal,
                'tax_amount' => $taxTotal,
                'total_amount' => $grandTotal,
                'balance_amount' => $grandTotal,
            ]);

            if ($order->order_type === 'custom') {
                $this->initializeProductionStages($order);
            }

            $assigneeId = $order->assigned_to_id ?? $order->created_by_id;
            if ($assigneeId) {
                app(NotificationService::class)->notify(
                    (int) $order->company_id,
                    (int) $assigneeId,
                    'order_assigned',
                    "Order Assigned: {$order->order_number}",
                    "Direct order {$order->order_number} is assigned for fulfillment.",
                    "/orders/{$order->id}"
                );
            }

            app(EmailCenterEventService::class)->trigger((int) $order->company_id, 'order_confirmation', $order->id);
            return $order->load(['items', 'customer', 'productionStages']);
        });
    }

    /**
     * Zero-friction order status transition (artwork is strictly optional).
     */
    public function updateStatus(Order $order, string $newStatus, ?string $cancellationReason = null): Order
    {
        if ($order->status === 'cancelled') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'status' => 'Cancelled orders cannot transition to another status.',
            ]);
        }
        if ($order->status === 'delivered' && $newStatus !== 'delivered') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'status' => 'Delivered orders cannot be reverted to an earlier stage.',
            ]);
        }

        $payload = ['status' => $newStatus];

        match ($newStatus) {
            'in_production' => $payload['in_production_at'] = $order->in_production_at ?? now(),
            'ready_for_dispatch' => $payload['ready_for_dispatch_at'] = $order->ready_for_dispatch_at ?? now(),
            'dispatched' => $payload['dispatched_at'] = $order->dispatched_at ?? now(),
            'delivered' => $payload['delivered_at'] = $order->delivered_at ?? now(),
            'cancelled' => $payload += [
                'cancelled_at' => now(),
                'cancellation_reason' => $cancellationReason,
            ],
            default => null,
        };

        $previous = $order->status;
        $order->update($payload);
        if ($previous !== $newStatus) {
            $key = match ($newStatus) {
                'ready_for_dispatch' => 'ready_dispatch', 'delivered' => 'delivery_confirmation',
                'cancelled' => 'order_cancelled', default => null,
            };
            if ($key) app(EmailCenterEventService::class)->trigger((int) $order->company_id, $key, $order->id);
            if ($newStatus === 'delivered') app(EmailCenterEventService::class)->trigger((int) $order->company_id, 'feedback', $order->id);
        }

        return $order->fresh();
    }

    /**
     * Initialize production stages from Unified Masters for an order.
     */
    public function initializeProductionStages(Order $order): void
    {
        $stages = ProductionStage::where('company_id', $order->company_id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        foreach ($stages as $index => $stage) {
            OrderProductionStage::create([
                'company_id' => $order->company_id,
                'order_id' => $order->id,
                'production_stage_id' => $stage->id,
                'stage_name' => $stage->name,
                'sort_order' => $stage->sort_order ?? ($index + 1),
                'status' => 'pending',
            ]);
        }
    }

    /**
     * Add an optional artwork proof version (v1, v2...) to an order.
     */
    public function addArtworkProof(Order $order, array $data): OrderArtworkProof
    {
        $nextVersion = ((int) OrderArtworkProof::where('order_id', $order->id)->max('version_number')) + 1;

        return OrderArtworkProof::create([
            'company_id' => $order->company_id,
            'order_id' => $order->id,
            'uploaded_by_id' => Auth::id() ?? $order->created_by_id,
            'title' => $data['title'],
            'version_number' => $nextVersion,
            'file_path' => $data['file_path'] ?? null,
            'file_name' => $data['file_name'] ?? null,
            'file_type' => $data['file_type'] ?? null,
            'file_size' => $data['file_size'] ?? null,
            'status' => $data['status'] ?? 'pending',
            'notes' => $data['notes'] ?? null,
        ]);
    }

    /**
     * Record optional client artwork approval (with or without screenshot evidence).
     */
    public function approveArtworkProof(OrderArtworkProof $proof, array $data): OrderArtworkProof
    {
        return DB::transaction(function () use ($proof, $data) {
            $proof->update([
                'status' => 'approved',
                'approval_channel' => $data['approval_channel'] ?? 'whatsapp',
                'client_approved_by' => $data['client_approved_by'] ?? 'Client',
                'client_approval_evidence_path' => $data['client_approval_evidence_path'] ?? $proof->client_approval_evidence_path,
                'approved_at' => now(),
            ]);

            $proof->order->update([
                'artwork_approved_at' => $proof->order->artwork_approved_at ?? now(),
            ]);
            app(EmailCenterEventService::class)->trigger((int) $proof->company_id, 'artwork_decision', $proof->id);

            return $proof->fresh();
        });
    }

    public function rejectArtworkProof(OrderArtworkProof $proof, string $reason): OrderArtworkProof
    {
        return DB::transaction(function () use ($proof, $reason) {
            $locked = OrderArtworkProof::where('company_id', $proof->company_id)->lockForUpdate()->findOrFail($proof->id);
            abort_unless(in_array($locked->status, ['pending', 'shared'], true), 409, 'Only pending or shared artwork can be marked for revision.');
            $locked->update(['status' => 'rejected', 'rejection_reason' => $reason]);
            app(EmailCenterEventService::class)->trigger((int) $locked->company_id, 'artwork_decision', $locked->id, 'rejected');

            return $locked->fresh();
        });
    }

    /**
     * Add a custom or master-linked production stage to an order.
     */
    public function addProductionStage(Order $order, array $data): OrderProductionStage
    {
        $stageMaster = ! empty($data['production_stage_id'])
            ? ProductionStage::where('company_id', $order->company_id)->find($data['production_stage_id'])
            : null;

        $nextSort = ((int) OrderProductionStage::where('order_id', $order->id)->max('sort_order')) + 1;

        return OrderProductionStage::create([
            'company_id' => $order->company_id,
            'order_id' => $order->id,
            'production_stage_id' => $stageMaster?->id,
            'vendor_id' => $data['vendor_id'] ?? null,
            'updated_by_id' => Auth::id(),
            'stage_name' => $data['stage_name'] ?? ($stageMaster?->name ?? 'Custom Stage'),
            'sort_order' => $nextSort,
            'status' => $data['status'] ?? 'pending',
            'target_date' => $data['target_date'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
    }

    /**
     * Update a production stage's status, assigned vendor, target date, or notes.
     */
    public function updateProductionStage(OrderProductionStage $stage, array $data): OrderProductionStage
    {
        $payload = [
            'updated_by_id' => Auth::id(),
        ];

        if (array_key_exists('vendor_id', $data)) {
            $payload['vendor_id'] = $data['vendor_id'];
        }
        if (array_key_exists('target_date', $data)) {
            $payload['target_date'] = $data['target_date'];
        }
        if (array_key_exists('notes', $data)) {
            $payload['notes'] = $data['notes'];
        }
        if (! empty($data['status'])) {
            $payload['status'] = $data['status'];
            if ($data['status'] === 'in_progress' && ! $stage->started_at) {
                $payload['started_at'] = now();
            }
            if ($data['status'] === 'completed') {
                $payload['started_at'] = $stage->started_at ?? now();
                $payload['completed_at'] = now();
            }
        }

        $previous = $stage->status;
        $stage->update($payload);
        if ($previous !== 'completed' && $stage->status === 'completed') {
            app(EmailCenterEventService::class)->trigger((int) $stage->company_id, 'production_update', $stage->id);
        }

        return $stage->fresh(['vendor', 'productionStage']);
    }

    /**
     * Record a payment receipt (RCPT/FY/0001) and recalculate order balance.
     */
    public function recordPayment(Order $order, array $data): OrderPayment
    {
        if ($order->status === 'cancelled') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'amount' => 'Payments cannot be recorded on a cancelled order.',
            ]);
        }

        return DB::transaction(function () use ($order, $data) {
            $receiptNumber = $this->sequenceService->generate($order->company_id, 'RCPT');

            $paymentModeName = $data['payment_mode'] ?? null;
            if (! $paymentModeName && ! empty($data['payment_mode_id'])) {
                $paymentModeName = PaymentMode::where('company_id', $order->company_id)
                    ->where('id', $data['payment_mode_id'])
                    ->value('name');
            }

            $payment = OrderPayment::create([
                'company_id' => $order->company_id,
                'order_id' => $order->id,
                'recorded_by_id' => Auth::id() ?? $order->created_by_id,
                'payment_mode_id' => $data['payment_mode_id'] ?? null,
                'bank_account_id' => $data['bank_account_id'] ?? null,
                'receipt_number' => $receiptNumber,
                'payment_type' => $data['payment_type'] ?? 'advance',
                'amount' => $data['amount'],
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'payment_mode' => $paymentModeName ?? 'NEFT/RTGS',
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->recalculatePaymentLedger($order);
            app(EmailCenterEventService::class)->trigger((int) $payment->company_id, 'payment_received', $payment->id);

            return $payment;
        });
    }

    /**
     * Delete/void an erroneous payment receipt and recalculate order balance.
     */
    public function deletePayment(Order $order, OrderPayment $payment): void
    {
        DB::transaction(function () use ($order, $payment) {
            $payment->delete();
            $this->recalculatePaymentLedger($order);
        });
    }

    /**
     * Recalculate paid_amount, balance_amount, and payment_status for an order.
     */
    public function recalculatePaymentLedger(Order $order): Order
    {
        $paid = round((float) OrderPayment::where('order_id', $order->id)->sum('amount'), 2);
        $total = round((float) $order->total_amount, 2);
        $balance = max(0, round($total - $paid, 2));

        $paymentStatus = 'pending';
        if ($paid > 0 && $balance <= 0.01) {
            $paymentStatus = 'fully_paid';
            $balance = 0;
        } elseif ($paid > 0) {
            $advanceThreshold = round($total * 0.45, 2);
            $paymentStatus = $paid >= $advanceThreshold ? 'advance_paid' : 'partial_advance';
        }

        $order->update([
            'paid_amount' => $paid,
            'balance_amount' => $balance,
            'payment_status' => $paymentStatus,
        ]);

        return $order->fresh();
    }

    /**
     * Generate a Delivery Challan (DC/FY/0001) for partial or final dispatch.
     */
    public function createDispatch(Order $order, array $data): OrderDispatch
    {
        if ($order->status === 'cancelled') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'courier_name' => 'Dispatches cannot be created for a cancelled order.',
            ]);
        }

        $isSelfPickup = (bool) ($data['is_self_pickup'] ?? false);
        $hasAddress = trim((string) ($order->delivery_address ?? '')) !== ''
            || trim((string) ($order->customer?->shipping_address ?? $order->customer?->billing_address ?? '')) !== '';
        if (! $isSelfPickup && ! $hasAddress) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'courier_name' => 'Delivery address is required before creating a dispatch challan (or mark Self-Pickup).',
            ]);
        }

        return DB::transaction(function () use ($order, $data) {
            $challanNumber = $this->sequenceService->generate($order->company_id, 'DC');
            $dispatchType = $data['dispatch_type'] ?? 'final';

            $dispatch = OrderDispatch::create([
                'company_id' => $order->company_id,
                'order_id' => $order->id,
                'created_by_id' => Auth::id() ?? $order->created_by_id,
                'dispatch_method_id' => $data['dispatch_method_id'] ?? null,
                'packaging_type_id' => $data['packaging_type_id'] ?? null,
                'warehouse_id' => $data['warehouse_id'] ?? null,
                'challan_number' => $challanNumber,
                'dispatch_type' => $dispatchType,
                'dispatch_date' => $data['dispatch_date'] ?? now()->toDateString(),
                'courier_name' => $data['courier_name'],
                'tracking_number' => $data['tracking_number'] ?? null,
                'tracking_url' => $data['tracking_url'] ?? null,
                'boxes_count' => $data['boxes_count'] ?? 1,
                'total_weight_kg' => $data['total_weight_kg'] ?? null,
                'status' => 'dispatched',
                'recipient_name' => $data['recipient_name'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $targetOrderStatus = $dispatchType === 'partial' ? 'partially_dispatched' : 'dispatched';
            $order->update([
                'status' => $targetOrderStatus,
                'dispatched_at' => $order->dispatched_at ?? now(),
            ]);

            app(EmailCenterEventService::class)->trigger((int) $dispatch->company_id, 'dispatch_tracking', $dispatch->id);
            return $dispatch->fresh(['dispatchMethod', 'packagingType', 'warehouse']);
        });
    }

    /**
     * Mark a dispatch as delivered and transition order to delivered.
     */
    public function markDispatchDelivered(OrderDispatch $dispatch, ?string $recipientName = null): OrderDispatch
    {
        return DB::transaction(function () use ($dispatch, $recipientName) {
            $dispatch->update([
                'status' => 'delivered',
                'recipient_name' => $recipientName ?: $dispatch->recipient_name,
            ]);

            if ($dispatch->dispatch_type === 'final') {
                $dispatch->order->update([
                    'status' => 'delivered',
                    'delivered_at' => $dispatch->order->delivered_at ?? now(),
                ]);
                app(EmailCenterEventService::class)->trigger((int) $dispatch->company_id, 'delivery_confirmation', $dispatch->order_id);
                app(EmailCenterEventService::class)->trigger((int) $dispatch->company_id, 'feedback', $dispatch->order_id);
            }

            return $dispatch->fresh();
        });
    }

    /**
     * Generate branded DomPDF Delivery Challan document.
     */
    public function generateChallanPdf(OrderDispatch $dispatch): DomPdfInstance
    {
        $dispatch->loadMissing([
            'order.company',
            'order.customer',
            'order.items.product',
            'dispatchMethod',
            'packagingType',
            'warehouse',
            'createdBy',
        ]);

        return Pdf::loadView('orders.challan_pdf', [
            'dispatch' => $dispatch,
            'order' => $dispatch->order,
        ])->setPaper('a4', 'portrait');
    }
}
