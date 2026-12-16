<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $companyId = Auth::user()->company_id;

        return [
            'quotation_id' => [
                'nullable',
                'integer',
                Rule::exists('quotations', 'id')->where('company_id', $companyId),
            ],
            'customer_id' => [
                'required_without:quotation_id',
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->where('company_id', $companyId),
            ],
            'po_number' => ['nullable', 'string', 'max:128'],
            'po_date' => ['nullable', 'date'],
            'po_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'order_type' => ['nullable', 'in:stock,custom'],
            'require_artwork_approval' => ['nullable', 'boolean'],
            'target_dispatch_date' => ['nullable', 'date'],
            'delivery_address' => ['nullable', 'string', 'max:1000'],
            'delivery_city' => ['nullable', 'string', 'max:64'],
            'delivery_state_code' => ['nullable', 'string', 'max:2'],
            'delivery_pincode' => ['nullable', 'string', 'max:10'],
            'special_instructions' => ['nullable', 'string', 'max:2000'],
            'items' => ['required_without:quotation_id', 'nullable', 'array', 'min:1'],
            'items.*.product_id' => [
                'nullable',
                'integer',
                Rule::exists('products', 'id')->where('company_id', $companyId),
            ],
            'items.*.product_name_snapshot' => ['required_with:items', 'string', 'max:191'],
            'items.*.sku_snapshot' => ['nullable', 'string', 'max:64'],
            'items.*.uom' => ['nullable', 'string', 'max:16'],
            'items.*.print_position_id' => [
                'nullable',
                'integer',
                Rule::exists('masters_print_positions', 'id')->where('company_id', $companyId),
            ],
            'items.*.print_position_name' => ['nullable', 'string', 'max:128'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
            'items.*.unit_price' => ['required_with:items', 'numeric', 'min:0'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.customization_setup_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.customization_unit_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.hsn_code' => ['nullable', 'string', 'max:16'],
            'items.*.gst_rate' => ['nullable', 'numeric', 'min:0', 'max:28'],
        ];
    }
}
