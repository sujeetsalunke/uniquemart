<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterLeadSource extends Model
{
    protected $table = 'masters_lead_sources';

    protected $fillable = ['company_id', 'name', 'is_active'];
}
