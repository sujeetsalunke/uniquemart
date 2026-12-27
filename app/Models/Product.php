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
        'brand_id',
        'sku',
        'name',
        'slug',
        'hsn_code',
        'gst_rate',
        'base_cost',
        'selling_price',
        'show_price',
        'moq',
        'uom',
        'fabric_id',
        'short_description',
        'long_description',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'occasions_json',
        'specs_json',
        'is_featured',
        'is_bestseller',
        'is_active',
    ];

    protected $casts = [
        'occasions_json' => 'array',
        'specs_json' => 'array',
        'is_featured' => 'boolean',
        'is_bestseller' => 'boolean',
        'is_active' => 'boolean',
        'gst_rate' => 'decimal:2',
        'base_cost' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'show_price' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function fabric(): BelongsTo
    {
        return $this->belongsTo(Fabric::class, 'fabric_id');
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
