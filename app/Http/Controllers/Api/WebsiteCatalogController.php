<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Company;
use App\Models\CustomizationOption;
use App\Models\Fabric;
use App\Models\Industry;
use App\Models\PrintPosition;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Setting;
use App\Models\WebBanner;
use App\Models\WebBlog;
use App\Models\WebCityPage;
use App\Models\WebClient;
use App\Models\WebFaq;
use App\Models\WebTestimonial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WebsiteCatalogController extends Controller
{
    private function companyId(): int
    {
        return (int) config('services.website.default_company_id', 1);
    }

    private function mediaUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (Str::startsWith($path, ['http://', 'https://', '/images/'])) {
            return Str::startsWith($path, ['http://', 'https://']) ? $path : url($path);
        }

        return url(Storage::url(ltrim($path, '/')));
    }

    private function globalShowWebsitePrices(int $companyId): bool
    {
        $val = Setting::where('company_id', $companyId)
            ->where('key', 'show_website_prices')
            ->value('value');

        return $val !== '0';
    }

    private function resolveProductShowPrice(Product $p, ?bool $globalShow = null): bool
    {
        if ($p->show_price !== null) {
            return (bool) $p->show_price;
        }

        return $globalShow ?? $this->globalShowWebsitePrices((int) $p->company_id);
    }

    private function serializeProductSummary(Product $p, ?bool $globalShow = null, ?string $preferredColor = null): array
    {
        $colorMedia = $preferredColor
            ? $p->media->first(fn ($m) => strcasecmp((string) $m->color_name, $preferredColor) === 0)
            : null;
        $primary = $colorMedia
            ?? $p->media->firstWhere('is_primary', true)
            ?? $p->media->firstWhere('file_type', 'image');
        $showPrice = $this->resolveProductShowPrice($p, $globalShow);

        $colors = collect()
            ->merge($p->relationLoaded('variants') ? $p->variants->pluck('color') : [])
            ->merge($p->relationLoaded('media') ? $p->media->pluck('color_name') : [])
            ->filter(fn ($c) => is_string($c) && trim($c) !== '')
            ->map(fn ($c) => trim($c))
            ->unique(fn ($c) => strtolower($c))
            ->values()
            ->all();

        return [
            'id' => $p->id,
            'sku' => $p->sku,
            'name' => $p->name,
            'slug' => $p->slug,
            'show_price' => $showPrice,
            'selling_price' => $showPrice ? (float) $p->selling_price : null,
            'moq' => (int) $p->moq,
            'uom' => $p->uom ?? 'PCS',
            'short_description' => $p->short_description,
            'is_featured' => (bool) $p->is_featured,
            'is_bestseller' => (bool) $p->is_bestseller,
            'occasions_json' => $p->occasions_json ?? [],
            'colors' => $colors,
            'image_url' => $this->mediaUrl($primary?->file_path),
            'brand' => ($p->relationLoaded('brand') && $p->brand) ? [
                'id' => $p->brand->id,
                'name' => $p->brand->name,
                'slug' => $p->brand->slug,
            ] : null,
            'category' => $p->category ? [
                'id' => $p->category->id,
                'name' => $p->category->name,
                'slug' => $p->category->slug,
                'is_kit' => (bool) $p->category->is_kit,
                'is_customizable' => (bool) $p->category->is_customizable,
            ] : null,
        ];
    }

    private function serializeCategory(ProductCategory $c): array
    {
        return [
            'id' => $c->id,
            'name' => $c->name,
            'slug' => $c->slug,
            'description' => $c->description,
            'parent_id' => $c->parent_id,
            'is_featured' => (bool) $c->is_featured,
            'is_kit' => (bool) $c->is_kit,
            'show_fabric_spec' => (bool) $c->show_fabric_spec,
            'is_customizable' => (bool) ($c->is_customizable ?? true),
            'show_print_position' => (bool) ($c->show_print_position ?? false),
            'variant_dimension_label' => $c->variant_dimension_label,
            'icon_url' => $this->mediaUrl($c->icon_path),
            'banner_url' => $this->mediaUrl($c->banner_path),
            'meta_title' => $c->meta_title,
            'meta_description' => $c->meta_description,
            'meta_keywords' => $c->meta_keywords,
            'products_count' => (int) ($c->products_count ?? 0),
            'children' => $c->relationLoaded('children')
                ? $c->children->where('is_active', true)->values()->map(fn (ProductCategory $ch) => $this->serializeCategory($ch))->all()
                : [],
        ];
    }

    /**
     * WEB-012: GET /api/public/health
     */
    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * WEB-012: GET /api/public/bootstrap
     */
    public function bootstrap(): JsonResponse
    {
        $companyId = $this->companyId();
        $company = Company::find($companyId);

        $themeSettings = Setting::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('key', [
                'theme_primary_color',
                'theme_accent_color',
                'theme_success_color',
                'theme_warning_color',
                'wa_business_number',
                'web_gtm_id',
            ])
            ->pluck('value', 'key');

        $categories = ProductCategory::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->withoutGlobalScopes()->where('is_active', true)->withCount(['products' => fn ($pq) => $pq->withoutGlobalScopes()->where('is_active', true)])->orderBy('sort_order')])
            ->withCount(['products' => fn ($pq) => $pq->withoutGlobalScopes()->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        $industries = Industry::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name'])
            ->map(fn ($i) => [
                'id' => $i->id,
                'name' => $i->name,
                'slug' => Str::slug($i->name),
            ]);

        return response()->json([
            'company' => $company ? [
                'id' => $company->id,
                'name' => $company->name,
                'trade_name' => $company->trade_name,
                'email' => $company->email,
                'phone' => $company->phone,
                'whatsapp_number' => $themeSettings['wa_business_number'] ?? $company->phone,
                'address' => $company->address,
                'city' => $company->city,
                'gstin' => $company->gstin,
            ] : null,
            'brand' => [
                'logo_url' => url('/images/unique-world-logo.jpg'),
                'icon_url' => url('/images/unique-world-icon.png'),
                'theme' => [
                    'primary' => $themeSettings['theme_primary_color'] ?? '#0284C7',
                    'accent' => $themeSettings['theme_accent_color'] ?? '#DC2626',
                    'success' => $themeSettings['theme_success_color'] ?? '#16A34A',
                    'warning' => $themeSettings['theme_warning_color'] ?? '#F59E0B',
                ],
                'gtm_id' => $themeSettings['web_gtm_id'] ?? null,
            ],
            'stats' => [
                'products_count' => Product::withoutGlobalScopes()->where('company_id', $companyId)->where('is_active', true)->count(),
                'categories_count' => ProductCategory::withoutGlobalScopes()->where('company_id', $companyId)->where('is_active', true)->count(),
                'clients_count' => WebClient::withoutGlobalScopes()->where('company_id', $companyId)->where('is_active', true)->count(),
            ],
            'categories' => $categories->map(fn (ProductCategory $c) => $this->serializeCategory($c))->values(),
            'brands' => Brand::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->withCount(['products' => fn ($pq) => $pq->withoutGlobalScopes()->where('is_active', true)])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'slug', 'logo_path'])
                ->map(fn (Brand $b) => [
                    'id' => $b->id,
                    'name' => $b->name,
                    'slug' => $b->slug,
                    'logo_url' => $this->mediaUrl($b->logo_path),
                    'products_count' => (int) ($b->products_count ?? 0),
                ])->values(),
            'colors' => DB::table('masters_colors')
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->orderBy('id')
                ->get(['id', 'name', 'hex_code'])
                ->values(),
            'fabrics' => Fabric::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'gsm'])
                ->values(),
            'industries' => $industries->values(),
            'occasions' => [
                ['slug' => 'diwali-gifts', 'label' => 'Diwali Gifts'],
                ['slug' => 'welcome-kits', 'label' => 'Welcome Kits'],
                ['slug' => 'events', 'label' => 'Events & Exhibitions'],
                ['slug' => 'eco-friendly', 'label' => 'Eco-Friendly'],
            ],
            'budget_bands' => [
                ['slug' => 'under-50', 'label' => 'Under ₹50', 'min' => 0, 'max' => 50],
                ['slug' => '51-100', 'label' => '₹51 – ₹100', 'min' => 51, 'max' => 100],
                ['slug' => '101-200', 'label' => '₹101 – ₹200', 'min' => 101, 'max' => 200],
                ['slug' => '201-300', 'label' => '₹201 – ₹300', 'min' => 201, 'max' => 300],
                ['slug' => '301-400', 'label' => '₹301 – ₹400', 'min' => 301, 'max' => 400],
                ['slug' => '401-500', 'label' => '₹401 – ₹500', 'min' => 401, 'max' => 500],
                ['slug' => '501-1000', 'label' => '₹501 – ₹1,000', 'min' => 501, 'max' => 1000],
                ['slug' => 'above-1000', 'label' => 'Above ₹1,000', 'min' => 1001, 'max' => null],
            ],
        ]);
    }

    /**
     * WEB-012: GET /api/public/categories
     */
    public function categories(): JsonResponse
    {
        $companyId = $this->companyId();
        $categories = ProductCategory::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->withoutGlobalScopes()->where('is_active', true)->withCount(['products' => fn ($pq) => $pq->withoutGlobalScopes()->where('is_active', true)])->orderBy('sort_order')])
            ->withCount(['products' => fn ($pq) => $pq->withoutGlobalScopes()->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'categories' => $categories->map(fn (ProductCategory $c) => $this->serializeCategory($c))->values(),
        ]);
    }

    /**
     * WEB-013: GET /api/public/home
     */
    public function home(): JsonResponse
    {
        $companyId = $this->companyId();

        $banners = WebBanner::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (WebBanner $b) => [
                'id' => $b->id,
                'title' => $b->title,
                'subtitle' => $b->subtitle,
                'cta_text' => $b->cta_text,
                'cta_url' => $b->cta_url,
                'image_url' => $this->mediaUrl($b->image_path),
            ]);

        $featuredCategories = ProductCategory::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->where('is_featured', true)
            ->withCount(['products' => fn ($pq) => $pq->withoutGlobalScopes()->where('is_active', true)])
            ->orderBy('sort_order')
            ->limit(8)
            ->get()
            ->map(fn (ProductCategory $c) => $this->serializeCategory($c));

        $trendingProducts = Product::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->where('is_featured', true)
            ->with(['media', 'category'])
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (Product $p) => $this->serializeProductSummary($p));

        $bestsellerProducts = Product::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->where('is_bestseller', true)
            ->with(['media', 'category'])
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (Product $p) => $this->serializeProductSummary($p));

        $clients = WebClient::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (WebClient $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'logo_url' => $this->mediaUrl($c->logo_path),
                'website_url' => $c->website_url,
            ]);

        $testimonials = WebTestimonial::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->limit(6)
            ->get(['id', 'client_name', 'designation', 'company_name', 'quote', 'rating']);

        $latestBlogs = WebBlog::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderByDesc('published_at')
            ->limit(3)
            ->get()
            ->map(fn (WebBlog $b) => [
                'id' => $b->id,
                'title' => $b->title,
                'slug' => $b->slug,
                'excerpt' => $b->excerpt,
                'featured_image_url' => $this->mediaUrl($b->featured_image),
                'published_at' => $b->published_at?->toDateString(),
            ]);

        return response()->json([
            'banners' => $banners,
            'featured_categories' => $featuredCategories,
            'trending_products' => $trendingProducts,
            'bestseller_products' => $bestsellerProducts,
            'clients' => $clients,
            'testimonials' => $testimonials,
            'latest_blogs' => $latestBlogs,
        ]);
    }

    /**
     * WEB-014: GET /api/public/products
     */
    public function products(Request $request): JsonResponse
    {
        $companyId = $this->companyId();
        $perPage = min(max((int) $request->input('per_page', 24), 1), 48);

        $activeCategory = null;
        $categoryIds = null;
        if ($request->filled('category')) {
            $activeCategory = ProductCategory::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->where('slug', (string) $request->input('category'))
                ->with(['children' => fn ($q) => $q->withoutGlobalScopes()->where('is_active', true)])
                ->first();

            if (! $activeCategory) {
                return response()->json(['message' => 'Category not found.'], 404);
            }

            $categoryIds = collect([$activeCategory->id])
                ->merge($activeCategory->children->pluck('id'))
                ->all();
        }

        $query = Product::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->with(['media', 'category', 'brand', 'variants']);

        if ($categoryIds !== null) {
            $query->whereIn('category_id', $categoryIds);
        }

        if ($request->filled('brand')) {
            $brandSlug = (string) $request->input('brand');
            $brandId = Brand::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->where('slug', $brandSlug)
                ->value('id');
            $query->where('brand_id', $brandId ?: -1);
        }

        $preferredColor = $request->filled('color') ? trim((string) $request->input('color')) : null;
        if ($preferredColor !== null && $preferredColor !== '') {
            $query->where(function ($sub) use ($preferredColor) {
                $sub->whereHas('variants', fn ($vq) => $vq->withoutGlobalScopes()->whereRaw('LOWER(color) = ?', [strtolower($preferredColor)]))
                    ->orWhereHas('media', fn ($mq) => $mq->withoutGlobalScopes()->whereRaw('LOWER(color_name) = ?', [strtolower($preferredColor)]));
            });
        }

        if ($request->filled('occasion')) {
            $query->whereJsonContains('occasions_json', (string) $request->input('occasion'));
        }

        if ($request->filled('min_price')) {
            $query->where('selling_price', '>=', (float) $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('selling_price', '<=', (float) $request->input('max_price'));
        }

        if ($request->filled('max_moq')) {
            $query->where('moq', '<=', (int) $request->input('max_moq'));
        }

        if ($request->filled('fabric_id')) {
            $query->where('fabric_id', (int) $request->input('fabric_id'));
        }

        if ($request->filled('fabric')) {
            $fabricParam = (string) $request->input('fabric');
            if (is_numeric($fabricParam)) {
                $query->where('fabric_id', (int) $fabricParam);
            } else {
                $fabricIds = Fabric::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->where('name', 'like', '%'.trim($fabricParam).'%')
                    ->pluck('id');
                $query->whereIn('fabric_id', $fabricIds->isNotEmpty() ? $fabricIds->all() : [-1]);
            }
        }

        if ($request->filled('q')) {
            $like = '%'.trim((string) $request->input('q')).'%';
            $query->where(function ($sub) use ($like) {
                $sub->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('short_description', 'like', $like);
            });
        }

        match ($request->input('sort', 'featured')) {
            'price_asc' => $query->orderBy('selling_price', 'asc'),
            'price_desc' => $query->orderBy('selling_price', 'desc'),
            'newest' => $query->orderByDesc('id'),
            default => $query->orderByDesc('is_featured')->orderByDesc('is_bestseller')->orderByDesc('id'),
        };

        $paginated = $query->paginate($perPage);

        $fabrics = Fabric::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'data' => $paginated->getCollection()->map(fn (Product $p) => $this->serializeProductSummary($p, null, $preferredColor))->values(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
            'active_category' => $activeCategory ? $this->serializeCategory($activeCategory) : null,
            'filters' => [
                'fabrics' => $fabrics,
            ],
        ]);
    }

    /**
     * WEB-014: GET /api/public/products/search-suggest
     */
    public function searchSuggest(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['suggestions' => []]);
        }

        $companyId = $this->companyId();
        $like = "%{$q}%";

        $products = Product::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->where(function ($sub) use ($like) {
                $sub->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like);
            })
            ->with(['media', 'category'])
            ->limit(6)
            ->get();

        return response()->json([
            'suggestions' => $products->map(fn (Product $p) => $this->serializeProductSummary($p))->values(),
        ]);
    }

    /**
     * WEB-015: GET /api/public/products/{slug}
     */
    public function productShow(string $slug): JsonResponse
    {
        $companyId = $this->companyId();
        $product = Product::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->where('slug', $slug)
            ->with([
                'category',
                'brand',
                'fabric',
                'media' => fn ($q) => $q->withoutGlobalScopes()->orderBy('sort_order'),
                'variants' => fn ($q) => $q->withoutGlobalScopes()->where('is_active', true),
                'bulkPricing' => fn ($q) => $q->withoutGlobalScopes()->orderBy('min_qty'),
            ])
            ->first();

        if (! $product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $customizationOptions = CustomizationOption::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->get(['id', 'name', 'type', 'setup_cost', 'unit_cost']);

        $printPositions = PrintPosition::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name']);

        $related = Product::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->with(['media', 'category'])
            ->limit(4)
            ->get()
            ->map(fn (Product $p) => $this->serializeProductSummary($p));

        $showPrice = $this->resolveProductShowPrice($product);

        return response()->json([
            'product' => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'slug' => $product->slug,
                'show_price' => $showPrice,
                'selling_price' => $showPrice ? (float) $product->selling_price : null,
                'moq' => (int) $product->moq,
                'uom' => $product->uom ?? 'PCS',
                'hsn_code' => $product->hsn_code,
                'gst_rate' => (float) $product->gst_rate,
                'short_description' => $product->short_description,
                'long_description' => $product->long_description,
                'specs_json' => $product->specs_json ?? [],
                'occasions_json' => $product->occasions_json ?? [],
                'meta_title' => $product->meta_title,
                'meta_description' => $product->meta_description,
                'meta_keywords' => $product->meta_keywords,
                'fabric' => $product->fabric ? ['id' => $product->fabric->id, 'name' => $product->fabric->name] : null,
                'brand' => $product->brand ? ['id' => $product->brand->id, 'name' => $product->brand->name, 'slug' => $product->brand->slug] : null,
                'category' => $product->category ? $this->serializeCategory($product->category) : null,
                'media' => $product->media->map(fn ($m) => [
                    'id' => $m->id,
                    'file_type' => $m->file_type,
                    'color_name' => $m->color_name,
                    'url' => $this->mediaUrl($m->file_path),
                    'is_primary' => (bool) $m->is_primary,
                ])->values(),
                'variants' => $product->variants->map(fn ($v) => [
                    'id' => $v->id,
                    'variant_sku' => $v->variant_sku,
                    'color' => $v->color,
                    'size' => $v->size,
                    'material' => $v->material,
                    'price_modifier' => (float) $v->price_modifier,
                ])->values(),
                'bulk_pricing' => $showPrice ? $product->bulkPricing->map(fn ($bp) => [
                    'min_qty' => (int) $bp->min_qty,
                    'max_qty' => $bp->max_qty ? (int) $bp->max_qty : null,
                    'discount_type' => $bp->discount_type,
                    'discount_value' => (float) $bp->discount_value,
                ])->values() : [],
            ],
            'customization_options' => $customizationOptions,
            'print_positions' => $printPositions,
            'related_products' => $related,
        ]);
    }

    /**
     * WEB-016: GET /api/public/cms/faqs
     */
    public function faqs(): JsonResponse
    {
        $companyId = $this->companyId();
        $faqs = WebFaq::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'category', 'question', 'answer']);

        return response()->json(['faqs' => $faqs]);
    }

    /**
     * WEB-016: GET /api/public/cms/clients
     */
    public function clients(): JsonResponse
    {
        $companyId = $this->companyId();
        $clients = WebClient::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (WebClient $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'logo_url' => $this->mediaUrl($c->logo_path),
                'website_url' => $c->website_url,
            ]);

        $testimonials = WebTestimonial::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'client_name', 'designation', 'company_name', 'quote', 'rating']);

        return response()->json([
            'clients' => $clients,
            'testimonials' => $testimonials,
        ]);
    }

    /**
     * WEB-016: GET /api/public/cms/catalogs
     */
    public function catalogs(): JsonResponse
    {
        $companyId = $this->companyId();
        $productsWithPdfs = Product::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->whereHas('media', fn ($q) => $q->withoutGlobalScopes()->where('file_type', 'pdf'))
            ->with(['category', 'media' => fn ($q) => $q->withoutGlobalScopes()->where('file_type', 'pdf')])
            ->get()
            ->map(fn (Product $p) => [
                'product_id' => $p->id,
                'product_name' => $p->name,
                'product_slug' => $p->slug,
                'category_name' => $p->category?->name,
                'pdf_url' => $this->mediaUrl($p->media->first()?->file_path),
            ]);

        return response()->json(['catalogs' => $productsWithPdfs]);
    }

    /**
     * WEB-016: GET /api/public/cms/blogs
     */
    public function blogs(Request $request): JsonResponse
    {
        $companyId = $this->companyId();
        $paginated = WebBlog::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderByDesc('published_at')
            ->paginate(12);

        return response()->json([
            'data' => $paginated->getCollection()->map(fn (WebBlog $b) => [
                'id' => $b->id,
                'title' => $b->title,
                'slug' => $b->slug,
                'excerpt' => $b->excerpt,
                'featured_image_url' => $this->mediaUrl($b->featured_image),
                'published_at' => $b->published_at?->toDateString(),
            ])->values(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    /**
     * WEB-016: GET /api/public/cms/blogs/{slug}
     */
    public function blogShow(string $slug): JsonResponse
    {
        $companyId = $this->companyId();
        $blog = WebBlog::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->where('slug', $slug)
            ->first();

        if (! $blog) {
            return response()->json(['message' => 'Blog post not found.'], 404);
        }

        $related = WebBlog::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->where('id', '!=', $blog->id)
            ->orderByDesc('published_at')
            ->limit(3)
            ->get()
            ->map(fn (WebBlog $b) => [
                'id' => $b->id,
                'title' => $b->title,
                'slug' => $b->slug,
                'excerpt' => $b->excerpt,
                'featured_image_url' => $this->mediaUrl($b->featured_image),
                'published_at' => $b->published_at?->toDateString(),
            ]);

        return response()->json([
            'blog' => [
                'id' => $blog->id,
                'title' => $blog->title,
                'slug' => $blog->slug,
                'excerpt' => $blog->excerpt,
                'body_html' => $blog->body_html,
                'featured_image_url' => $this->mediaUrl($blog->featured_image),
                'meta_title' => $blog->meta_title,
                'meta_description' => $blog->meta_description,
                'published_at' => $blog->published_at?->toDateString(),
            ],
            'related_blogs' => $related,
        ]);
    }

    /**
     * WEB-016: GET /api/public/cms/city/{slug}
     */
    public function cityShow(string $slug): JsonResponse
    {
        $companyId = $this->companyId();
        $city = WebCityPage::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->where('slug', $slug)
            ->first();

        if (! $city) {
            return response()->json(['message' => 'City page not found.'], 404);
        }

        $featured = Product::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->with(['media', 'category'])
            ->orderByDesc('is_featured')
            ->limit(8)
            ->get()
            ->map(fn (Product $p) => $this->serializeProductSummary($p));

        return response()->json([
            'city_page' => [
                'id' => $city->id,
                'city_name' => $city->city_name,
                'slug' => $city->slug,
                'h1_title' => $city->h1_title,
                'meta_title' => $city->meta_title,
                'meta_description' => $city->meta_description,
                'intro_html' => $city->intro_html,
            ],
            'featured_products' => $featured,
        ]);
    }

    /**
     * WEB-016: GET /api/public/cms/sitemap-data
     */
    public function sitemapData(): JsonResponse
    {
        $companyId = $this->companyId();

        return response()->json([
            'categories' => ProductCategory::withoutGlobalScopes()
                ->where('company_id', $companyId)->where('is_active', true)
                ->get(['slug', 'updated_at']),
            'products' => Product::withoutGlobalScopes()
                ->where('company_id', $companyId)->where('is_active', true)
                ->get(['slug', 'updated_at']),
            'cities' => WebCityPage::withoutGlobalScopes()
                ->where('company_id', $companyId)->where('is_active', true)
                ->get(['slug', 'updated_at']),
            'blogs' => WebBlog::withoutGlobalScopes()
                ->where('company_id', $companyId)->where('is_active', true)
                ->get(['slug', 'updated_at']),
        ]);
    }
}
