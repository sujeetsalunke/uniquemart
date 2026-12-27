<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class EmailDispatch extends Model
{
    use TenancyScope;

    protected $fillable = ['company_id', 'idempotency_key', 'event_key', 'entity_type', 'entity_id', 'template_version_id', 'recipient', 'subject', 'body_html', 'attachment_refs', 'state', 'attempts', 'next_attempt_at', 'accepted_at', 'error_code', 'created_by'];

    protected $casts = ['attachment_refs' => 'array', 'next_attempt_at' => 'datetime', 'accepted_at' => 'datetime'];
}
