<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterLeadStatus extends Model
{
    protected $table = 'masters_lead_statuses';

    protected $fillable = ['company_id', 'name', 'sort_order', 'is_won', 'is_lost'];
}
