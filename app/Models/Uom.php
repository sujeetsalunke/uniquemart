<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class Uom extends Model
{
    use TenancyScope;

    protected $table = 'masters_uoms';

    protected $fillable = [
        'company_id',
        'code',
        'name',
        'is_fractional',
        'is_active',
    ];

    protected $casts = [
        'is_fractional' => 'boolean',
        'is_active' => 'boolean',
    ];
}
