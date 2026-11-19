<?php

namespace App\Models;

use App\Traits\HasAuditAttribution;
use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasAuditAttribution, HasFactory, SoftDeletes, TenancyScope;

    protected $fillable = [
        'company_id',
        'category_id',
        'sku',
        'name',
        'slug',
        'hsn_code',
        'gst_rate',
        'base_cost',
        'selling_price',
        'moq',
        'short_description',
        'long_description',
        'is_featured',
        'is_bestseller',
        'is_active',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function bulkPricing(): HasMany
    {
        return $this->hasMany(ProductBulkPricing::class)->orderBy('min_qty');
    }

    public function media(): HasMany
    {
        return $this->hasMany(ProductMedia::class)->orderBy('sort_order');
    }
}
