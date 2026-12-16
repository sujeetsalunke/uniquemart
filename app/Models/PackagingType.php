<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class PackagingType extends Model
{
    use TenancyScope;

    protected $table = 'masters_packaging_types';

    protected $fillable = [
        'company_id',
        'name',
        'cost_per_unit',
        'is_active',
    ];

    protected $casts = [
        'cost_per_unit' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}
