<?php

namespace App\Http\Controllers;

use App\Models\WebBanner;
use App\Models\WebBlog;
use App\Models\WebCityPage;
use App\Models\WebClient;
use App\Models\WebFaq;
use App\Models\WebTestimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class WebsiteCmsController extends Controller
{
    public function index(): Response
    {
        $this->ensurePermission('marketing', 'view');
        $companyId = Auth::user()->company_id;

        return Inertia::render('WebsiteCms/Index', [
            'banners' => WebBanner::where('company_id', $companyId)->orderBy('sort_order')->orderByDesc('id')->get(),
            'clients' => WebClient::where('company_id', $companyId)->orderBy('sort_order')->orderByDesc('id')->get(),
            'testimonials' => WebTestimonial::where('company_id', $companyId)->orderBy('sort_order')->orderByDesc('id')->get(),
            'faqs' => WebFaq::where('company_id', $companyId)->orderBy('category')->orderBy('sort_order')->get(),
            'cityPages' => WebCityPage::where('company_id', $companyId)->orderBy('city_name')->get(),
            'blogs' => WebBlog::where('company_id', $companyId)->orderByDesc('published_at')->orderByDesc('id')->get(),
        ]);
    }

    // ------------------------------------------------------------------
    // 1. Hero Banners
    // ------------------------------------------------------------------
    public function storeBanner(Request $request): RedirectResponse
    {
        $this->ensurePermission('marketing', 'create');
        $companyId = Auth::user()->company_id;

        $validated = $request->validate([
            'title' => 'required|string|max:191',
            'subtitle' => 'nullable|string|max:500',
            'cta_text' => 'nullable|string|max:64',
            'cta_url' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $imagePath = $request->file('image')->store('website/banners', 'public');

        WebBanner::create([
            'company_id' => $companyId,
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'cta_text' => $validated['cta_text'] ?? null,
            'cta_url' => $validated['cta_url'] ?? null,
            'image_path' => $imagePath,
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ]);

        return back()->with('success', 'Hero banner created successfully!');
    }

    public function updateBanner(Request $request, int $id): RedirectResponse
    {
        $this->ensurePermission('marketing', 'update');
        $companyId = Auth::user()->company_id;
        $banner = WebBanner::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:191',
            'subtitle' => 'nullable|string|max:500',
            'cta_text' => 'nullable|string|max:64',
            'cta_url' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $this->deleteStoredFile($banner->image_path);
            $banner->image_path = $request->file('image')->store('website/banners', 'public');
        }

        $banner->fill([
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'cta_text' => $validated['cta_text'] ?? null,
            'cta_url' => $validated['cta_url'] ?? null,
            'sort_order' => $validated['sort_order'] ?? $banner->sort_order,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $banner->is_active,
        ])->save();

        return back()->with('success', 'Hero banner updated successfully!');
    }

    public function destroyBanner(int $id): RedirectResponse
    {
        $this->ensurePermission('marketing', 'delete');
        $banner = WebBanner::where('company_id', Auth::user()->company_id)->findOrFail($id);
        $this->deleteStoredFile($banner->image_path);
        $banner->delete();

        return back()->with('success', 'Hero banner deleted.');
    }

    // ------------------------------------------------------------------
    // 2. Client Logos
    // ------------------------------------------------------------------
    public function storeClient(Request $request): RedirectResponse
    {
        $this->ensurePermission('marketing', 'create');
        $companyId = Auth::user()->company_id;

        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'website_url' => 'nullable|url|max:255',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
            'logo' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $logoPath = $request->file('logo')->store('website/clients', 'public');

        WebClient::create([
            'company_id' => $companyId,
            'name' => $validated['name'],
            'website_url' => $validated['website_url'] ?? null,
            'logo_path' => $logoPath,
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ]);

        return back()->with('success', 'Client logo added successfully!');
    }

    public function updateClient(Request $request, int $id): RedirectResponse
    {
        $this->ensurePermission('marketing', 'update');
        $client = WebClient::where('company_id', Auth::user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'website_url' => 'nullable|url|max:255',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('logo')) {
            $this->deleteStoredFile($client->logo_path);
            $client->logo_path = $request->file('logo')->store('website/clients', 'public');
        }

        $client->fill([
            'name' => $validated['name'],
            'website_url' => $validated['website_url'] ?? null,
            'sort_order' => $validated['sort_order'] ?? $client->sort_order,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $client->is_active,
        ])->save();

        return back()->with('success', 'Client logo updated successfully!');
    }

    public function destroyClient(int $id): RedirectResponse
    {
        $this->ensurePermission('marketing', 'delete');
        $client = WebClient::where('company_id', Auth::user()->company_id)->findOrFail($id);
        $this->deleteStoredFile($client->logo_path);
        $client->delete();

        return back()->with('success', 'Client logo deleted.');
    }

    // ------------------------------------------------------------------
    // 3. Testimonials
    // ------------------------------------------------------------------
    public function storeTestimonial(Request $request): RedirectResponse
    {
        $this->ensurePermission('marketing', 'create');

        $validated = $request->validate([
            'client_name' => 'required|string|max:191',
            'designation' => 'nullable|string|max:191',
            'company_name' => 'nullable|string|max:191',
            'quote' => 'required|string|max:2000',
            'rating' => 'nullable|integer|min:1|max:5',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
        ]);

        WebTestimonial::create([
            'company_id' => Auth::user()->company_id,
            'client_name' => $validated['client_name'],
            'designation' => $validated['designation'] ?? null,
            'company_name' => $validated['company_name'] ?? null,
            'quote' => $validated['quote'],
            'rating' => $validated['rating'] ?? 5,
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ]);

        return back()->with('success', 'Testimonial added successfully!');
    }

    public function updateTestimonial(Request $request, int $id): RedirectResponse
    {
        $this->ensurePermission('marketing', 'update');
        $testimonial = WebTestimonial::where('company_id', Auth::user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'client_name' => 'required|string|max:191',
            'designation' => 'nullable|string|max:191',
            'company_name' => 'nullable|string|max:191',
            'quote' => 'required|string|max:2000',
            'rating' => 'nullable|integer|min:1|max:5',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
        ]);

        $testimonial->fill([
            'client_name' => $validated['client_name'],
            'designation' => $validated['designation'] ?? null,
            'company_name' => $validated['company_name'] ?? null,
            'quote' => $validated['quote'],
            'rating' => $validated['rating'] ?? $testimonial->rating,
            'sort_order' => $validated['sort_order'] ?? $testimonial->sort_order,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $testimonial->is_active,
        ])->save();

        return back()->with('success', 'Testimonial updated successfully!');
    }

    public function destroyTestimonial(int $id): RedirectResponse
    {
        $this->ensurePermission('marketing', 'delete');
        WebTestimonial::where('company_id', Auth::user()->company_id)->findOrFail($id)->delete();

        return back()->with('success', 'Testimonial deleted.');
    }

    // ------------------------------------------------------------------
    // 4. FAQs
    // ------------------------------------------------------------------
    public function storeFaq(Request $request): RedirectResponse
    {
        $this->ensurePermission('marketing', 'create');

        $validated = $request->validate([
            'category' => 'required|string|max:64',
            'question' => 'required|string|max:500',
            'answer' => 'required|string|max:4000',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
        ]);

        WebFaq::create([
            'company_id' => Auth::user()->company_id,
            'category' => $validated['category'],
            'question' => $validated['question'],
            'answer' => $validated['answer'],
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ]);

        return back()->with('success', 'FAQ added successfully!');
    }

    public function updateFaq(Request $request, int $id): RedirectResponse
    {
        $this->ensurePermission('marketing', 'update');
        $faq = WebFaq::where('company_id', Auth::user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'category' => 'required|string|max:64',
            'question' => 'required|string|max:500',
            'answer' => 'required|string|max:4000',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
        ]);

        $faq->fill([
            'category' => $validated['category'],
            'question' => $validated['question'],
            'answer' => $validated['answer'],
            'sort_order' => $validated['sort_order'] ?? $faq->sort_order,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $faq->is_active,
        ])->save();

        return back()->with('success', 'FAQ updated successfully!');
    }

    public function destroyFaq(int $id): RedirectResponse
    {
        $this->ensurePermission('marketing', 'delete');
        WebFaq::where('company_id', Auth::user()->company_id)->findOrFail($id)->delete();

        return back()->with('success', 'FAQ deleted.');
    }

    // ------------------------------------------------------------------
    // 5. City SEO Landing Pages
    // ------------------------------------------------------------------
    public function storeCityPage(Request $request): RedirectResponse
    {
        $this->ensurePermission('marketing', 'create');
        $companyId = Auth::user()->company_id;

        $validated = $request->validate([
            'city_name' => 'required|string|max:120',
            'slug' => 'nullable|string|max:160',
            'h1_title' => 'required|string|max:255',
            'meta_title' => 'nullable|string|max:191',
            'meta_description' => 'nullable|string|max:500',
            'intro_html' => 'nullable|string|max:20000',
            'is_active' => 'nullable|boolean',
        ]);

        $slug = $this->uniqueModelSlug(WebCityPage::class, $companyId, ! empty($validated['slug']) ? $validated['slug'] : $validated['city_name']);

        WebCityPage::create([
            'company_id' => $companyId,
            'city_name' => $validated['city_name'],
            'slug' => $slug,
            'h1_title' => $validated['h1_title'],
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'intro_html' => $this->sanitizeRichHtml($validated['intro_html'] ?? null),
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ]);

        return back()->with('success', 'City SEO page created successfully!');
    }

    public function updateCityPage(Request $request, int $id): RedirectResponse
    {
        $this->ensurePermission('marketing', 'update');
        $companyId = Auth::user()->company_id;
        $page = WebCityPage::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'city_name' => 'required|string|max:120',
            'slug' => 'nullable|string|max:160',
            'h1_title' => 'required|string|max:255',
            'meta_title' => 'nullable|string|max:191',
            'meta_description' => 'nullable|string|max:500',
            'intro_html' => 'nullable|string|max:20000',
            'is_active' => 'nullable|boolean',
        ]);

        $slug = $this->uniqueModelSlug(WebCityPage::class, $companyId, ! empty($validated['slug']) ? $validated['slug'] : $validated['city_name'], $page->id);

        $page->fill([
            'city_name' => $validated['city_name'],
            'slug' => $slug,
            'h1_title' => $validated['h1_title'],
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'intro_html' => $this->sanitizeRichHtml($validated['intro_html'] ?? null),
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $page->is_active,
        ])->save();

        return back()->with('success', 'City SEO page updated successfully!');
    }

    public function destroyCityPage(int $id): RedirectResponse
    {
        $this->ensurePermission('marketing', 'delete');
        WebCityPage::where('company_id', Auth::user()->company_id)->findOrFail($id)->delete();

        return back()->with('success', 'City SEO page deleted.');
    }

    // ------------------------------------------------------------------
    // 6. Blogs
    // ------------------------------------------------------------------
    public function storeBlog(Request $request): RedirectResponse
    {
        $this->ensurePermission('marketing', 'create');
        $companyId = Auth::user()->company_id;

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'excerpt' => 'nullable|string|max:600',
            'body_html' => 'required|string|max:60000',
            'meta_title' => 'nullable|string|max:191',
            'meta_description' => 'nullable|string|max:500',
            'published_at' => 'nullable|date',
            'is_active' => 'nullable|boolean',
            'featured_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $slug = $this->uniqueModelSlug(WebBlog::class, $companyId, ! empty($validated['slug']) ? $validated['slug'] : $validated['title']);
        $featuredImage = $request->hasFile('featured_image')
            ? $request->file('featured_image')->store('website/blogs', 'public')
            : null;

        WebBlog::create([
            'company_id' => $companyId,
            'title' => $validated['title'],
            'slug' => $slug,
            'excerpt' => $validated['excerpt'] ?? null,
            'body_html' => $this->sanitizeRichHtml($validated['body_html']),
            'featured_image' => $featuredImage,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'published_at' => $validated['published_at'] ?? now(),
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ]);

        return back()->with('success', 'Blog article published successfully!');
    }

    public function updateBlog(Request $request, int $id): RedirectResponse
    {
        $this->ensurePermission('marketing', 'update');
        $companyId = Auth::user()->company_id;
        $blog = WebBlog::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'excerpt' => 'nullable|string|max:600',
            'body_html' => 'required|string|max:60000',
            'meta_title' => 'nullable|string|max:191',
            'meta_description' => 'nullable|string|max:500',
            'published_at' => 'nullable|date',
            'is_active' => 'nullable|boolean',
            'featured_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('featured_image')) {
            $this->deleteStoredFile($blog->featured_image);
            $blog->featured_image = $request->file('featured_image')->store('website/blogs', 'public');
        }

        $slug = $this->uniqueModelSlug(WebBlog::class, $companyId, ! empty($validated['slug']) ? $validated['slug'] : $validated['title'], $blog->id);

        $blog->fill([
            'title' => $validated['title'],
            'slug' => $slug,
            'excerpt' => $validated['excerpt'] ?? null,
            'body_html' => $this->sanitizeRichHtml($validated['body_html']),
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'published_at' => $validated['published_at'] ?? $blog->published_at,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $blog->is_active,
        ])->save();

        return back()->with('success', 'Blog article updated successfully!');
    }

    public function destroyBlog(int $id): RedirectResponse
    {
        $this->ensurePermission('marketing', 'delete');
        $blog = WebBlog::where('company_id', Auth::user()->company_id)->findOrFail($id);
        $this->deleteStoredFile($blog->featured_image);
        $blog->delete();

        return back()->with('success', 'Blog article deleted.');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------
    private function uniqueModelSlug(string $modelClass, int $companyId, string $source, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($source) ?: 'item';
        $slug = $baseSlug;
        $counter = 1;

        while ($modelClass::where('company_id', $companyId)
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function sanitizeRichHtml(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $clean = strip_tags($html, '<p><br><strong><b><em><i><u><ul><ol><li><h2><h3><h4><a><blockquote>');
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = preg_replace('/javascript\s*:/i', '', $clean);

        return $clean;
    }

    private function deleteStoredFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
