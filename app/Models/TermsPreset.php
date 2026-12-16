<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class TermsPreset extends Model
{
    use TenancyScope;

    protected $table = 'masters_terms_presets';

    protected $fillable = [
        'company_id',
        'title',
        'terms_content',
        'is_default',
        'is_active',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];
}
