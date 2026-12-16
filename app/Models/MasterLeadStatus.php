<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class MasterLeadStatus extends Model
{
    use TenancyScope;

    protected $table = 'masters_lead_statuses';

    protected $fillable = ['company_id', 'name', 'sort_order', 'is_won', 'is_lost'];
}
