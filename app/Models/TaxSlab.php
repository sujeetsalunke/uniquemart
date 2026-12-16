<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class TaxSlab extends Model
{
    use TenancyScope;

    protected $table = 'masters_tax_slabs';

    protected $fillable = [
        'company_id',
        'hsn_code',
        'description',
        'gst_rate',
        'cgst_rate',
        'sgst_rate',
        'igst_rate',
        'is_active',
    ];

    protected $casts = [
        'gst_rate' => 'decimal:2',
        'cgst_rate' => 'decimal:2',
        'sgst_rate' => 'decimal:2',
        'igst_rate' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}
