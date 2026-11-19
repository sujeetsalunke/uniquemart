<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeadMerge extends Model
{
    use HasFactory, TenancyScope;

    protected $fillable = [
        'company_id',
        'primary_lead_id',
        'merged_lead_id',
        'merged_by_user_id',
        'merged_by_name',
    ];
}
