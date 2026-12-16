<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    use TenancyScope;
    protected $table = 'masters_email_templates';

    protected $fillable = [
        'company_id',
        'code',
        'name',
        'category',
        'subject',
        'body_html',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
