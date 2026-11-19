<?php

namespace App\Http\Controllers;

use App\Models\CustomizationOption;
use App\Models\Product;
use App\Models\ProductBulkPricing;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(): Response
    {
        $companyId = Auth::user()->company_id;
        $products = Product::where('company_id', $companyId)
            ->with(['category', 'variants', 'bulkPricing', 'media'])
            ->orderBy('id', 'desc')
            ->get();

        return Inertia::render('Products/Index', [
            'products' => $products,
        ]);
    }

    public function create(): Response
    {
        $companyId = Auth::user()->company_id;
        $categories = ProductCategory::where('company_id', $companyId)->get();
        $customizationOptions = CustomizationOption::where('company_id', $companyId)->get();

        return Inertia::render('Products/Create', [
            'categories' => $categories,
            'customizationOptions' => $customizationOptions,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'sku' => 'required|string|max:64',
            'category_id' => 'required|exists:product_categories,id',
            'hsn_code' => 'required|string|max:16',
            'gst_rate' => 'required|numeric|min:0',
            'base_cost' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'moq' => 'required|integer|min:1',
            'short_description' => 'nullable|string',
            'variants' => 'nullable|array',
            'variants.*.variant_sku' => 'nullable|string',
            'variants.*.color' => 'nullable|string',
            'variants.*.size' => 'nullable|string',
            'variants.*.price_modifier' => 'nullable|numeric',
            'variants.*.stock_quantity' => 'nullable|integer',
            'bulk_pricing' => 'nullable|array',
            'bulk_pricing.*.min_qty' => 'required_with:bulk_pricing|integer|min:1',
            'bulk_pricing.*.max_qty' => 'nullable|integer',
            'bulk_pricing.*.discount_type' => 'nullable|in:percentage,flat_price',
            'bulk_pricing.*.discount_value' => 'required_with:bulk_pricing|numeric|min:0',
        ]);

        $companyId = Auth::user()->company_id;

        $product = Product::create([
            'company_id' => $companyId,
            'category_id' => $validated['category_id'],
            'sku' => $validated['sku'],
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'hsn_code' => $validated['hsn_code'],
            'gst_rate' => $validated['gst_rate'],
            'base_cost' => $validated['base_cost'],
            'selling_price' => $validated['selling_price'],
            'moq' => $validated['moq'],
            'short_description' => $validated['short_description'] ?? null,
            'is_active' => true,
        ]);

        // Add Variants if provided
        if (! empty($validated['variants'])) {
            foreach ($validated['variants'] as $v) {
                ProductVariant::create([
                    'company_id' => $companyId,
                    'product_id' => $product->id,
                    'variant_sku' => $v['variant_sku'] ?? ($product->sku.'-'.strtoupper($v['color'] ?? 'VAR')),
                    'color' => $v['color'] ?? null,
                    'size' => $v['size'] ?? null,
                    'price_modifier' => $v['price_modifier'] ?? 0.00,
                    'stock_quantity' => $v['stock_quantity'] ?? 100,
                ]);
            }
        }

        // Add Bulk Tier Pricing if provided
        if (! empty($validated['bulk_pricing'])) {
            foreach ($validated['bulk_pricing'] as $bp) {
                ProductBulkPricing::create([
                    'company_id' => $companyId,
                    'product_id' => $product->id,
                    'min_qty' => $bp['min_qty'],
                    'max_qty' => $bp['max_qty'] ?? null,
                    'discount_type' => $bp['discount_type'] ?? 'percentage',
                    'discount_value' => $bp['discount_value'],
                ]);
            }
        }

        return redirect()->route('products.index')->with('success', 'Product created successfully!');
    }
}
