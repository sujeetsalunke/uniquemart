<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DripSequenceStep extends Model
{
    protected $fillable = [
        'sequence_id',
        'step_order',
        'delay_days',
        'channel',
        'subject',
        'message_body',
    ];

    public function sequence(): BelongsTo
    {
        return $this->belongsTo(DripSequence::class, 'sequence_id');
    }
}
