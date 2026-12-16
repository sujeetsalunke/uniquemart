<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class SampleStatus extends Model
{
    use TenancyScope;

    protected $table = 'masters_sample_statuses';

    protected $fillable = [
        'company_id',
        'name',
        'sort_order',
        'color_tag',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];
}
