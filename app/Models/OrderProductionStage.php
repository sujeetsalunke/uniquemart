<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderProductionStage extends Model
{
    use HasFactory, TenancyScope;

    protected $fillable = [
        'company_id',
        'order_id',
        'production_stage_id',
        'vendor_id',
        'updated_by_id',
        'stage_name',
        'sort_order',
        'status',
        'target_date',
        'started_at',
        'completed_at',
        'notes',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'target_date' => 'date',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function productionStage(): BelongsTo
    {
        return $this->belongsTo(ProductionStage::class, 'production_stage_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }
}
