<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class MasterLeadSource extends Model
{
    use TenancyScope;

    protected $table = 'masters_lead_sources';

    protected $fillable = ['company_id', 'name', 'is_active'];
}
