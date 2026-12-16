<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductCategoryController extends Controller
{
    public function index(): Response
    {
        $this->ensurePermission('categories', 'view');
        $companyId = Auth::user()->company_id;
        $categories = ProductCategory::where('company_id', $companyId)
            ->whereNull('parent_id')
            ->with(['children' => function ($query) {
                $query->orderBy('sort_order');
            }])
            ->orderBy('sort_order')
            ->get();

        $allCategories = ProductCategory::where('company_id', $companyId)->orderBy('name')->get();

        return Inertia::render('Products/Categories/Index', [
            'categories' => $categories,
            'allCategories' => $allCategories,
        ]);
    }

    public function store(Request $request)
    {
        $this->ensurePermission('categories', 'create');
        $companyId = Auth::user()->company_id;

        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'parent_id' => ['nullable', Rule::exists('product_categories', 'id')->where('company_id', $companyId)],
            'description' => 'nullable|string',
            'default_uom' => 'nullable|string|max:16',
            'show_fabric_spec' => 'nullable|boolean',
            'variant_dimension_label' => 'nullable|string|max:64',
            'default_hsn_code' => 'nullable|string|max:16',
            'default_gst_rate' => 'nullable|numeric|min:0|max:28',
            'is_kit' => 'nullable|boolean',
            'is_customizable' => 'nullable|boolean',
            'show_print_position' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'default_spec_labels_json' => 'nullable|array|max:12',
            'default_spec_labels_json.*' => 'string|max:64',
            'meta_title' => 'nullable|string|max:191',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords' => 'nullable|string|max:255',
            'banner' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug;
        $counter = 1;
        while (ProductCategory::where('company_id', $companyId)->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $bannerPath = null;
        if ($request->hasFile('banner')) {
            $bannerPath = $request->file('banner')->store('categories/banners', 'public');
        }

        ProductCategory::create([
            'company_id' => $companyId,
            'parent_id' => $validated['parent_id'] ?? null,
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'default_uom' => $validated['default_uom'] ?? 'PCS',
            'show_fabric_spec' => (bool) ($validated['show_fabric_spec'] ?? false),
            'variant_dimension_label' => $validated['variant_dimension_label'] ?? null,
            'default_hsn_code' => $validated['default_hsn_code'] ?? null,
            'default_gst_rate' => $validated['default_gst_rate'] ?? null,
            'is_kit' => (bool) ($validated['is_kit'] ?? false),
            'is_customizable' => array_key_exists('is_customizable', $validated) ? (bool) $validated['is_customizable'] : true,
            'show_print_position' => (bool) ($validated['show_print_position'] ?? false),
            'is_featured' => (bool) ($validated['is_featured'] ?? false),
            'default_spec_labels_json' => ! empty($validated['default_spec_labels_json']) ? array_values(array_filter($validated['default_spec_labels_json'])) : null,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'meta_keywords' => $validated['meta_keywords'] ?? null,
            'banner_path' => $bannerPath,
            'is_active' => true,
        ]);

        return back()->with('success', 'Product category created successfully!');
    }

    public function update(Request $request, $id)
    {
        $this->ensurePermission('categories', 'update');
        $companyId = Auth::user()->company_id;
        $category = ProductCategory::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'parent_id' => ['nullable', Rule::exists('product_categories', 'id')->where('company_id', $companyId)],
            'description' => 'nullable|string',
            'default_uom' => 'nullable|string|max:16',
            'show_fabric_spec' => 'nullable|boolean',
            'variant_dimension_label' => 'nullable|string|max:64',
            'default_hsn_code' => 'nullable|string|max:16',
            'default_gst_rate' => 'nullable|numeric|min:0|max:28',
            'is_kit' => 'nullable|boolean',
            'is_customizable' => 'nullable|boolean',
            'show_print_position' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'default_spec_labels_json' => 'nullable|array|max:12',
            'default_spec_labels_json.*' => 'string|max:64',
            'meta_title' => 'nullable|string|max:191',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords' => 'nullable|string|max:255',
            'banner' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $parentId = $validated['parent_id'] ?? null;
        if ($parentId && $parentId == $category->id) {
            return back()->withErrors(['error' => 'A category cannot be its own parent category.']);
        }

        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug;
        $counter = 1;
        while (ProductCategory::where('company_id', $companyId)->where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $category->name = $validated['name'];
        $category->slug = $slug;
        $category->parent_id = $parentId;
        $category->description = $validated['description'] ?? null;
        if (array_key_exists('default_uom', $validated)) {
            $category->default_uom = $validated['default_uom'] ?: 'PCS';
        }
        if (array_key_exists('show_fabric_spec', $validated)) {
            $category->show_fabric_spec = (bool) $validated['show_fabric_spec'];
        }
        if (array_key_exists('variant_dimension_label', $validated)) {
            $category->variant_dimension_label = $validated['variant_dimension_label'];
        }
        if (array_key_exists('default_hsn_code', $validated)) {
            $category->default_hsn_code = $validated['default_hsn_code'];
        }
        if (array_key_exists('default_gst_rate', $validated)) {
            $category->default_gst_rate = $validated['default_gst_rate'];
        }
        if (array_key_exists('is_kit', $validated)) {
            $category->is_kit = (bool) $validated['is_kit'];
        }
        if (array_key_exists('is_customizable', $validated)) {
            $category->is_customizable = (bool) $validated['is_customizable'];
        }
        if (array_key_exists('show_print_position', $validated)) {
            $category->show_print_position = (bool) $validated['show_print_position'];
        }
        if (array_key_exists('is_featured', $validated)) {
            $category->is_featured = (bool) $validated['is_featured'];
        }
        if (array_key_exists('default_spec_labels_json', $validated)) {
            $labels = $validated['default_spec_labels_json'];
            $category->default_spec_labels_json = ! empty($labels) ? array_values(array_filter($labels)) : null;
        }
        if (array_key_exists('meta_title', $validated)) {
            $category->meta_title = $validated['meta_title'];
        }
        if (array_key_exists('meta_description', $validated)) {
            $category->meta_description = $validated['meta_description'];
        }
        if (array_key_exists('meta_keywords', $validated)) {
            $category->meta_keywords = $validated['meta_keywords'];
        }
        if ($request->hasFile('banner')) {
            if ($category->banner_path && Storage::disk('public')->exists($category->banner_path)) {
                Storage::disk('public')->delete($category->banner_path);
            }
            $category->banner_path = $request->file('banner')->store('categories/banners', 'public');
        }
        $category->save();

        return back()->with('success', "Category '{$category->name}' updated successfully!");
    }

    public function destroy($id)
    {
        $this->ensurePermission('categories', 'delete');
        $companyId = Auth::user()->company_id;
        $category = ProductCategory::where('company_id', $companyId)->findOrFail($id);

        // Relational safety guard 1: Sub-categories check
        if ($category->children()->exists()) {
            return back()->withErrors(['error' => "Cannot delete '{$category->name}' because it contains sub-categories. Please delete or re-assign sub-categories first."]);
        }

        // Relational safety guard 2: Linked products check (FK is restrictOnDelete even for soft-deleted rows)
        $hasProducts = DB::table('products')
            ->where('company_id', $companyId)
            ->where('category_id', $category->id)
            ->exists();

        if ($hasProducts) {
            return back()->withErrors(['error' => "Cannot delete '{$category->name}' because active merchandise catalog products are assigned to it."]);
        }

        $name = $category->name;
        $category->delete();

        return back()->with('success', "Product category '{$name}' deleted successfully.");
    }
}
