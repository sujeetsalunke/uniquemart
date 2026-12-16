<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeTarget extends Model
{
    use TenancyScope;

    protected $fillable = [
        'company_id',
        'user_id',
        'daily_calls_target',
        'daily_interested_target',
        'monthly_quotations_target',
        'monthly_revenue_target',
    ];

    protected $casts = [
        'monthly_revenue_target' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
