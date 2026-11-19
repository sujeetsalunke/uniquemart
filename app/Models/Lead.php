<?php

namespace App\Models;

use App\Traits\HasAuditAttribution;
use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use HasAuditAttribution, HasFactory, SoftDeletes, TenancyScope;

    protected $fillable = [
        'company_id',
        'owner_id',
        'source_id',
        'status_id',
        'lost_reason_id',
        'customer_id',
        'lead_code',
        'contact_name',
        'company_name',
        'phone',
        'whatsapp_number',
        'email',
        'city',
        'state_code',
        'requirement_description',
        'transferred_from_user_id',
        'transfer_reason',
        'priority',
        'estimated_value',
        'next_followup_at',
        'last_contacted_at',
        'sla_breached_at',
        'won_at',
        'lost_at',
    ];

    protected $casts = [
        'next_followup_at' => 'datetime',
        'last_contacted_at' => 'datetime',
        'sla_breached_at' => 'datetime',
        'won_at' => 'datetime',
        'lost_at' => 'datetime',
        'estimated_value' => 'decimal:2',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function transferredFrom(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transferred_from_user_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(MasterLeadSource::class, 'source_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterLeadStatus::class, 'status_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function followups(): HasMany
    {
        return $this->hasMany(LeadFollowup::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(LeadNote::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    /**
     * Check if lead has breached the < 2h SLA clock requirement.
     */
    public function isSlaBreached(): bool
    {
        if ($this->sla_breached_at) {
            return true;
        }

        if ($this->last_contacted_at || ($this->status && ($this->status->is_won || $this->status->is_lost))) {
            return false;
        }

        return $this->created_at && $this->created_at->diffInHours(now()) >= 2;
    }
}
