<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadItem extends Model
{
    use HasFactory, TenancyScope;

    protected $fillable = [
        'company_id',
        'lead_id',
        'category_id',
        'item_name',
        'quantity',
        'target_budget',
        'specifications',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'target_budget' => 'decimal:2',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }
}
