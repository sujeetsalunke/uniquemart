<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class MarketingSegment extends Model
{
    use TenancyScope;

    protected $fillable = [
        'company_id',
        'name',
        'target_type',
        'filters_json',
        'cached_count',
        'created_by',
    ];

    protected $casts = [
        'filters_json' => 'array',
    ];
}
