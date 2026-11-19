<?php

namespace App\Models;

use App\Traits\HasAuditAttribution;
use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasAuditAttribution, HasFactory, SoftDeletes, TenancyScope;

    protected $fillable = [
        'company_id',
        'user_id',
        'employee_code',
        'reporting_manager_id',
        'department',
        'designation',
        'joining_date',
        'exit_date',
        'employment_type',
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
    ];

    protected function casts(): array
    {
        return [
            'joining_date' => 'date',
            'exit_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reportingManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporting_manager_id');
    }
}
