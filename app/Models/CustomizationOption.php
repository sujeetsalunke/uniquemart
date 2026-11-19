<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomizationOption extends Model
{
    use HasFactory, TenancyScope;

    protected $fillable = [
        'company_id',
        'name',
        'type',
        'setup_cost',
        'unit_cost',
        'is_active',
    ];
}
