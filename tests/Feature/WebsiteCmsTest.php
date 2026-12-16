<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\User;
use App\Models\WebBanner;
use App\Models\WebBlog;
use App\Models\WebCityPage;
use App\Models\WebClient;
use App\Models\WebFaq;
use App\Models\WebTestimonial;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebsiteCmsTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $adminUser;
    protected User $telecallerUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $this->company = Company::create([
            'name' => 'Unique World',
            'slug' => 'unique-world',
            'trade_name' => 'Unique World',
            'email' => 'sales@uniqueworldstore.in',
            'phone' => '9876543210',
            'country' => 'India',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'state_code' => '27',
        ]);

        $adminRole = Role::where('name', 'super_admin')->firstOrFail();
        $telecallerRole = Role::where('name', 'telecaller')->firstOrFail();

        $this->adminUser = User::create([
            'company_id' => $this->company->id,
            'role_id' => $adminRole->id,
            'name' => 'Admin User',
            'email' => 'admin@uniqueworldstore.in',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->telecallerUser = User::create([
            'company_id' => $this->company->id,
            'role_id' => $telecallerRole->id,
            'name' => 'Telecaller User',
            'email' => 'telecaller@uniqueworldstore.in',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
    }

    public function test_telecaller_cannot_access_website_cms(): void
    {
        $this->actingAs($this->telecallerUser)
            ->get('/website-cms')
            ->assertStatus(403);

        $this->actingAs($this->telecallerUser)
            ->post('/website-cms/faqs', [
                'category' => 'General',
                'question' => 'Test?',
                'answer' => 'Answer.',
            ])
            ->assertStatus(403);
    }

    public function test_admin_can_crud_banners_and_clients_with_images(): void
    {
        Storage::fake('public');

        $this->actingAs($this->adminUser)
            ->get('/website-cms')
            ->assertStatus(200);

        $this->actingAs($this->adminUser)
            ->post('/website-cms/banners', [
                'title' => 'Festive Corporate Hampers',
                'subtitle' => 'Custom branded Diwali gifts',
                'cta_text' => 'Explore',
                'cta_url' => '/products',
                'sort_order' => 1,
                'is_active' => true,
                'image' => UploadedFile::fake()->image('hero.jpg', 1200, 500),
            ])
            ->assertRedirect();

        $banner = WebBanner::where('company_id', $this->company->id)->firstOrFail();
        Storage::disk('public')->assertExists($banner->image_path);

        $this->actingAs($this->adminUser)
            ->put("/website-cms/banners/{$banner->id}", [
                'title' => 'Festive Hampers Updated',
                'sort_order' => 2,
                'is_active' => false,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('web_banners', [
            'id' => $banner->id,
            'title' => 'Festive Hampers Updated',
            'is_active' => false,
        ]);

        $this->actingAs($this->adminUser)
            ->delete("/website-cms/banners/{$banner->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('web_banners', ['id' => $banner->id]);

        // Client Logo CRUD
        $this->actingAs($this->adminUser)
            ->post('/website-cms/clients', [
                'name' => 'Acme Corp',
                'website_url' => 'https://acme.example.com',
                'logo' => UploadedFile::fake()->image('acme.png', 200, 80),
            ])
            ->assertRedirect();

        $client = WebClient::where('company_id', $this->company->id)->firstOrFail();
        Storage::disk('public')->assertExists($client->logo_path);
    }

    public function test_admin_can_crud_testimonials_faqs_city_pages_and_blogs_with_xss_sanitization(): void
    {
        Storage::fake('public');

        $this->actingAs($this->adminUser)->post('/website-cms/testimonials', [
            'client_name' => 'Priya Sharma',
            'designation' => 'HR Head',
            'company_name' => 'TechNova',
            'quote' => 'Delivered 500 kits on time.',
            'rating' => 5,
        ])->assertRedirect();
        $this->assertDatabaseHas('web_testimonials', ['client_name' => 'Priya Sharma']);

        $this->actingAs($this->adminUser)->post('/website-cms/faqs', [
            'category' => 'MOQ & Pricing',
            'question' => 'What is the minimum order quantity?',
            'answer' => 'MOQ starts at 25 units.',
        ])->assertRedirect();
        $this->assertDatabaseHas('web_faqs', ['category' => 'MOQ & Pricing']);

        $this->actingAs($this->adminUser)->post('/website-cms/city-pages', [
            'city_name' => 'Pune',
            'h1_title' => 'Corporate Gifts in Pune',
            'intro_html' => '<p>Trusted supplier in Pune.</p><script>alert(1)</script>',
        ])->assertRedirect();

        $cityPage = WebCityPage::where('company_id', $this->company->id)->firstOrFail();
        $this->assertSame('pune', $cityPage->slug);
        $this->assertStringNotContainsString('<script>', $cityPage->intro_html);

        $this->actingAs($this->adminUser)->post('/website-cms/blogs', [
            'title' => 'Top Corporate Gifting Trends 2026',
            'excerpt' => 'Sustainable and tech gifts.',
            'body_html' => '<p>Eco-friendly bottles lead the way.</p><script>evil()</script>',
            'featured_image' => UploadedFile::fake()->image('blog.webp', 800, 450),
        ])->assertRedirect();

        $blog = WebBlog::where('company_id', $this->company->id)->firstOrFail();
        $this->assertSame('top-corporate-gifting-trends-2026', $blog->slug);
        $this->assertStringNotContainsString('<script>', $blog->body_html);
        Storage::disk('public')->assertExists($blog->featured_image);
    }

    public function test_category_and_product_forms_persist_website_fields(): void
    {
        Storage::fake('public');

        $this->actingAs($this->adminUser)
            ->post('/products/categories', [
                'name' => 'Drinkware',
                'default_uom' => 'PCS',
                'is_customizable' => true,
                'show_print_position' => true,
                'is_featured' => true,
                'default_spec_labels_json' => ['Capacity', 'Material'],
                'meta_title' => 'Custom Drinkware',
                'banner' => UploadedFile::fake()->image('cat.jpg', 800, 300),
            ])
            ->assertRedirect();

        $category = ProductCategory::where('company_id', $this->company->id)->where('name', 'Drinkware')->firstOrFail();
        $this->assertTrue($category->is_customizable);
        $this->assertTrue($category->show_print_position);
        $this->assertTrue($category->is_featured);
        $this->assertSame(['Capacity', 'Material'], $category->default_spec_labels_json);
        $this->assertSame('Custom Drinkware', $category->meta_title);
        Storage::disk('public')->assertExists($category->banner_path);

        $this->actingAs($this->adminUser)
            ->post('/products', [
                'name' => 'Insulated Steel Flask 500ml',
                'sku' => 'UW-FLASK-500',
                'category_id' => $category->id,
                'hsn_code' => '9617',
                'gst_rate' => 18,
                'base_cost' => 250,
                'selling_price' => 450,
                'moq' => 25,
                'uom' => 'PCS',
                'specs_json' => ['Capacity' => '500 ml', 'Material' => 'SS 304'],
                'occasions_json' => ['Joining Kit', 'Client Appreciation'],
                'meta_title' => 'Insulated Steel Flask | Unique World',
            ])
            ->assertRedirect('/products');

        $product = Product::where('company_id', $this->company->id)->where('sku', 'UW-FLASK-500')->firstOrFail();
        $this->assertSame(['Capacity' => '500 ml', 'Material' => 'SS 304'], $product->specs_json);
        $this->assertSame(['Joining Kit', 'Client Appreciation'], $product->occasions_json);
        $this->assertSame('Insulated Steel Flask | Unique World', $product->meta_title);
    }
}
