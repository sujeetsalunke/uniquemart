<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProductCategoryController extends Controller
{
    public function index(): Response
    {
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
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'parent_id' => 'nullable|exists:product_categories,id',
            'description' => 'nullable|string',
        ]);

        $companyId = Auth::user()->company_id;
        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug;
        $counter = 1;
        while (ProductCategory::where('company_id', $companyId)->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        ProductCategory::create([
            'company_id' => $companyId,
            'parent_id' => $validated['parent_id'] ?? null,
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Product category created successfully!');
    }

    public function update(Request $request, $id)
    {
        $companyId = Auth::user()->company_id;
        $category = ProductCategory::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'parent_id' => 'nullable|exists:product_categories,id',
            'description' => 'nullable|string',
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
        $category->save();

        return back()->with('success', "Category '{$category->name}' updated successfully!");
    }

    public function destroy($id)
    {
        $companyId = Auth::user()->company_id;
        $category = ProductCategory::where('company_id', $companyId)->findOrFail($id);

        // Relational safety guard 1: Sub-categories check
        if ($category->children()->exists()) {
            return back()->withErrors(['error' => "Cannot delete '{$category->name}' because it contains sub-categories. Please delete or re-assign sub-categories first."]);
        }

        // Relational safety guard 2: Linked products check
        $hasProducts = DB::table('products')
            ->where('company_id', $companyId)
            ->where('category_id', $category->id)
            ->whereNull('deleted_at')
            ->exists();

        if ($hasProducts) {
            return back()->withErrors(['error' => "Cannot delete '{$category->name}' because active merchandise catalog products are assigned to it."]);
        }

        $name = $category->name;
        $category->delete();

        return back()->with('success', "Product category '{$name}' deleted successfully.");
    }
}
