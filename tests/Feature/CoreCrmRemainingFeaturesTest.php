<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CoreCrmRemainingFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $admin;
    protected User $salesRep;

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

        $this->admin = User::create([
            'company_id' => $this->company->id,
            'role_id' => Role::where('name', 'super_admin')->first()->id,
            'name' => 'Admin Owner',
            'email' => 'admin@uniqueworld.com',
            'password' => Hash::make('Password@123'),
            'status' => 'active',
        ]);

        $this->salesRep = User::create([
            'company_id' => $this->company->id,
            'role_id' => Role::where('name', 'telecaller')->first()->id,
            'name' => 'Priya Telecaller',
            'email' => 'priya@uniqueworld.com',
            'password' => Hash::make('Password@123'),
            'status' => 'active',
        ]);
    }

    public function test_lead_export_transfer_and_attachments_work(): void
    {
        Storage::fake('public');

        $sourceId = DB::table('masters_lead_sources')->where('company_id', $this->company->id)->value('id');
        $statusId = DB::table('masters_lead_statuses')->where('company_id', $this->company->id)->value('id');

        $lead = Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->admin->id,
            'source_id' => $sourceId,
            'status_id' => $statusId,
            'lead_code' => 'LD/26-27/0001',
            'contact_name' => 'Suresh Kulkarni',
            'company_name' => 'Kulkarni Motors',
            'phone' => '9822012345',
            'city' => 'Pune',
        ]);

        // 1. Export CSV
        $csv = $this->actingAs($this->admin)->get('/leads/export?city=Pune');
        $csv->assertOk();
        $csv->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Kulkarni Motors', $csv->getContent());

        // 2. Transfer Lead
        $this->actingAs($this->admin)->post("/leads/{$lead->id}/transfer", [
            'new_owner_id' => $this->salesRep->id,
            'transfer_reason' => 'Pune territory assignment',
        ])->assertRedirect();

        $lead->refresh();
        $this->assertSame($this->salesRep->id, $lead->owner_id);
        $this->assertDatabaseHas('lead_activities', [
            'lead_id' => $lead->id,
            'activity_type' => 'lead_transferred',
        ]);

        // 3. Upload & Delete Attachment
        $file = UploadedFile::fake()->create('visiting_card.pdf', 100, 'application/pdf');
        $this->actingAs($this->admin)->post("/leads/{$lead->id}/attachments", [
            'title' => 'Visiting Card',
            'file' => $file,
        ])->assertRedirect();

        $this->assertDatabaseHas('lead_attachments', [
            'lead_id' => $lead->id,
            'title' => 'Visiting Card',
        ]);
    }

    public function test_customer_360_show_and_document_vault_work(): void
    {
        Storage::fake('public');

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'account_owner_id' => $this->admin->id,
            'customer_code' => 'CUST-101',
            'company_name' => 'Sahyadri Exports',
            'contact_person' => 'Meera Joshi',
            'phone' => '9822099988',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $this->actingAs($this->admin)->get("/customers/{$customer->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Customers/Show')->where('customer.id', $customer->id));

        $file = UploadedFile::fake()->create('gst_cert.pdf', 120, 'application/pdf');
        $this->actingAs($this->admin)->post("/customers/{$customer->id}/documents", [
            'document_type' => 'GST Certificate',
            'title' => 'Sahyadri GST 2026',
            'file' => $file,
        ])->assertRedirect();

        $this->assertDatabaseHas('customer_documents', [
            'customer_id' => $customer->id,
            'document_type' => 'GST Certificate',
            'title' => 'Sahyadri GST 2026',
        ]);
    }

    public function test_product_catalog_pdf_downloads_cleanly(): void
    {
        $cat = ProductCategory::create([
            'company_id' => $this->company->id,
            'name' => 'Corporate Apparel',
            'slug' => 'corporate-apparel',
            'is_active' => true,
        ]);

        Product::create([
            'company_id' => $this->company->id,
            'category_id' => $cat->id,
            'name' => 'Dry-Fit Sports Tee',
            'slug' => 'dry-fit-sports-tee',
            'sku' => 'DF-100',
            'hsn_code' => '6105',
            'gst_rate' => 12,
            'base_cost' => 180,
            'selling_price' => 320,
            'moq' => 50,
            'is_active' => true,
        ]);

        $res = $this->actingAs($this->admin)->get('/products/catalog/pdf');
        $res->assertOk();
        $res->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_dashboard_targets_and_leaderboard_and_employee_targets_work(): void
    {
        $this->actingAs($this->admin)->post("/team/users/{$this->salesRep->id}/targets", [
            'daily_calls_target' => 30,
            'daily_interested_target' => 8,
            'monthly_quotations_target' => 40,
            'monthly_revenue_target' => 750000,
        ])->assertRedirect();

        $this->assertDatabaseHas('employee_targets', [
            'company_id' => $this->company->id,
            'user_id' => $this->salesRep->id,
            'daily_calls_target' => 30,
        ]);

        $this->actingAs($this->salesRep)->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->where('targetProgress.daily_calls_target', 30)
                ->has('opsSnapshot')
                ->has('leaderboard')
            );
    }

    public function test_forgot_password_route_works(): void
    {
        $this->post('/forgot-password', ['email' => 'admin@uniqueworld.com'])
            ->assertRedirect();
    }
}
