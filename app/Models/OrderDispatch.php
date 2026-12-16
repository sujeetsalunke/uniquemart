<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderDispatch extends Model
{
    use HasFactory, TenancyScope;

    protected $fillable = [
        'company_id',
        'order_id',
        'created_by_id',
        'dispatch_method_id',
        'packaging_type_id',
        'warehouse_id',
        'challan_number',
        'dispatch_type',
        'dispatch_date',
        'courier_name',
        'tracking_number',
        'tracking_url',
        'boxes_count',
        'total_weight_kg',
        'challan_document_path',
        'status',
        'recipient_name',
        'delivery_acknowledgment_path',
        'notes',
    ];

    protected $casts = [
        'dispatch_date' => 'date',
        'boxes_count' => 'integer',
        'total_weight_kg' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function dispatchMethod(): BelongsTo
    {
        return $this->belongsTo(DispatchMethod::class, 'dispatch_method_id');
    }

    public function packagingType(): BelongsTo
    {
        return $this->belongsTo(PackagingType::class, 'packaging_type_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }
}
