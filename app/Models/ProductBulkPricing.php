<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductBulkPricing extends Model
{
    use HasFactory, TenancyScope;

    protected $table = 'product_bulk_pricing';

    protected $fillable = [
        'company_id',
        'product_id',
        'min_qty',
        'max_qty',
        'discount_type',
        'discount_value',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
