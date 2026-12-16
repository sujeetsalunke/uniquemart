<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory, TenancyScope;

    protected $fillable = [
        'company_id',
        'order_id',
        'product_id',
        'variant_id',
        'customization_option_id',
        'print_position_id',
        'print_position_name',
        'product_name_snapshot',
        'sku_snapshot',
        'uom',
        'variant_attributes_snapshot',
        'quantity',
        'unit_price',
        'discount_percent',
        'customization_setup_cost',
        'customization_unit_cost',
        'hsn_code',
        'gst_rate',
        'taxable_amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'tax_amount',
        'total_amount',
    ];

    protected $casts = [
        'variant_attributes_snapshot' => 'array',
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'customization_setup_cost' => 'decimal:2',
        'customization_unit_cost' => 'decimal:2',
        'gst_rate' => 'decimal:2',
        'taxable_amount' => 'decimal:2',
        'cgst_amount' => 'decimal:2',
        'sgst_amount' => 'decimal:2',
        'igst_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function customizationOption(): BelongsTo
    {
        return $this->belongsTo(CustomizationOption::class, 'customization_option_id');
    }

    public function printPosition(): BelongsTo
    {
        return $this->belongsTo(PrintPosition::class, 'print_position_id');
    }
}
