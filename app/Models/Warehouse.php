<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    use TenancyScope;

    protected $table = 'masters_warehouses';

    protected $fillable = [
        'company_id',
        'name',
        'code',
        'address',
        'city',
        'is_default',
        'is_active',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];
}
