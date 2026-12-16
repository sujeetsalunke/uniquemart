<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationItem extends Model
{
    use HasFactory, TenancyScope;

    protected $fillable = [
        'company_id',
        'quotation_id',
        'product_id',
        'variant_id',
        'customization_option_id',
        'print_position_id',
        'print_position_name',
        'product_name_snapshot',
        'sku_snapshot',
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

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function printPosition(): BelongsTo
    {
        return $this->belongsTo(PrintPosition::class, 'print_position_id');
    }

    public function customizationOption(): BelongsTo
    {
        return $this->belongsTo(CustomizationOption::class, 'customization_option_id');
    }
}
