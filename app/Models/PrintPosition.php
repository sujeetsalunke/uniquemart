<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class PrintPosition extends Model
{
    use TenancyScope;

    protected $table = 'masters_print_positions';

    protected $fillable = [
        'company_id',
        'applicable_category',
        'name',
        'code',
        'max_print_width_cm',
        'max_print_height_cm',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'max_print_width_cm' => 'decimal:2',
        'max_print_height_cm' => 'decimal:2',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];
}
