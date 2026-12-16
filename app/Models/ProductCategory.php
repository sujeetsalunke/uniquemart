<?php

namespace App\Models;

use App\Traits\HasAuditAttribution;
use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCategory extends Model
{
    use HasAuditAttribution, HasFactory, TenancyScope;

    protected $fillable = [
        'company_id',
        'parent_id',
        'name',
        'slug',
        'description',
        'default_uom',
        'show_fabric_spec',
        'variant_dimension_label',
        'default_hsn_code',
        'default_gst_rate',
        'is_kit',
        'is_customizable',
        'show_print_position',
        'default_spec_labels_json',
        'icon_path',
        'banner_path',
        'sort_order',
        'is_featured',
        'is_active',
        'meta_title',
        'meta_description',
        'meta_keywords',
    ];

    protected $casts = [
        'show_fabric_spec' => 'boolean',
        'is_kit' => 'boolean',
        'is_customizable' => 'boolean',
        'show_print_position' => 'boolean',
        'default_spec_labels_json' => 'array',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'default_gst_rate' => 'decimal:2',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(ProductCategory::class, 'parent_id')->orderBy('sort_order');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }
}
