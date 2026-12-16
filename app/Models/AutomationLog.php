<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class AutomationLog extends Model
{
    use TenancyScope;
    protected $fillable = [
        'company_id',
        'rule_key',
        'entity_type',
        'entity_id',
        'milestone_key',
        'channel',
        'status',
        'notes',
        'executed_at',
    ];

    protected $casts = [
        'executed_at' => 'datetime',
    ];
}
