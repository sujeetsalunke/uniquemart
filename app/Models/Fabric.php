<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class Fabric extends Model
{
    use TenancyScope;

    protected $table = 'masters_fabrics';

    protected $fillable = [
        'company_id',
        'name',
        'gsm',
        'composition',
        'suitable_for',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
