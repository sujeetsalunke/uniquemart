<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Order;
use App\Models\OrderDispatch;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\OrderProductionStage;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\User;
use App\Services\ReportService;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase6ReportsAndGoLiveTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $admin;
    protected User $accountant;
    protected User $telecaller;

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

        $this->accountant = User::create([
            'company_id' => $this->company->id,
            'role_id' => Role::where('name', 'accountant')->first()->id,
            'name' => 'Accounts Lead',
            'email' => 'accounts@uniqueworld.com',
            'password' => Hash::make('Password@123'),
            'status' => 'active',
        ]);

        $this->telecaller = User::create([
            'company_id' => $this->company->id,
            'role_id' => Role::where('name', 'telecaller')->first()->id,
            'name' => 'Telecaller Rep',
            'email' => 'tele@uniqueworld.com',
            'password' => Hash::make('Password@123'),
            'status' => 'active',
        ]);

        $this->seedSampleBusinessRecords();
    }

    private function seedSampleBusinessRecords(): void
    {
        $sourceId = DB::table('masters_lead_sources')->where('company_id', $this->company->id)->value('id');
        $statusId = DB::table('masters_lead_statuses')->where('company_id', $this->company->id)->value('id');
        $vendorId = DB::table('masters_vendors')->where('company_id', $this->company->id)->value('id');

        $category = ProductCategory::create([
            'company_id' => $this->company->id,
            'name' => 'Corporate Apparel',
            'slug' => 'corporate-apparel',
            'is_active' => true,
        ]);

        $product = Product::create([
            'company_id' => $this->company->id,
            'category_id' => $category->id,
            'name' => 'Polo T-Shirt 220 GSM',
            'slug' => 'polo-t-shirt-220-gsm',
            'sku' => 'POLO-220',
            'hsn_code' => '6105',
            'gst_rate' => 12,
            'base_cost' => 200,
            'selling_price' => 350,
            'moq' => 50,
            'is_active' => true,
        ]);

        $lead = Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->admin->id,
            'source_id' => $sourceId,
            'status_id' => $statusId,
            'lead_code' => 'LD/26-27/0001',
            'contact_name' => 'Rajesh Sharma',
            'company_name' => 'Apex Systems',
            'phone' => '9822012345',
            'estimated_value' => 50000,
            'won_at' => now(),
        ]);

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'account_owner_id' => $this->admin->id,
            'customer_code' => 'CUST-001',
            'company_name' => 'Apex Systems',
            'contact_person' => 'Rajesh Sharma',
            'phone' => '9822012345',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $quotation = Quotation::create([
            'company_id' => $this->company->id,
            'lead_id' => $lead->id,
            'customer_id' => $customer->id,
            'created_by_id' => $this->admin->id,
            'quotation_number' => 'QT/26-27/0001',
            'version_number' => 1,
            'acceptance_token' => 'token12345678901234567890123456789012',
            'internal_approval_status' => 'pending',
            'customer_acceptance' => 'accepted',
            'subtotal_amount' => 35000,
            'discount_amount' => 2000,
            'tax_amount' => 4200,
            'total_amount' => 39200,
            'valid_until' => now()->addDays(15)->toDateString(),
        ]);

        $order = Order::create([
            'company_id' => $this->company->id,
            'quotation_id' => $quotation->id,
            'customer_id' => $customer->id,
            'lead_id' => $lead->id,
            'created_by_id' => $this->admin->id,
            'order_number' => 'ORD/26-27/0001',
            'po_number' => 'PO-APEX-99',
            'status' => 'in_production',
            'target_dispatch_date' => now()->subDay()->toDateString(),
            'subtotal_amount' => 35000,
            'taxable_amount' => 35000,
            'cgst_amount' => 2100,
            'sgst_amount' => 2100,
            'tax_amount' => 4200,
            'total_amount' => 39200,
            'paid_amount' => 20000,
            'balance_amount' => 19200,
            'payment_status' => 'advance_paid',
        ]);

        OrderItem::create([
            'company_id' => $this->company->id,
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->name,
            'sku_snapshot' => $product->sku,
            'quantity' => 100,
            'unit_price' => 350,
            'hsn_code' => '6105',
            'gst_rate' => 12,
            'taxable_amount' => 35000,
            'cgst_amount' => 2100,
            'sgst_amount' => 2100,
            'tax_amount' => 4200,
            'total_amount' => 39200,
        ]);

        OrderPayment::create([
            'company_id' => $this->company->id,
            'order_id' => $order->id,
            'recorded_by_id' => $this->admin->id,
            'receipt_number' => 'RCPT/26-27/0001',
            'payment_type' => 'advance',
            'amount' => 20000,
            'payment_date' => now()->toDateString(),
            'payment_mode' => 'NEFT/RTGS',
        ]);

        OrderProductionStage::create([
            'company_id' => $this->company->id,
            'order_id' => $order->id,
            'vendor_id' => $vendorId,
            'stage_name' => 'Embroidery',
            'sort_order' => 1,
            'status' => 'in_progress',
        ]);

        OrderDispatch::create([
            'company_id' => $this->company->id,
            'order_id' => $order->id,
            'created_by_id' => $this->admin->id,
            'challan_number' => 'DC/26-27/0001',
            'dispatch_type' => 'partial',
            'dispatch_date' => now()->toDateString(),
            'courier_name' => 'Blue Dart',
            'boxes_count' => 2,
            'status' => 'dispatched',
        ]);
    }

    public function test_all_16_reports_render_and_export_cleanly(): void
    {
        // 1. Directory Hub (/reports)
        $hub = $this->actingAs($this->admin)->get('/reports');
        $hub->assertOk();
        $hub->assertInertia(fn ($page) => $page->component('Reports/Index')->has('suites', 6));

        // 2. All 16 dedicated report pages (/reports/{slug})
        foreach (ReportService::SUITES as $suite) {
            foreach ($suite['reports'] as $rep) {
                $slug = $rep['slug'];
                $key = $rep['key'];
                $response = $this->actingAs($this->admin)->get("/reports/{$slug}");
                $response->assertOk();
                $response->assertInertia(fn ($page) => $page
                    ->component('Reports/Show')
                    ->where('activeSlug', $slug)
                    ->where('activeReportKey', $key)
                    ->has('report.kpis')
                    ->has('report.columns')
                    ->has('report.rows')
                );
            }
        }

        // 3. Unknown slug returns 404
        $this->actingAs($this->admin)->get('/reports/non-existent-report')->assertNotFound();

        $csvResponse = $this->actingAs($this->accountant)->get('/reports/export?report=gst_summary');
        $csvResponse->assertOk();
        $csvResponse->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('6105', $csvResponse->getContent());
    }

    public function test_rbac_blocks_restricted_roles_from_reports_and_audit_logs(): void
    {
        $this->actingAs($this->telecaller)->get('/reports')->assertForbidden();
        $this->actingAs($this->telecaller)->get('/reports/export?report=executive_overview')->assertForbidden();
        $this->actingAs($this->telecaller)->get('/admin/audit-logs')->assertForbidden();

        // Accountant can access Reports but not Admin Audit Logs
        $this->actingAs($this->accountant)->get('/reports')->assertOk();
        $this->actingAs($this->accountant)->get('/admin/audit-logs')->assertForbidden();

        // Admin can access Audit Logs & Export
        $this->actingAs($this->admin)->get('/admin/audit-logs')->assertOk();
        $this->actingAs($this->admin)->get('/admin/audit-logs/export')->assertOk();
    }

    public function test_global_search_is_tenant_isolated(): void
    {
        $otherCompany = Company::create([
            'name' => 'Rival Merchandise',
            'slug' => 'rival-merchandise',
            'email' => 'rival@corp.com',
            'phone' => '9999977777',
            'state_code' => '27',
            'status' => 'active',
        ]);

        Customer::create([
            'company_id' => $otherCompany->id,
            'account_owner_id' => $this->admin->id,
            'customer_code' => 'CUST-RIVAL',
            'company_name' => 'Apex Rival Secret',
            'contact_person' => 'Secret',
            'phone' => '9999977777',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->getJson('/search?q=Apex');
        $response->assertOk();
        $json = $response->getContent();
        $this->assertStringContainsString('Apex Systems', $json);
        $this->assertStringNotContainsString('Apex Rival Secret', $json);
    }

    public function test_go_live_check_and_backup_commands_succeed(): void
    {
        $this->artisan('system:go-live-check')->assertExitCode(0);
        $this->artisan('app:backup-db')->assertExitCode(0);
    }
}
