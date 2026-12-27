<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class EmailCenterVersion extends Model
{
    use TenancyScope;

    protected $fillable = ['company_id', 'template_id', 'version_number', 'subject', 'body_html', 'state', 'created_by', 'published_by', 'published_at'];

    protected $casts = ['published_at' => 'datetime'];
}
