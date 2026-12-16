<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Lead;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UnifiedMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UnifiedMastersTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $user;
    protected Company $otherCompany;
    protected User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();

        // Setup Company 1
        $this->company = Company::create([
            'name' => 'Unique World Pune',
            'slug' => 'unique-world-pune',
            'email' => 'contact@uniqueworld.com',
            'phone' => '9822000000',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $this->seed(RoleSeeder::class);
        $this->seed(MasterDataSeeder::class);
        $this->seed(UnifiedMasterDataSeeder::class);

        $adminRole = Role::where('name', 'super_admin')->first();

        $this->user = User::create([
            'company_id' => $this->company->id,
            'role_id' => $adminRole->id,
            'name' => 'Admin User',
            'email' => 'admin@uniqueworld.com',
            'password' => bcrypt('Secret@123'),
            'status' => 'active',
        ]);

        // Setup Company 2 for multi-tenant isolation verification
        $this->otherCompany = Company::create([
            'name' => 'Competitor Apparel Ltd',
            'slug' => 'competitor-apparel',
            'email' => 'admin@competitor.com',
            'phone' => '9822999999',
            'state_code' => '24',
            'status' => 'active',
        ]);

        $this->otherUser = User::create([
            'company_id' => $this->otherCompany->id,
            'role_id' => $adminRole->id,
            'name' => 'Other Admin',
            'email' => 'admin@competitor.com',
            'password' => bcrypt('Secret@123'),
            'status' => 'active',
        ]);
    }

    public function test_masters_hub_index_returns_all_eight_pillars_with_rich_data(): void
    {
        $this->actingAs($this->user);

        $response = $this->get('/masters');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Masters/Index')
            ->has('masters')
            ->has('masters.sources')
            ->has('masters.statuses')
            ->has('masters.lost_reasons')
            ->has('masters.industries')
            ->has('masters.categories')
            ->has('masters.fabrics')
            ->has('masters.sizes')
            ->has('masters.colors')
            ->has('masters.uoms')
            ->has('masters.customization_options')
            ->has('masters.print_positions')
            ->has('masters.production_stages')
            ->has('masters.sample_statuses')
            ->has('masters.vendors')
            ->has('masters.warehouses')
            ->has('masters.packaging_types')
            ->has('masters.tax_slabs')
            ->has('masters.bank_accounts')
            ->has('masters.whatsapp_templates')
            ->has('masters.terms_presets')
        );
    }

    public function test_can_create_new_master_item_in_fabrics(): void
    {
        $this->actingAs($this->user);

        $payload = [
            'name' => 'Organic Bamboo Knit',
            'gsm' => '210 GSM',
            'composition' => '70% Bamboo 30% Organic Cotton',
            'suitable_for' => 'Eco-friendly Luxury Corporate T-Shirts',
            'is_active' => true,
        ];

        $response = $this->post('/masters/fabrics', $payload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('masters_fabrics', [
            'company_id' => $this->company->id,
            'name' => 'Organic Bamboo Knit',
            'gsm' => '210 GSM',
        ]);
    }

    public function test_can_create_new_master_item_in_sizes(): void
    {
        $this->actingAs($this->user);

        $payload = [
            'category_type' => 'apparel_adult',
            'code' => '5XL',
            'name' => '5XL (Super Oversized)',
            'chest_size_inches' => 52.0,
            'sort_order' => 15,
            'is_active' => true,
        ];

        $response = $this->post('/masters/sizes', $payload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('masters_sizes', [
            'company_id' => $this->company->id,
            'category_type' => 'apparel_adult',
            'code' => '5XL',
            'chest_size_inches' => 52.0,
        ]);
    }

    public function test_can_create_new_master_item_in_tax_slabs_with_auto_split(): void
    {
        $this->actingAs($this->user);

        $payload = [
            'hsn_code' => '61099000',
            'description' => 'GST 18% Special Apparel Merchandise',
            'gst_rate' => 18.00,
            'is_active' => true,
        ];

        $response = $this->post('/masters/tax_slabs', $payload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('masters_tax_slabs', [
            'company_id' => $this->company->id,
            'hsn_code' => '61099000',
            'gst_rate' => 18.00,
            'cgst_rate' => 9.00,
            'sgst_rate' => 9.00,
            'igst_rate' => 18.00,
        ]);
    }

    public function test_can_create_new_master_item_in_vendors(): void
    {
        $this->actingAs($this->user);

        $payload = [
            'vendor_code' => 'VND-SEW-01',
            'name' => 'Supreme Embroidery Works',
            'service_type' => 'embroidery',
            'contact_person' => 'Ganesh Patil',
            'phone' => '9822334455',
            'email' => 'ganesh@supremeembroidery.in',
            'city' => 'Ichalkaranji',
            'payment_terms_days' => 30,
            'is_active' => true,
        ];

        $response = $this->post('/masters/vendors', $payload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('masters_vendors', [
            'company_id' => $this->company->id,
            'vendor_code' => 'VND-SEW-01',
            'name' => 'Supreme Embroidery Works',
            'city' => 'Ichalkaranji',
        ]);
    }

    public function test_can_create_whatsapp_template_with_variables(): void
    {
        $this->actingAs($this->user);

        $payload = [
            'code' => 'DISPATCH_ALERT',
            'title' => 'Custom Dispatch Alert',
            'template_body' => 'Hello {contact_name}, your merchandise for order {quote_code} is packed and ready for dispatch via {courier_name}.',
            'available_variables' => ['contact_name', 'quote_code', 'courier_name'],
            'is_active' => true,
        ];

        $response = $this->post('/masters/whatsapp_templates', $payload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('masters_whatsapp_templates', [
            'company_id' => $this->company->id,
            'code' => 'DISPATCH_ALERT',
            'title' => 'Custom Dispatch Alert',
        ]);
    }

    public function test_master_creation_validates_required_fields(): void
    {
        $this->actingAs($this->user);

        // Blank payload for fabric
        $response = $this->post('/masters/fabrics', []);
        $response->assertSessionHasErrors(['name']);

        // Blank payload for tax slabs
        $response = $this->post('/masters/tax_slabs', []);
        $response->assertSessionHasErrors(['hsn_code', 'description', 'gst_rate']);
    }

    public function test_master_creation_rejects_duplicate_names_within_same_company(): void
    {
        $this->actingAs($this->user);

        // '100% Super Combed Cotton' already seeded for this company in UnifiedMasterDataSeeder
        $payload = [
            'name' => '100% Super Combed Cotton',
            'gsm' => '180 GSM',
        ];

        $response = $this->post('/masters/fabrics', $payload);
        $response->assertSessionHasErrors(['name']);
    }

    public function test_can_update_existing_master_item(): void
    {
        $this->actingAs($this->user);

        $fabricId = DB::table('masters_fabrics')
            ->where('company_id', $this->company->id)
            ->value('id');

        $this->assertNotNull($fabricId);

        $updatePayload = [
            'name' => '100% Super Combed Cotton (Updated Spec)',
            'gsm' => '195 GSM',
            'composition' => '100% Super Combed Compact Yarn',
            'suitable_for' => 'Heavy duty round neck corporate merchandise',
            'is_active' => true,
        ];

        $response = $this->put("/masters/fabrics/{$fabricId}", $updatePayload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('masters_fabrics', [
            'id' => $fabricId,
            'name' => '100% Super Combed Cotton (Updated Spec)',
            'gsm' => '195 GSM',
        ]);
    }

    public function test_multi_tenant_isolation_prevents_unauthorized_company_updates(): void
    {
        // Item belonging to Company 2
        $otherFabricId = DB::table('masters_fabrics')->insertGetId([
            'company_id' => $this->otherCompany->id,
            'name' => 'Competitor Secret Fabric',
            'gsm' => '300 GSM',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Attempt update as Company 1 admin
        $this->actingAs($this->user);

        $response = $this->put("/masters/fabrics/{$otherFabricId}", [
            'name' => 'Hacked Fabric Spec',
        ]);

        $response->assertStatus(404);

        // Verify Company 2's data was NOT altered
        $this->assertDatabaseHas('masters_fabrics', [
            'id' => $otherFabricId,
            'name' => 'Competitor Secret Fabric',
        ]);
    }

    public function test_can_delete_unused_master_record(): void
    {
        $this->actingAs($this->user);

        $sizeId = DB::table('masters_sizes')->insertGetId([
            'company_id' => $this->company->id,
            'category_type' => 'apparel_adult',
            'code' => 'XXS-TMP',
            'name' => 'Temporary Size XXS',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->delete("/masters/sizes/{$sizeId}");

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('masters_sizes', [
            'id' => $sizeId,
        ]);
    }

    public function test_referential_integrity_blocks_deleting_active_lead_status_in_use(): void
    {
        $this->actingAs($this->user);

        $statusId = DB::table('masters_lead_statuses')
            ->where('company_id', $this->company->id)
            ->value('id');

        $sourceId = DB::table('masters_lead_sources')
            ->where('company_id', $this->company->id)
            ->value('id');

        // Create a lead using this status
        Lead::create([
            'company_id' => $this->company->id,
            'lead_code' => 'TEST-LEAD-REF-01',
            'contact_name' => 'Referenced Client',
            'company_name' => 'Client Corp',
            'phone' => '9988776655',
            'status_id' => $statusId,
            'source_id' => $sourceId,
            'owner_id' => $this->user->id,
            'created_by' => $this->user->id,
        ]);

        // Attempt deleting the status that is in use
        $response = $this->delete("/masters/statuses/{$statusId}");

        $response->assertRedirect();
        $response->assertSessionHas('error', 'Cannot delete this item as it is currently in use.');

        // Verify status still exists in database
        $this->assertDatabaseHas('masters_lead_statuses', [
            'id' => $statusId,
        ]);
    }
}
