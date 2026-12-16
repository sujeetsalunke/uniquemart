<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    use TenancyScope;

    protected $table = 'masters_vendors';

    protected $fillable = [
        'company_id',
        'vendor_code',
        'name',
        'service_type',
        'contact_person',
        'phone',
        'email',
        'gstin',
        'city',
        'address',
        'payment_terms_days',
        'is_active',
    ];

    protected $casts = [
        'payment_terms_days' => 'integer',
        'is_active' => 'boolean',
    ];
}
