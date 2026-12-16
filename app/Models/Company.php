<?php

namespace App\Models;

use App\Traits\HasAuditAttribution;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasAuditAttribution, HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'trade_name',
        'slug',
        'email',
        'phone',
        'gstin',
        'pan_number',
        'state_code',
        'address',
        'city',
        'pincode',
        'msme_registration_no',
        'website',
        'authorized_signatory_name',
        'bank_name',
        'bank_account_no',
        'bank_ifsc',
        'bank_branch',
        'upi_id',
        'logo_path',
        'stamp_path',
        'status',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
