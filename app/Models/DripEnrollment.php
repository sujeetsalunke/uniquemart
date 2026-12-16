<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DripEnrollment extends Model
{
    use TenancyScope;

    protected $fillable = [
        'company_id',
        'sequence_id',
        'lead_id',
        'current_step_order',
        'status',
        'next_run_at',
        'enrolled_at',
        'completed_at',
    ];

    protected $casts = [
        'next_run_at' => 'datetime',
        'enrolled_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function sequence(): BelongsTo
    {
        return $this->belongsTo(DripSequence::class, 'sequence_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }
}
