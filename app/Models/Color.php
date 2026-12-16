<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class Color extends Model
{
    use TenancyScope;

    protected $table = 'masters_colors';

    protected $fillable = [
        'company_id',
        'name',
        'hex_code',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
