<?php

namespace App\Models;

use App\Traits\HasAuditAttribution;
use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasAuditAttribution, HasFactory, SoftDeletes, TenancyScope;

    protected $fillable = [
        'company_id',
        'quotation_id',
        'customer_id',
        'lead_id',
        'created_by_id',
        'assigned_to_id',
        'order_number',
        'po_number',
        'po_date',
        'po_document_path',
        'order_type',
        'require_artwork_approval',
        'status',
        'target_dispatch_date',
        'is_igst',
        'subtotal_amount',
        'customization_amount',
        'discount_amount',
        'taxable_amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'tax_amount',
        'round_off_amount',
        'total_amount',
        'paid_amount',
        'balance_amount',
        'payment_status',
        'delivery_address',
        'delivery_city',
        'delivery_state_code',
        'delivery_pincode',
        'special_instructions',
        'confirmed_at',
        'artwork_approved_at',
        'in_production_at',
        'ready_for_dispatch_at',
        'dispatched_at',
        'delivered_at',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected $casts = [
        'po_date' => 'date',
        'target_dispatch_date' => 'date',
        'is_igst' => 'boolean',
        'require_artwork_approval' => 'boolean',
        'subtotal_amount' => 'decimal:2',
        'customization_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'taxable_amount' => 'decimal:2',
        'cgst_amount' => 'decimal:2',
        'sgst_amount' => 'decimal:2',
        'igst_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'round_off_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance_amount' => 'decimal:2',
        'confirmed_at' => 'datetime',
        'artwork_approved_at' => 'datetime',
        'in_production_at' => 'datetime',
        'ready_for_dispatch_at' => 'datetime',
        'dispatched_at' => 'datetime',
        'delivered_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function artworkProofs(): HasMany
    {
        return $this->hasMany(OrderArtworkProof::class)->orderByDesc('version_number');
    }

    public function productionStages(): HasMany
    {
        return $this->hasMany(OrderProductionStage::class)->orderBy('sort_order');
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(OrderDispatch::class)->latest();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class)->latest('payment_date');
    }
}
