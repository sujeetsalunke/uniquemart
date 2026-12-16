<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    use TenancyScope;

    protected $table = 'masters_bank_accounts';

    protected $fillable = [
        'company_id',
        'account_title',
        'bank_name',
        'account_holder_name',
        'account_number',
        'ifsc_code',
        'branch_name',
        'upi_id',
        'qr_code_image_path',
        'is_primary',
        'is_active',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'is_active' => 'boolean',
    ];
}
