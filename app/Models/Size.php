<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class Size extends Model
{
    use TenancyScope;

    protected $table = 'masters_sizes';

    protected $fillable = [
        'company_id',
        'category_type',
        'code',
        'name',
        'chest_size_inches',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'chest_size_inches' => 'decimal:1',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];
}
