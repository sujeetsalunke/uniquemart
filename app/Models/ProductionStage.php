<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class ProductionStage extends Model
{
    use TenancyScope;

    protected $table = 'masters_production_stages';

    protected $fillable = [
        'company_id',
        'stage_code',
        'name',
        'sort_order',
        'color_tag',
        'is_mandatory',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_mandatory' => 'boolean',
        'is_active' => 'boolean',
    ];
}
