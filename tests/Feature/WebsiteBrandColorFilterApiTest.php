<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductMedia;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WebsiteBrandColorFilterApiTest extends TestCase
{
    use RefreshDatabase;

    private function seedCatalogFixture(): array
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyWebsiteToken::class);

        $company = Company::create([
            'name' => 'Unique World Test',
            'slug' => 'unique-world-test',
            'trade_name' => 'Unique World',
            'email' => 'test@uniqueworld.in',
            'phone' => '9876543210',
        ]);

        config(['services.website.default_company_id' => $company->id]);

        DB::table('masters_colors')->insert([
            'company_id' => $company->id,
            'name' => 'Navy Blue',
            'hex_code' => '#001F3F',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $brand = Brand::create([
            'company_id' => $company->id,
            'name' => 'Milton',
            'slug' => 'milton',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $category = ProductCategory::create([
            'company_id' => $company->id,
            'name' => 'Drinkware & Flasks',
            'slug' => 'drinkware-flasks',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'company_id' => $company->id,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'sku' => 'MIL-FLK-01',
            'name' => 'Milton Thermosteel Flask',
            'slug' => 'milton-thermosteel-flask',
            'hsn_code' => '9617',
            'gst_rate' => 18,
            'base_cost' => 350,
            'selling_price' => 499,
            'moq' => 25,
            'uom' => 'PCS',
            'is_active' => true,
        ]);

        ProductVariant::create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'variant_sku' => 'MIL-FLK-01-NAVY',
            'color' => 'Navy Blue',
            'size' => '500ml',
            'stock_quantity' => 100,
            'is_active' => true,
        ]);

        ProductMedia::create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'file_type' => 'image',
            'color_name' => 'Crimson Red',
            'file_path' => '/images/products/flask-red.jpg',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        ProductMedia::create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'file_type' => 'image',
            'color_name' => 'Navy Blue',
            'file_path' => '/images/products/flask-navy.jpg',
            'is_primary' => false,
            'sort_order' => 2,
        ]);

        return compact('company', 'brand', 'category', 'product');
    }

    public function test_bootstrap_exposes_brands_colors_and_fabrics(): void
    {
        $this->seedCatalogFixture();

        $res = $this->getJson('/api/public/bootstrap');
        $res->assertStatus(200)
            ->assertJsonStructure(['brands', 'colors', 'fabrics'])
            ->assertJsonFragment(['name' => 'Milton', 'slug' => 'milton'])
            ->assertJsonFragment(['name' => 'Navy Blue', 'hex_code' => '#001F3F']);
    }

    public function test_products_endpoint_filters_by_brand_and_color_with_color_matched_image(): void
    {
        $this->seedCatalogFixture();

        $brandRes = $this->getJson('/api/public/products?brand=milton');
        $brandRes->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.brand.slug', 'milton');

        $colorRes = $this->getJson('/api/public/products?color=Navy+Blue');
        $colorRes->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $imageUrl = $colorRes->json('data.0.image_url');
        $this->assertStringContainsString('flask-navy.jpg', (string) $imageUrl);

        $missRes = $this->getJson('/api/public/products?brand=non-existent');
        $missRes->assertStatus(200)->assertJsonCount(0, 'data');
    }

    public function test_product_detail_includes_brand_and_media_color_name(): void
    {
        $this->seedCatalogFixture();

        $res = $this->getJson('/api/public/products/milton-thermosteel-flask');
        $res->assertStatus(200)
            ->assertJsonPath('product.brand.name', 'Milton')
            ->assertJsonFragment(['color_name' => 'Navy Blue']);
    }
}
