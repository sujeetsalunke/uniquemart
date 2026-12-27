<?php

namespace App\Models;

use App\Traits\HasAuditAttribution;
use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quotation extends Model
{
    use HasAuditAttribution, HasFactory, SoftDeletes, TenancyScope;

    protected $fillable = [
        'company_id',
        'parent_quotation_id',
        'lead_id',
        'customer_id',
        'bank_account_id',
        'payment_mode_id',
        'dispatch_method_id',
        'created_by_id',
        'quotation_number',
        'version_number',
        'acceptance_token',
        'is_igst',
        'internal_approval_status',
        'discount_approved_by_id',
        'discount_approved_at',
        'customer_acceptance',
        'customer_acceptance_channel',
        'customer_acceptance_evidence_path',
        'rejection_reason',
        'terms_and_conditions_snapshot',
        'subtotal_amount',
        'discount_amount',
        'round_off_amount',
        'tax_amount',
        'total_amount',
        'sent_at',
        'viewed_at',
        'accepted_at',
        'rejected_at',
        'valid_until',
        'pdf_path',
    ];

    protected $casts = [
        'valid_until' => 'date',
        'sent_at' => 'datetime',
        'viewed_at' => 'datetime',
        'accepted_at' => 'datetime',
        'rejected_at' => 'datetime',
        'discount_approved_at' => 'datetime',
        'is_igst' => 'boolean',
    ];

    public function isInternallyCleared(): bool
    {
        return in_array($this->internal_approval_status, ['not_required', 'approved'], true);
    }

    public function canBeAcceptedByCustomer(): bool
    {
        return $this->canBeSharedWithCustomer() && $this->customer_acceptance !== 'accepted';
    }

    public function canBeSharedWithCustomer(): bool
    {
        return $this->isInternallyCleared()
            && ! in_array($this->customer_acceptance, ['rejected', 'expired'], true)
            && (! $this->valid_until || ! $this->valid_until->lt(today()));
    }

    public function whatsappHistoryLabel(): string
    {
        return "Quotation {$this->quotation_number} (v{$this->version_number})";
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function parentQuotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'parent_quotation_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(Quotation::class, 'parent_quotation_id')->orderBy('version_number');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'bank_account_id');
    }

    public function paymentMode(): BelongsTo
    {
        return $this->belongsTo(PaymentMode::class, 'payment_mode_id');
    }

    public function dispatchMethod(): BelongsTo
    {
        return $this->belongsTo(DispatchMethod::class, 'dispatch_method_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function discountApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'discount_approved_by_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class)->where('status', '!=', 'cancelled');
    }
}
