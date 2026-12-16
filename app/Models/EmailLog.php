<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLog extends Model
{
    use TenancyScope;
    protected $fillable = [
        'company_id',
        'lead_id',
        'customer_id',
        'quotation_id',
        'order_id',
        'sent_by',
        'template_id',
        'to_email',
        'cc_email',
        'subject',
        'body_html',
        'attachment_names',
        'status',
        'error_message',
        'sent_at',
    ];

    protected $casts = [
        'attachment_names' => 'array',
        'sent_at' => 'datetime',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
