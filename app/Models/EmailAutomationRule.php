<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class EmailAutomationRule extends Model
{
    use TenancyScope;

    protected $fillable = ['company_id', 'event_key', 'mode', 'delay_minutes', 'timezone', 'quiet_start', 'quiet_end', 'daily_limit', 'updated_by'];
}
