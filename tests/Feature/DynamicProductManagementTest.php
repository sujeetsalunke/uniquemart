<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UnifiedMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicProductManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create([
            'name' => 'Unique World Test',
            'slug' => 'unique-world-test',
            'email' => 'catalog@uniqueworld.com',
            'phone' => '9876543210',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $this->seed(RoleSeeder::class);
        $this->seed(MasterDataSeeder::class);
        $this->seed(UnifiedMasterDataSeeder::class);

        $role = Role::where('name', 'super_admin')->first();

        $this->user = User::create([
            'company_id' => $this->company->id,
            'role_id' => $role->id,
            'name' => 'Catalog Manager',
            'email' => 'catalog@uniqueworld.com',
            'password' => bcrypt('Password@123'),
            'status' => 'active',
        ]);
    }

    public function test_new_category_stores_dynamic_behavior_profile(): void
    {
        $this->actingAs($this->user);

        $this->post('/products/categories', [
            'name' => 'Tech Gadgets',
            'default_uom' => 'PCS',
            'show_fabric_spec' => false,
            'variant_dimension_label' => 'Capacity / Model',
            'default_hsn_code' => '8507',
            'default_gst_rate' => 18,
            'is_kit' => false,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_categories', [
            'company_id' => $this->company->id,
            'name' => 'Tech Gadgets',
            'default_uom' => 'PCS',
            'show_fabric_spec' => 0,
            'variant_dimension_label' => 'Capacity / Model',
            'default_hsn_code' => '8507',
        ]);
    }

    public function test_non_apparel_product_saves_with_zero_variants_and_rejects_duplicate_sku(): void
    {
        $this->actingAs($this->user);

        $category = ProductCategory::create([
            'company_id' => $this->company->id,
            'name' => 'Tech Gadgets',
            'slug' => 'tech-gadgets',
            'default_uom' => 'PCS',
            'show_fabric_spec' => false,
            'variant_dimension_label' => 'Capacity / Model',
            'is_active' => true,
        ]);

        $this->post('/products', [
            'name' => '10000mAh Magnetic Power Bank',
            'sku' => 'UW-TECH-PB01',
            'category_id' => $category->id,
            'hsn_code' => '8507',
            'gst_rate' => 18,
            'base_cost' => 750,
            'selling_price' => 1250,
            'moq' => 25,
            'uom' => 'PCS',
            'variants' => [],
        ])->assertRedirect('/products');

        $this->assertDatabaseHas('products', [
            'company_id' => $this->company->id,
            'sku' => 'UW-TECH-PB01',
            'fabric_id' => null,
        ]);

        // Duplicate SKU must fail validation cleanly
        $this->post('/products', [
            'name' => 'Duplicate Power Bank',
            'sku' => 'UW-TECH-PB01',
            'category_id' => $category->id,
            'hsn_code' => '8507',
            'gst_rate' => 18,
            'base_cost' => 700,
            'selling_price' => 1200,
            'moq' => 25,
        ])->assertSessionHasErrors('sku');
    }

    public function test_product_update_preserves_existing_variant_ids_and_clone_and_toggle_status_work(): void
    {
        $this->actingAs($this->user);

        $category = ProductCategory::create([
            'company_id' => $this->company->id,
            'name' => 'Drinkware',
            'slug' => 'drinkware-' . uniqid(),
            'default_uom' => 'PCS',
            'variant_dimension_label' => 'Capacity',
            'is_active' => true,
        ]);

        $product = Product::create([
            'company_id' => $this->company->id,
            'category_id' => $category->id,
            'sku' => 'UW-DRK-01',
            'name' => 'Vacuum Flask',
            'slug' => 'vacuum-flask',
            'hsn_code' => '9617',
            'gst_rate' => 18,
            'base_cost' => 300,
            'selling_price' => 550,
            'moq' => 50,
            'uom' => 'PCS',
            'is_active' => true,
        ]);

        $variant = $product->variants()->create([
            'company_id' => $this->company->id,
            'variant_sku' => 'UW-DRK-01-500ML',
            'color' => 'Matte Black',
            'size' => '500ML',
            'price_modifier' => 0,
            'stock_quantity' => 100,
        ]);

        // Update product preserving existing variant ID
        $this->put("/products/{$product->id}", [
            'name' => 'Vacuum Flask Pro',
            'sku' => 'UW-DRK-01',
            'category_id' => $category->id,
            'hsn_code' => '9617',
            'gst_rate' => 18,
            'base_cost' => 320,
            'selling_price' => 600,
            'moq' => 50,
            'uom' => 'PCS',
            'variants' => [
                [
                    'id' => $variant->id,
                    'variant_sku' => 'UW-DRK-01-500ML',
                    'color' => 'Matte Black',
                    'size' => '500ML',
                    'price_modifier' => 0,
                    'stock_quantity' => 120,
                ],
                [
                    'variant_sku' => 'UW-DRK-01-750ML',
                    'color' => 'Matte Black',
                    'size' => '750ML',
                    'price_modifier' => 100,
                    'stock_quantity' => 80,
                ],
            ],
        ])->assertRedirect('/products');

        $this->assertEquals('Vacuum Flask Pro', $product->fresh()->name);
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock_quantity' => 120,
        ]);
        $this->assertCount(2, $product->fresh()->variants);

        // Clone product
        $cloneResponse = $this->post("/products/{$product->id}/clone");
        $cloned = Product::where('sku', 'UW-DRK-01-COPY')->firstOrFail();
        $cloneResponse->assertRedirect("/products/{$cloned->id}/edit");

        // Toggle inactive & verify excluded from Quotation Create
        $this->post("/products/{$product->id}/toggle-status")->assertSessionHasNoErrors();
        $this->assertFalse((bool) $product->fresh()->is_active);

        $quoteCreate = $this->get('/quotations/create');
        $quoteCreate->assertStatus(200);
        $quoteCreate->assertInertia(fn ($page) => $page
            ->where('products', fn ($products) => collect($products)->pluck('id')->doesntContain($product->id))
        );
    }
}
