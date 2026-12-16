<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CustomizationOption;
use App\Models\Product;
use App\Models\ProductBulkPricing;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use Database\Seeders\WebsiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteCatalogApiTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected ProductCategory $apparelCategory;
    protected Product $polo;

    protected function setUp(): void
    {
        parent::setUp();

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

        config([
            'services.website.api_token' => 'secret-website-token-123',
            'services.website.default_company_id' => $this->company->id,
        ]);

        $this->apparelCategory = ProductCategory::create([
            'company_id' => $this->company->id,
            'name' => 'Polo T-Shirts',
            'slug' => 'polo-t-shirts',
            'is_featured' => true,
            'is_active' => true,
            'show_fabric_spec' => true,
            'is_customizable' => true,
            'show_print_position' => true,
            'variant_dimension_label' => 'Size',
        ]);

        $this->polo = Product::create([
            'company_id' => $this->company->id,
            'category_id' => $this->apparelCategory->id,
            'sku' => 'TSH-POLO-01',
            'name' => 'Bio-Washed Polo T-Shirt',
            'slug' => 'bio-washed-polo-t-shirt',
            'hsn_code' => '6105',
            'gst_rate' => 18,
            'base_cost' => 180,
            'selling_price' => 350,
            'moq' => 50,
            'is_featured' => true,
            'is_bestseller' => true,
            'is_active' => true,
            'occasions_json' => ['welcome-kits', 'events'],
            'specs_json' => [['label' => 'GSM', 'value' => '240 GSM']],
        ]);

        ProductVariant::create([
            'company_id' => $this->company->id,
            'product_id' => $this->polo->id,
            'variant_sku' => 'TSH-POLO-01-L',
            'color' => 'Navy',
            'size' => 'L',
            'price_modifier' => 0,
            'stock_quantity' => 200,
            'is_active' => true,
        ]);

        ProductBulkPricing::create([
            'company_id' => $this->company->id,
            'product_id' => $this->polo->id,
            'min_qty' => 100,
            'max_qty' => 249,
            'discount_type' => 'percentage',
            'discount_value' => 10,
        ]);

        CustomizationOption::create([
            'company_id' => $this->company->id,
            'name' => 'Chest Embroidery',
            'type' => 'embroidery',
            'setup_cost' => 500,
            'unit_cost' => 40,
            'is_active' => true,
        ]);

        $this->seed(WebsiteContentSeeder::class);
    }

    public function test_public_api_enforces_token_authentication(): void
    {
        $this->getJson('/api/public/health')->assertStatus(401);

        $this->withHeader('X-Website-Token', 'wrong-token')
            ->getJson('/api/public/health')
            ->assertStatus(401);

        $this->withHeader('X-Website-Token', 'secret-website-token-123')
            ->getJson('/api/public/health')
            ->assertStatus(200)
            ->assertJsonPath('status', 'ok');
    }

    public function test_bootstrap_and_home_return_brand_assets_and_cms_content(): void
    {
        $headers = ['X-Website-Token' => 'secret-website-token-123'];

        $this->withHeaders($headers)
            ->getJson('/api/public/bootstrap')
            ->assertStatus(200)
            ->assertJsonPath('brand.theme.primary', '#0284C7')
            ->assertJsonPath('stats.products_count', 1)
            ->assertJsonPath('categories.0.slug', 'polo-t-shirts');

        $this->withHeaders($headers)
            ->getJson('/api/public/home')
            ->assertStatus(200)
            ->assertJsonCount(2, 'banners')
            ->assertJsonCount(1, 'trending_products');
    }

    public function test_products_filtering_search_suggest_and_product_detail(): void
    {
        $headers = ['X-Website-Token' => 'secret-website-token-123'];

        $this->withHeaders($headers)
            ->getJson('/api/public/products?category=polo-t-shirts&occasion=welcome-kits')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->withHeaders($headers)
            ->getJson('/api/public/products/search-suggest?q=Polo')
            ->assertStatus(200)
            ->assertJsonCount(1, 'suggestions');

        $this->withHeaders($headers)
            ->getJson('/api/public/products/bio-washed-polo-t-shirt')
            ->assertStatus(200)
            ->assertJsonPath('product.sku', 'TSH-POLO-01')
            ->assertJsonPath('product.category.show_print_position', true)
            ->assertJsonMissingPath('product.base_cost');

        $this->withHeaders($headers)
            ->getJson('/api/public/products/does-not-exist')
            ->assertStatus(404);
    }

    public function test_cms_endpoints_and_sitemap_data(): void
    {
        $headers = ['X-Website-Token' => 'secret-website-token-123'];

        $this->withHeaders($headers)->getJson('/api/public/cms/faqs')->assertStatus(200)->assertJsonCount(4, 'faqs');
        $this->withHeaders($headers)->getJson('/api/public/cms/city/pune')->assertStatus(200)->assertJsonPath('city_page.city_name', 'Pune');
        $this->withHeaders($headers)->getJson('/api/public/cms/city/unknown-city')->assertStatus(404);
        $this->withHeaders($headers)->getJson('/api/public/cms/sitemap-data')->assertStatus(200)->assertJsonCount(3, 'cities');
    }

    public function test_price_visibility_can_be_hidden_globally_or_per_product(): void
    {
        $headers = ['X-Website-Token' => 'secret-website-token-123'];

        \App\Models\Setting::create([
            'company_id' => $this->company->id,
            'group' => 'general',
            'key' => 'show_website_prices',
            'value' => '0',
        ]);

        $this->withHeaders($headers)
            ->getJson('/api/public/products/bio-washed-polo-t-shirt')
            ->assertStatus(200)
            ->assertJsonPath('product.show_price', false)
            ->assertJsonPath('product.selling_price', null)
            ->assertJsonCount(0, 'product.bulk_pricing');

        $this->polo->update(['show_price' => true]);

        $this->withHeaders($headers)
            ->getJson('/api/public/products/bio-washed-polo-t-shirt')
            ->assertStatus(200)
            ->assertJsonPath('product.show_price', true);
    }
}
