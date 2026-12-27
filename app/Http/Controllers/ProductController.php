<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\CustomizationOption;
use App\Models\Product;
use App\Models\ProductBulkPricing;
use App\Models\ProductCategory;
use App\Models\ProductMedia;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function catalogPdf(\Illuminate\Http\Request $request)
    {
        $this->ensurePermission('products', 'export');
        $companyId = Auth::user()->company_id;
        $company = \App\Models\Company::find($companyId);

        $products = Product::where('company_id', $companyId)
            ->where('is_active', true)
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', (int) $request->input('category_id')))
            ->with(['category', 'variants'])
            ->orderBy('name')
            ->get();

        $groupedProducts = $products->groupBy(fn ($p) => $p->category?->name ?? 'General Merchandise');

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('products.catalog_pdf', [
            'company' => $company,
            'groupedProducts' => $groupedProducts,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('Product_Catalog_'.now()->format('Y-m-d').'.pdf');
    }

    public function index(): Response
    {
        $this->ensurePermission('products', 'view');
        $companyId = Auth::user()->company_id;
        $products = Product::where('company_id', $companyId)
            ->with(['category.parent', 'brand', 'variants', 'bulkPricing', 'media', 'fabric'])
            ->orderBy('id', 'desc')
            ->get();

        $categories = ProductCategory::where('company_id', $companyId)
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->orderBy('sort_order')])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return Inertia::render('Products/Index', [
            'products' => $products,
            'categories' => $categories,
        ]);
    }

    public function create(): Response
    {
        $this->ensurePermission('products', 'create');
        return Inertia::render('Products/Create', $this->sharedFormProps(Auth::user()->company_id));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $this->ensurePermission('products', 'create');
        $validated = $request->validated();
        $companyId = Auth::user()->company_id;

        DB::transaction(function () use ($validated, $request, $companyId) {
            $product = Product::create([
                'company_id' => $companyId,
                'category_id' => $validated['category_id'],
                'brand_id' => $validated['brand_id'] ?? null,
                'sku' => $validated['sku'],
                'name' => $validated['name'],
                'slug' => $this->uniqueSlug($companyId, $validated['name']),
                'hsn_code' => $validated['hsn_code'],
                'gst_rate' => $validated['gst_rate'],
                'base_cost' => $validated['base_cost'],
                'selling_price' => $validated['selling_price'],
                'show_price' => array_key_exists('show_price', $validated) ? $validated['show_price'] : null,
                'moq' => $validated['moq'],
                'uom' => $validated['uom'] ?? 'PCS',
                'fabric_id' => $validated['fabric_id'] ?? null,
                'short_description' => $validated['short_description'] ?? null,
                'specs_json' => ! empty($validated['specs_json']) ? $validated['specs_json'] : null,
                'occasions_json' => ! empty($validated['occasions_json']) ? array_values(array_filter($validated['occasions_json'])) : null,
                'meta_title' => $validated['meta_title'] ?? null,
                'meta_description' => $validated['meta_description'] ?? null,
                'meta_keywords' => $validated['meta_keywords'] ?? null,
                'is_active' => true,
            ]);

            if ($request->hasFile('photo')) {
                $path = $request->file('photo')->store("products/{$companyId}", 'public');
                ProductMedia::create([
                    'company_id' => $companyId,
                    'product_id' => $product->id,
                    'file_type' => 'image',
                    'color_name' => $validated['photo_color'] ?? null,
                    'file_path' => $path,
                    'is_primary' => true,
                    'sort_order' => 1,
                ]);
            }

            if (! empty($validated['variants'])) {
                foreach ($validated['variants'] as $v) {
                    if (empty($v['color']) && empty($v['size']) && empty($v['variant_sku'])) {
                        continue;
                    }
                    ProductVariant::create([
                        'company_id' => $companyId,
                        'product_id' => $product->id,
                        'variant_sku' => $v['variant_sku'] ?: ($product->sku . '-' . strtoupper(Str::slug(($v['color'] ?? '') . '-' . ($v['size'] ?? 'VAR')))),
                        'color' => $v['color'] ?? null,
                        'size' => $v['size'] ?? null,
                        'price_modifier' => $v['price_modifier'] ?? 0.00,
                        'stock_quantity' => $v['stock_quantity'] ?? 100,
                    ]);
                }
            }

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
        });

        return redirect()->route('products.index')->with('success', 'Product created successfully!');
    }

    public function edit(Product $product): Response
    {
        $this->ensurePermission('products', 'update');
        if ($product->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized company access.');
        }

        $product->load(['variants', 'bulkPricing', 'media', 'category']);

        return Inertia::render('Products/Edit', array_merge(
            $this->sharedFormProps($product->company_id),
            ['product' => $product]
        ));
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $this->ensurePermission('products', 'update');
        if ($product->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized company access.');
        }

        $validated = $request->validated();
        $companyId = $product->company_id;

        DB::transaction(function () use ($validated, $request, $product, $companyId) {
            $product->update([
                'category_id' => $validated['category_id'],
                'brand_id' => $validated['brand_id'] ?? null,
                'sku' => $validated['sku'],
                'name' => $validated['name'],
                'slug' => $this->uniqueSlug($companyId, $validated['name'], $product->id),
                'hsn_code' => $validated['hsn_code'],
                'gst_rate' => $validated['gst_rate'],
                'base_cost' => $validated['base_cost'],
                'selling_price' => $validated['selling_price'],
                'show_price' => array_key_exists('show_price', $validated) ? $validated['show_price'] : $product->show_price,
                'moq' => $validated['moq'],
                'uom' => $validated['uom'] ?? 'PCS',
                'fabric_id' => $validated['fabric_id'] ?? null,
                'short_description' => $validated['short_description'] ?? null,
                'specs_json' => ! empty($validated['specs_json']) ? $validated['specs_json'] : null,
                'occasions_json' => ! empty($validated['occasions_json']) ? array_values(array_filter($validated['occasions_json'])) : null,
                'meta_title' => $validated['meta_title'] ?? null,
                'meta_description' => $validated['meta_description'] ?? null,
                'meta_keywords' => $validated['meta_keywords'] ?? null,
            ]);

            if (! empty($validated['media_colors']) && is_array($validated['media_colors'])) {
                foreach ($validated['media_colors'] as $mediaId => $colorName) {
                    ProductMedia::where('company_id', $companyId)
                        ->where('product_id', $product->id)
                        ->where('id', (int) $mediaId)
                        ->update(['color_name' => $colorName ?: null]);
                }
            }

            if ($request->hasFile('photo')) {
                $path = $request->file('photo')->store("products/{$companyId}", 'public');
                ProductMedia::where('product_id', $product->id)->update(['is_primary' => false]);
                ProductMedia::create([
                    'company_id' => $companyId,
                    'product_id' => $product->id,
                    'file_type' => 'image',
                    'color_name' => $validated['photo_color'] ?? null,
                    'file_path' => $path,
                    'is_primary' => true,
                    'sort_order' => 1,
                ]);
            }

            // ID-preserving variant sync to keep historical quote/order references intact
            if (array_key_exists('variants', $validated)) {
                $incoming = collect($validated['variants'] ?? [])->filter(
                    fn ($v) => ! empty($v['color']) || ! empty($v['size']) || ! empty($v['variant_sku'])
                );
                $keepIds = $incoming->pluck('id')->filter()->values()->all();

                ProductVariant::where('product_id', $product->id)
                    ->whereNotIn('id', $keepIds)
                    ->delete();

                foreach ($incoming as $v) {
                    $payload = [
                        'company_id' => $companyId,
                        'product_id' => $product->id,
                        'variant_sku' => $v['variant_sku'] ?: ($product->sku . '-' . strtoupper(Str::slug(($v['color'] ?? '') . '-' . ($v['size'] ?? 'VAR')))),
                        'color' => $v['color'] ?? null,
                        'size' => $v['size'] ?? null,
                        'price_modifier' => $v['price_modifier'] ?? 0.00,
                        'stock_quantity' => $v['stock_quantity'] ?? 100,
                    ];

                    if (! empty($v['id'])) {
                        ProductVariant::where('product_id', $product->id)
                            ->where('id', $v['id'])
                            ->update($payload);
                    } else {
                        ProductVariant::create($payload);
                    }
                }
            }

            if (array_key_exists('bulk_pricing', $validated)) {
                ProductBulkPricing::where('product_id', $product->id)->delete();
                foreach ($validated['bulk_pricing'] ?? [] as $bp) {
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
        });

        return redirect()->route('products.index')->with('success', "Product '{$product->name}' updated successfully!");
    }

    public function clone(Product $product): RedirectResponse
    {
        $this->ensurePermission('products', 'create');
        if ($product->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized company access.');
        }

        $companyId = $product->company_id;
        $product->load(['variants', 'bulkPricing']);

        $cloned = DB::transaction(function () use ($product, $companyId) {
            $baseSku = $product->sku . '-COPY';
            $sku = $baseSku;
            $counter = 2;
            while (Product::where('company_id', $companyId)->where('sku', $sku)->exists()) {
                $sku = "{$baseSku}-{$counter}";
                $counter++;
            }

            $copy = Product::create([
                'company_id' => $companyId,
                'category_id' => $product->category_id,
                'sku' => $sku,
                'name' => $product->name . ' (Copy)',
                'slug' => $this->uniqueSlug($companyId, $product->name . ' Copy'),
                'hsn_code' => $product->hsn_code,
                'gst_rate' => $product->gst_rate,
                'base_cost' => $product->base_cost,
                'selling_price' => $product->selling_price,
                'moq' => $product->moq,
                'uom' => $product->uom,
                'fabric_id' => $product->fabric_id,
                'short_description' => $product->short_description,
                'is_active' => true,
            ]);

            foreach ($product->variants as $v) {
                ProductVariant::create([
                    'company_id' => $companyId,
                    'product_id' => $copy->id,
                    'variant_sku' => $copy->sku . '-' . strtoupper(Str::slug(($v->color ?? '') . '-' . ($v->size ?? 'VAR'))),
                    'color' => $v->color,
                    'size' => $v->size,
                    'price_modifier' => $v->price_modifier,
                    'stock_quantity' => $v->stock_quantity,
                ]);
            }

            foreach ($product->bulkPricing as $bp) {
                ProductBulkPricing::create([
                    'company_id' => $companyId,
                    'product_id' => $copy->id,
                    'min_qty' => $bp->min_qty,
                    'max_qty' => $bp->max_qty,
                    'discount_type' => $bp->discount_type,
                    'discount_value' => $bp->discount_value,
                ]);
            }

            return $copy;
        });

        return redirect()->route('products.edit', $cloned->id)->with('success', "Product cloned as '{$cloned->sku}'. Review and save any changes.");
    }

    public function toggleStatus(Product $product): RedirectResponse
    {
        $this->ensurePermission('products', 'update');
        if ($product->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized company access.');
        }

        $product->update(['is_active' => ! $product->is_active]);

        $label = $product->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Product '{$product->name}' {$label}.");
    }

    protected function sharedFormProps(int $companyId): array
    {
        $categories = ProductCategory::where('company_id', $companyId)
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->orderBy('sort_order')])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return [
            'categories' => $categories,
            'brands' => DB::table('masters_brands')->where('company_id', $companyId)->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'customizationOptions' => CustomizationOption::where('company_id', $companyId)->get(),
            'fabrics' => DB::table('masters_fabrics')->where('company_id', $companyId)->where('is_active', true)->get(),
            'sizes' => DB::table('masters_sizes')->where('company_id', $companyId)->where('is_active', true)->orderBy('sort_order')->get(),
            'colors' => DB::table('masters_colors')->where('company_id', $companyId)->where('is_active', true)->get(),
            'uoms' => DB::table('masters_uoms')->where('company_id', $companyId)->where('is_active', true)->get(),
            'taxSlabs' => DB::table('masters_tax_slabs')->where('company_id', $companyId)->where('is_active', true)->get(),
            'printPositions' => DB::table('masters_print_positions')->where('company_id', $companyId)->where('is_active', true)->orderBy('sort_order')->get(),
        ];
    }

    protected function uniqueSlug(int $companyId, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $counter = 2;
        while (
            Product::where('company_id', $companyId)
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
