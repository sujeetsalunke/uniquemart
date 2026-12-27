<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWebsiteLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('items'))) {
            $decoded = json_decode($this->input('items'), true);
            if (is_array($decoded)) {
                $this->merge(['items' => $decoded]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'contact_name' => ['required', 'string', 'min:2', 'max:191'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{10,20}$/'],
            'company_name' => ['required', 'string', 'min:2', 'max:191'],
            'email' => ['nullable', 'email', 'max:191'],
            'marketing_opt_in' => ['nullable', 'boolean'],
            'city' => ['nullable', 'string', 'max:100'],
            'industry' => ['nullable', 'string', 'max:100'],
            'gst_number' => ['nullable', 'string', 'max:15'],
            'is_sample_request' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'utm_source' => ['nullable', 'string', 'max:64'],
            'utm_medium' => ['nullable', 'string', 'max:64'],
            'utm_campaign' => ['nullable', 'string', 'max:128'],
            // Disallow .svg on public anonymous uploads to prevent Stored XSS
            'logo_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,pdf', 'max:5120'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.product_id' => ['required_with:items', 'integer', 'exists:products,id'],
            'items.*.variant_id' => ['nullable', 'integer'],
            'items.*.customization_option_id' => ['nullable', 'integer'],
            'items.*.print_position_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1', 'max:1000000'],
            'items.*.branding_notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
