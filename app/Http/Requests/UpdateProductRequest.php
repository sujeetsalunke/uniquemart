<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $companyId = Auth::user()->company_id;
        $product = $this->route('product');
        $productId = is_object($product) ? $product->id : $product;

        return [
            'name' => ['required', 'string', 'max:191'],
            'sku' => [
                'required',
                'string',
                'max:64',
                Rule::unique('products', 'sku')
                    ->where('company_id', $companyId)
                    ->ignore($productId),
            ],
            'category_id' => ['required', Rule::exists('product_categories', 'id')->where('company_id', $companyId)],
            'brand_id' => ['nullable', Rule::exists('masters_brands', 'id')->where('company_id', $companyId)],
            'hsn_code' => ['required', 'string', 'max:16'],
            'gst_rate' => ['required', 'numeric', 'min:0', 'max:28'],
            'base_cost' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'show_price' => ['nullable', 'boolean'],
            'moq' => ['required', 'integer', 'min:1'],
            'uom' => ['nullable', 'string', 'max:16'],
            'fabric_id' => ['nullable', Rule::exists('masters_fabrics', 'id')->where('company_id', $companyId)],
            'short_description' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'photo_color' => ['nullable', 'string', 'max:64'],
            'media_colors' => ['nullable', 'array'],
            'media_colors.*' => ['nullable', 'string', 'max:64'],
            'variants' => ['nullable', 'array'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.variant_sku' => ['nullable', 'string', 'max:64', 'distinct'],
            'variants.*.color' => ['nullable', 'string', 'max:64'],
            'variants.*.size' => ['nullable', 'string', 'max:32'],
            'variants.*.price_modifier' => ['nullable', 'numeric'],
            'variants.*.stock_quantity' => ['nullable', 'integer', 'min:0'],
            'bulk_pricing' => ['nullable', 'array'],
            'bulk_pricing.*.min_qty' => ['required_with:bulk_pricing', 'integer', 'min:1'],
            'bulk_pricing.*.max_qty' => ['nullable', 'integer', 'min:1'],
            'bulk_pricing.*.discount_type' => ['nullable', 'in:percentage,flat_price'],
            'bulk_pricing.*.discount_value' => ['required_with:bulk_pricing', 'numeric', 'min:0'],
            'specs_json' => ['nullable', 'array', 'max:25'],
            'occasions_json' => ['nullable', 'array', 'max:15'],
            'occasions_json.*' => ['string', 'max:64'],
            'meta_title' => ['nullable', 'string', 'max:191'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:255'],
        ];
    }
}
