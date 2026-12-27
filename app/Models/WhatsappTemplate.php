<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class WhatsappTemplate extends Model
{
    use TenancyScope;

    protected $table = 'masters_whatsapp_templates';

    protected $fillable = [
        'company_id',
        'code',
        'title',
        'meta_template_name',
        'meta_language',
        'meta_category',
        'meta_status',
        'template_body',
        'available_variables',
        'is_active',
    ];

    protected $casts = [
        'available_variables' => 'array',
        'is_active' => 'boolean',
    ];
}
