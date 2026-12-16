<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $companyId = auth()->user()?->company_id;

        return [
            'contact_name' => ['required', 'string', 'max:191'],
            'designation' => ['nullable', 'string', 'max:128'],
            'company_name' => ['nullable', 'string', 'max:191'],
            'phone' => ['required', 'string', 'max:32'],
            'alternate_phone' => ['nullable', 'string', 'max:32'],
            'whatsapp_number' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:191'],
            'gst_number' => ['nullable', 'string', 'max:15'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state_code' => ['nullable', 'string', 'max:2'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'industry' => ['nullable', 'string', 'max:64'],
            'product_category_inquiry' => ['nullable', 'string', 'max:128'],
            'moq' => ['nullable', 'integer', 'min:1'],
            'requirement_description' => ['nullable', 'string', 'max:3000'],
            'estimated_value' => ['nullable', 'numeric', 'min:0'],
            'lead_priority' => ['nullable', 'in:hot,warm,cold'],
            'source_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('masters_lead_sources', 'id')->where('company_id', $companyId)],
            'status_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('masters_lead_statuses', 'id')->where('company_id', $companyId)],
            'is_existing_customer' => ['nullable', 'boolean'],
            'items' => ['nullable', 'array'],
            'items.*.category_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('product_categories', 'id')->where('company_id', $companyId)],
            'items.*.item_name' => ['required_with:items', 'string', 'max:191'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.target_budget' => ['nullable', 'numeric', 'min:0'],
            'items.*.specifications' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'contact_name' => 'contact person name',
            'designation' => 'designation',
            'company_name' => 'company name',
            'phone' => 'primary mobile number',
            'alternate_phone' => 'alternate phone number',
            'whatsapp_number' => 'WhatsApp number',
            'email' => 'email address',
            'gst_number' => 'GSTIN number',
            'address' => 'company address',
            'pincode' => 'pincode',
            'industry' => 'industry sector',
            'product_category_inquiry' => 'product category',
            'moq' => 'order quantity (MOQ)',
            'requirement_description' => 'customization requirements',
            'estimated_value' => 'estimated order budget',
            'lead_priority' => 'lead priority',
            'source_id' => 'lead source',
            'status_id' => 'initial stage',
        ];
    }
}
