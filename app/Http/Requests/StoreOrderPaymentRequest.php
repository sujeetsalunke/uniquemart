<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreOrderPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(Auth::user()?->role?->name, ['super_admin', 'admin', 'accountant', 'sales_manager'], true);
    }

    public function rules(): array
    {
        $companyId = Auth::user()->company_id;

        return [
            'payment_type' => ['required', 'in:advance,balance,full,ad_hoc'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'payment_mode_id' => ['nullable', 'integer', Rule::exists('masters_payment_modes', 'id')->where('company_id', $companyId)],
            'bank_account_id' => ['nullable', 'integer', Rule::exists('masters_bank_accounts', 'id')->where('company_id', $companyId)],
            'payment_mode' => ['nullable', 'string', 'max:64'],
            'transaction_reference' => ['nullable', 'string', 'max:128'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
