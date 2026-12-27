<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QuotationService
{
    public function __construct(
        protected SequenceService $sequenceService
    ) {}

    /**
     * Create a new Quotation with auto number generation, IGST detection, and items.
     */
    public function createQuotation(array $data, array $items): Quotation
    {
        return DB::transaction(function () use ($data, $items) {
            $companyId = Auth::user()->company_id;
            $company = Company::find($companyId);

            // Auto-generate Quotation Number via concurrency-safe atomic sequence engine (e.g. QT/26-27/0001)
            $quoteNumber = $this->sequenceService->generate($companyId, 'QT');

            // Determine if Inter-State IGST (18%) or Intra-State CGST+SGST (9%+9%)
            $customerStateCode = null;
            if (! empty($data['customer_id'])) {
                $customer = Customer::find($data['customer_id']);
                $customerStateCode = $customer?->state_code;
            } elseif (! empty($data['lead_id'])) {
                $lead = Lead::find($data['lead_id']);
                $customerStateCode = $lead?->state_code;
            }

            $companyStateCode = $company?->state_code ?: '27';
            $isIgst = $customerStateCode && ($customerStateCode !== $companyStateCode);

            // Check if any line item requests > 10% discount requiring management sign-off
            $requiresDiscountApproval = false;
            foreach ($items as $item) {
                if (($item['discount_percent'] ?? 0) > 10.00) {
                    $requiresDiscountApproval = true;
                    break;
                }
            }

            // Generate Acceptance Token for Public Link
            $acceptanceToken = Str::random(40);

            $quotation = Quotation::create([
                'company_id' => $companyId,
                'lead_id' => $data['lead_id'] ?? null,
                'customer_id' => $data['customer_id'] ?? null,
                'bank_account_id' => $data['bank_account_id'] ?? null,
                'payment_mode_id' => $data['payment_mode_id'] ?? null,
                'dispatch_method_id' => $data['dispatch_method_id'] ?? null,
                'created_by_id' => Auth::id(),
                'quotation_number' => $quoteNumber,
                'version_number' => 1,
                'acceptance_token' => $acceptanceToken,
                'is_igst' => $isIgst,
                'internal_approval_status' => $requiresDiscountApproval ? 'pending' : 'not_required',
                'customer_acceptance' => 'draft',
                'terms_and_conditions_snapshot' => $data['terms_and_conditions'] ?? "1. 50% Advance with PO, 50% before dispatch.\n2. Delivery within 10-12 business days from artwork approval.\n3. Quotation valid for 15 days.",
                'subtotal_amount' => 0,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'total_amount' => 0,
                'valid_until' => $data['valid_until'] ?? now()->addDays(15)->toDateString(),
            ]);

            $subtotal = 0;
            $totalTax = 0;

            foreach ($items as $item) {
                $itemSubtotal = $item['quantity'] * $item['unit_price'];
                $customizationSetup = $item['customization_setup_cost'] ?? 0;
                $customizationUnit = ($item['customization_unit_cost'] ?? 0) * $item['quantity'];

                $lineSubtotal = $itemSubtotal + $customizationSetup + $customizationUnit;
                $discountAmount = ($lineSubtotal * ($item['discount_percent'] ?? 0)) / 100;
                $taxableAmount = $lineSubtotal - $discountAmount;

                $gstRate = $item['gst_rate'] ?? 18.00;
                $taxAmount = ($taxableAmount * $gstRate) / 100;
                $lineTotal = $taxableAmount + $taxAmount;

                $cgstAmount = $isIgst ? 0 : round($taxAmount / 2, 2);
                $sgstAmount = $isIgst ? 0 : round($taxAmount / 2, 2);
                $igstAmount = $isIgst ? $taxAmount : 0;

                QuotationItem::create([
                    'company_id' => $companyId,
                    'quotation_id' => $quotation->id,
                    'product_id' => $item['product_id'],
                    'variant_id' => $item['variant_id'] ?? null,
                    'customization_option_id' => $item['customization_option_id'] ?? null,
                    'print_position_id' => $item['print_position_id'] ?? null,
                    'print_position_name' => $item['print_position_name'] ?? null,
                    'product_name_snapshot' => $item['product_name_snapshot'],
                    'sku_snapshot' => $item['sku_snapshot'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_percent' => $item['discount_percent'] ?? 0,
                    'customization_setup_cost' => $customizationSetup,
                    'customization_unit_cost' => $item['customization_unit_cost'] ?? 0,
                    'hsn_code' => $item['hsn_code'] ?? '6105',
                    'gst_rate' => $gstRate,
                    'taxable_amount' => $taxableAmount,
                    'cgst_amount' => $cgstAmount,
                    'sgst_amount' => $sgstAmount,
                    'igst_amount' => $igstAmount,
                    'tax_amount' => $taxAmount,
                    'total_amount' => $lineTotal,
                ]);

                $subtotal += $taxableAmount;
                $totalTax += $taxAmount;
            }

            $quotation->update([
                'subtotal_amount' => $subtotal,
                'tax_amount' => $totalTax,
                'total_amount' => $subtotal + $totalTax,
            ]);

            if ($quotation->lead_id) {
                try {
                    $lead = \App\Models\Lead::withoutGlobalScopes()->find($quotation->lead_id);
                    if ($lead) {
                        app(LeadScoringService::class)->scoreLead($lead);
                    }
                } catch (\Throwable) {
                }
            }

            return $quotation;
        });
    }

    /**
     * Generate branded DomPDF document for quotation.
     */
    public function generatePdf(Quotation $quotation): DomPdfInstance
    {
        $quotation->load([
            'company',
            'lead',
            'customer',
            'createdBy',
            'bankAccount',
            'paymentMode',
            'dispatchMethod',
            'items.product',
            'items.variant',
            'items.customizationOption',
            'items.printPosition',
        ]);

        $bankAccount = $quotation->bankAccount
            ?: DB::table('masters_bank_accounts')
                ->where('company_id', $quotation->company_id)
                ->where('is_active', true)
                ->orderBy('is_primary', 'desc')
                ->first();

        return Pdf::loadView('quotations.pdf', [
            'quotation' => $quotation,
            'bankAccount' => $bankAccount,
        ])->setPaper('a4', 'portrait');
    }

    /**
     * Mark quotation as viewed via public link.
     */
    public function recordPublicView(Quotation $quotation): void
    {
        if (! $quotation->viewed_at) {
            $quotation->update([
                'viewed_at' => now(),
                'customer_acceptance' => in_array($quotation->customer_acceptance, ['draft', 'sent']) ? 'viewed' : $quotation->customer_acceptance,
            ]);
        }
    }

    /**
     * Client accepts quotation via public acceptance token link.
     */
    public function acceptQuotation(Quotation $quotation, array $evidence = []): Quotation
    {
        return DB::transaction(function () use ($quotation, $evidence) {
            $quotation = Quotation::withoutGlobalScopes()->whereKey($quotation->id)
                ->where('company_id', $quotation->company_id)->lockForUpdate()->firstOrFail();
            if (! $quotation->canBeAcceptedByCustomer()) {
                throw new \DomainException('This quotation is not available for acceptance.');
            }

            $signatory = $evidence['signatory_name'] ?? 'Authorized Signatory';
            $channel = $evidence['channel'] ?? 'web';

            $quotation->update([
                'customer_acceptance' => 'accepted',
                'accepted_at' => now(),
                'customer_acceptance_channel' => $channel,
                'customer_acceptance_evidence_path' => "Accepted via {$channel} by {$signatory}",
            ]);
            app(EmailCenterEventService::class)->trigger((int) $quotation->company_id, 'quotation_accepted', $quotation->id);

            if ($quotation->lead_id) {
                LeadActivity::create([
                    'company_id' => $quotation->company_id,
                    'lead_id' => $quotation->lead_id,
                    'user_id' => $quotation->created_by_id,
                    'action_by_name' => $signatory,
                    'activity_type' => 'quotation_accepted',
                    'description' => "Quotation {$quotation->quotation_number} (v{$quotation->version_number}) accepted by client ({$signatory}).",
                ]);
            }

            return $quotation;
        });
    }

    /**
     * Client rejects or requests revision via public link.
     */
    public function rejectQuotation(Quotation $quotation, string $reason): Quotation
    {
        return DB::transaction(function () use ($quotation, $reason) {
            $quotation->update([
                'customer_acceptance' => 'rejected',
                'rejected_at' => now(),
                'rejection_reason' => $reason,
            ]);
            app(EmailCenterEventService::class)->trigger((int) $quotation->company_id, 'quotation_rejected_expiring', $quotation->id, 'rejected');

            if ($quotation->lead_id) {
                LeadActivity::create([
                    'company_id' => $quotation->company_id,
                    'lead_id' => $quotation->lead_id,
                    'user_id' => $quotation->created_by_id,
                    'action_by_name' => 'Client',
                    'activity_type' => 'quotation_rejected',
                    'description' => "Quotation {$quotation->quotation_number} rejected by client. Reason: {$reason}",
                ]);
            }

            return $quotation;
        });
    }

    /**
     * Management approves internal discount sign-off.
     */
    public function approveDiscount(Quotation $quotation, User $approver): Quotation
    {
        $quotation->update([
            'internal_approval_status' => 'approved',
            'discount_approved_by_id' => $approver->id,
            'discount_approved_at' => now(),
        ]);

        return $quotation;
    }

    /**
     * Management rejects internal discount sign-off.
     */
    public function rejectDiscount(Quotation $quotation, User $approver, ?string $reason = null): Quotation
    {
        $quotation->update([
            'internal_approval_status' => 'rejected',
            'discount_approved_by_id' => $approver->id,
            'discount_approved_at' => now(),
            'rejection_reason' => $reason ? mb_substr($reason, 0, 255) : null,
        ]);

        return $quotation;
    }

    /**
     * Create a new Revision (v2, v3) for a Quotation upon customer rejection or edit request.
     */
    public function createRevision(Quotation $existingQuotation): Quotation
    {
        return DB::transaction(function () use ($existingQuotation) {
            $maxVersion = (int) Quotation::where('company_id', $existingQuotation->company_id)
                ->where('quotation_number', $existingQuotation->quotation_number)
                ->max('version_number');
            $nextVersion = max($maxVersion, (int) $existingQuotation->version_number) + 1;
            $parentQuoteId = $existingQuotation->parent_quotation_id ?: $existingQuotation->id;

            $newRevision = Quotation::create([
                'company_id' => $existingQuotation->company_id,
                'parent_quotation_id' => $parentQuoteId,
                'lead_id' => $existingQuotation->lead_id,
                'customer_id' => $existingQuotation->customer_id,
                'bank_account_id' => $existingQuotation->bank_account_id,
                'payment_mode_id' => $existingQuotation->payment_mode_id,
                'dispatch_method_id' => $existingQuotation->dispatch_method_id,
                'created_by_id' => Auth::id(),
                'quotation_number' => $existingQuotation->quotation_number,
                'version_number' => $nextVersion,
                'acceptance_token' => Str::random(40),
                'is_igst' => (bool) $existingQuotation->is_igst,
                'internal_approval_status' => $existingQuotation->internal_approval_status,
                'customer_acceptance' => 'draft',
                'terms_and_conditions_snapshot' => $existingQuotation->terms_and_conditions_snapshot,
                'subtotal_amount' => $existingQuotation->subtotal_amount,
                'discount_amount' => $existingQuotation->discount_amount,
                'tax_amount' => $existingQuotation->tax_amount,
                'total_amount' => $existingQuotation->total_amount,
                'valid_until' => now()->addDays(15)->toDateString(),
            ]);

            // Duplicate Line Items
            foreach ($existingQuotation->items as $item) {
                QuotationItem::create([
                    'company_id' => $existingQuotation->company_id,
                    'quotation_id' => $newRevision->id,
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                    'customization_option_id' => $item->customization_option_id,
                    'print_position_id' => $item->print_position_id,
                    'print_position_name' => $item->print_position_name,
                    'product_name_snapshot' => $item->product_name_snapshot,
                    'sku_snapshot' => $item->sku_snapshot,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'discount_percent' => $item->discount_percent,
                    'customization_setup_cost' => $item->customization_setup_cost,
                    'customization_unit_cost' => $item->customization_unit_cost,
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

            return $newRevision;
        });
    }
}
