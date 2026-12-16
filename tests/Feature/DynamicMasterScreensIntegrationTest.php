<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UnifiedMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DynamicMasterScreensIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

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
            'name' => 'Sanjay Jadhav',
            'email' => 'sanjay@uniqueworld.com',
            'password' => bcrypt('Secret@123'),
            'status' => 'active',
        ]);
    }

    public function test_quotation_create_screen_receives_all_dynamic_master_props(): void
    {
        $this->actingAs($this->user);

        $response = $this->get('/quotations/create');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Quotations/Create')
            ->has('taxSlabs')
            ->has('termsPresets')
            ->has('bankAccounts')
            ->has('paymentModes')
            ->has('dispatchMethods')
            ->has('printPositions')
        );
    }

    public function test_quotation_show_screen_receives_dynamic_bank_account_and_whatsapp_templates(): void
    {
        $this->actingAs($this->user);

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CUST-001',
            'company_name' => 'Kirloskar Oil Engines',
            'contact_person' => 'Rahul More',
            'phone' => '9822123456',
            'status' => 'active',
        ]);

        $quotation = Quotation::create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'created_by_id' => $this->user->id,
            'quotation_number' => 'UW/2026-27/001',
            'version_number' => 1,
            'acceptance_token' => 'test-token-12345',
            'subtotal_amount' => 10000,
            'tax_amount' => 1800,
            'total_amount' => 11800,
            'valid_until' => now()->addDays(15),
            'customer_acceptance' => 'draft',
        ]);

        $response = $this->get("/quotations/{$quotation->id}");

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Quotations/Show')
            ->has('quotation')
            ->has('bankAccount')
            ->has('whatsappTemplates')
        );
    }

    public function test_quotation_pdf_streams_with_dynamic_bank_account(): void
    {
        $this->actingAs($this->user);

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CUST-002',
            'company_name' => 'Bharat Forge Ltd',
            'contact_person' => 'Sunil Shinde',
            'phone' => '9822987654',
            'status' => 'active',
        ]);

        $quotation = Quotation::create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'created_by_id' => $this->user->id,
            'quotation_number' => 'UW/2026-27/002',
            'version_number' => 1,
            'acceptance_token' => 'test-pdf-token-777',
            'subtotal_amount' => 50000,
            'tax_amount' => 9000,
            'total_amount' => 59000,
            'valid_until' => now()->addDays(15),
            'customer_acceptance' => 'sent',
        ]);

        $response = $this->get("/quotations/{$quotation->id}/pdf");

        $response->assertStatus(200);
        $this->assertEquals('application/pdf', $response->headers->get('content-type'));
    }

    public function test_product_create_screen_receives_fabrics_sizes_colors_uoms_and_tax_slabs(): void
    {
        $this->actingAs($this->user);

        $response = $this->get('/products/create');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Products/Create')
            ->has('categories')
            ->has('fabrics')
            ->has('sizes')
            ->has('colors')
            ->has('uoms')
            ->has('taxSlabs')
            ->has('printPositions')
        );
    }

    public function test_product_index_screen_receives_dynamic_categories_filter(): void
    {
        $this->actingAs($this->user);

        $response = $this->get('/products');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Products/Index')
            ->has('products')
            ->has('categories')
        );
    }

    public function test_lead_show_screen_receives_dynamic_whatsapp_templates(): void
    {
        $this->actingAs($this->user);

        $statusId = DB::table('masters_lead_statuses')->where('company_id', $this->company->id)->value('id');
        $sourceId = DB::table('masters_lead_sources')->where('company_id', $this->company->id)->value('id');

        $lead = Lead::create([
            'company_id' => $this->company->id,
            'lead_code' => 'UW-LEAD-DY-01',
            'contact_name' => 'Mahesh Joshi',
            'company_name' => 'Tata Motors Ltd',
            'phone' => '9822456789',
            'status_id' => $statusId,
            'source_id' => $sourceId,
            'owner_id' => $this->user->id,
            'created_by' => $this->user->id,
        ]);

        $response = $this->get("/leads/{$lead->id}");

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Leads/Show')
            ->has('lead')
            ->has('whatsappTemplates')
        );
    }

    public function test_followups_screen_receives_dynamic_whatsapp_templates(): void
    {
        $this->actingAs($this->user);

        $response = $this->get('/followups');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Followups/Index')
            ->has('followups')
            ->has('whatsappTemplates')
        );
    }

    public function test_company_settings_screen_receives_dynamic_bank_accounts_and_terms_presets(): void
    {
        $this->actingAs($this->user);

        $response = $this->get('/settings/company');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Settings/Company')
            ->has('company')
            ->has('settings')
            ->has('bankAccounts')
            ->has('termsPresets')
        );
    }
}
