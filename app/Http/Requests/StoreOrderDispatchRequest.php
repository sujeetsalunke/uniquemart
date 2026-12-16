<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreOrderDispatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $companyId = Auth::user()->company_id;

        return [
            'dispatch_type' => ['nullable', 'in:partial,final'],
            'dispatch_date' => ['required', 'date'],
            'dispatch_method_id' => ['nullable', 'integer', Rule::exists('masters_dispatch_methods', 'id')->where('company_id', $companyId)],
            'packaging_type_id' => ['nullable', 'integer', Rule::exists('masters_packaging_types', 'id')->where('company_id', $companyId)],
            'warehouse_id' => ['nullable', 'integer', Rule::exists('masters_warehouses', 'id')->where('company_id', $companyId)],
            'courier_name' => ['required', 'string', 'max:128'],
            'tracking_number' => ['nullable', 'string', 'max:128'],
            'tracking_url' => ['nullable', 'url', 'max:255'],
            'boxes_count' => ['nullable', 'integer', 'min:1'],
            'total_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'recipient_name' => ['nullable', 'string', 'max:191'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_self_pickup' => ['sometimes', 'boolean'],
        ];
    }
}
