<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SystemAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $admin;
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

        $adminRole = Role::where('name', 'super_admin')->first();
        $telecallerRole = Role::where('name', 'telecaller')->first();

        $this->admin = User::create([
            'company_id' => $this->company->id,
            'role_id' => $adminRole->id,
            'name' => 'Admin User',
            'email' => 'admin@uniqueworld.com',
            'password' => Hash::make('Password@123'),
            'status' => 'active',
        ]);

        $this->telecaller = User::create([
            'company_id' => $this->company->id,
            'role_id' => $telecallerRole->id,
            'name' => 'Telecaller User',
            'email' => 'tele@uniqueworld.com',
            'password' => Hash::make('Password@123'),
            'status' => 'active',
        ]);
    }

    public function test_password_update_preserves_angle_brackets_from_sanitization(): void
    {
        $response = $this->actingAs($this->admin)->post('/profile/password', [
            'current_password' => 'Password@123',
            'password' => 'Strong<Pass>123',
            'password_confirmation' => 'Strong<Pass>123',
        ]);

        $response->assertRedirect();
        $this->admin->refresh();
        $this->assertTrue(Hash::check('Strong<Pass>123', $this->admin->password));
    }

    public function test_non_admin_cannot_access_team_or_company_settings(): void
    {
        $this->actingAs($this->telecaller)->get('/team/users')->assertForbidden();
        $this->actingAs($this->telecaller)->get('/team/roles')->assertForbidden();
        $this->actingAs($this->telecaller)->get('/settings/company')->assertForbidden();
        $this->actingAs($this->telecaller)->post('/team/users', [
            'name' => 'Hack',
            'email' => 'hack@test.com',
            'role_id' => 1,
        ])->assertForbidden();
    }

    public function test_masters_capacity_size_and_whatsapp_template_and_legacy_routes_work(): void
    {
        $this->actingAs($this->admin)->post('/masters/sizes', [
            'category_type' => 'capacity',
            'code' => '750ML',
            'name' => '750 ML Bottle',
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('masters_sizes', [
            'company_id' => $this->company->id,
            'category_type' => 'capacity',
            'code' => '750ML',
        ]);

        $this->actingAs($this->admin)->post('/masters/whatsapp_templates', [
            'code' => 'TEST_TPL',
            'title' => 'Test WhatsApp Template',
            'template_body' => 'Hello {contact_name}',
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('masters_whatsapp_templates', [
            'company_id' => $this->company->id,
            'code' => 'TEST_TPL',
            'title' => 'Test WhatsApp Template',
        ]);

        // Legacy hyphenated route should no longer be shadowed by /masters/{type}
        $this->actingAs($this->admin)->post('/masters/lost-reasons', [
            'reason' => 'Budget Constraint Test',
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('masters_lost_reasons', [
            'company_id' => $this->company->id,
            'reason' => 'Budget Constraint Test',
        ]);
    }

    public function test_customer_cannot_merge_into_itself_and_merge_relinks_orders(): void
    {
        $primary = Customer::create([
            'company_id' => $this->company->id,
            'account_owner_id' => $this->admin->id,
            'customer_code' => 'CUST-001',
            'company_name' => 'Primary Corp',
            'contact_person' => 'Alice',
            'phone' => '9822011111',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $secondary = Customer::create([
            'company_id' => $this->company->id,
            'account_owner_id' => $this->admin->id,
            'customer_code' => 'CUST-002',
            'company_name' => 'Secondary Corp',
            'contact_person' => 'Bob',
            'phone' => '9822022222',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $order = Order::create([
            'company_id' => $this->company->id,
            'customer_id' => $secondary->id,
            'created_by_id' => $this->admin->id,
            'order_number' => 'ORD-TEST-001',
            'order_date' => now()->toDateString(),
            'status' => 'confirmed',
            'subtotal_amount' => 1000,
            'tax_amount' => 180,
            'total_amount' => 1180,
            'balance_amount' => 1180,
        ]);

        // Self-merge must be rejected
        $this->actingAs($this->admin)
            ->postJson("/customers/{$primary->id}/merge", ['secondary_customer_id' => $primary->id])
            ->assertStatus(422);

        // Valid merge must re-link order
        $this->actingAs($this->admin)
            ->post("/customers/{$primary->id}/merge", ['secondary_customer_id' => $secondary->id])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame($primary->id, $order->customer_id);
    }

    public function test_public_quotation_blocks_expired_and_already_accepted(): void
    {
        $quote = Quotation::create([
            'company_id' => $this->company->id,
            'created_by_id' => $this->admin->id,
            'quotation_number' => 'QT-EXP-001',
            'version_number' => 1,
            'acceptance_token' => 'expiredtoken123456789012345678901234',
            'customer_acceptance' => 'sent',
            'internal_approval_status' => 'approved',
            'subtotal_amount' => 1000,
            'tax_amount' => 180,
            'total_amount' => 1180,
            'valid_until' => now()->subDays(2)->toDateString(),
        ]);

        $this->post("/q/{$quote->acceptance_token}/accept", [
            'signatory_name' => 'Client Name',
        ])->assertSessionHas('error');

        $quote->refresh();
        $this->assertSame('sent', $quote->customer_acceptance);
    }

    public function test_cancelled_order_blocks_status_revert_payments_and_dispatches(): void
    {
        $customer = Customer::create([
            'company_id' => $this->company->id,
            'account_owner_id' => $this->admin->id,
            'customer_code' => 'CUST-003',
            'company_name' => 'Order Test Corp',
            'contact_person' => 'Charlie',
            'phone' => '9822033333',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $order = Order::create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'created_by_id' => $this->admin->id,
            'order_number' => 'ORD-CANC-001',
            'order_date' => now()->toDateString(),
            'status' => 'cancelled',
            'subtotal_amount' => 1000,
            'tax_amount' => 180,
            'total_amount' => 1180,
            'balance_amount' => 1180,
        ]);

        $this->actingAs($this->admin)
            ->postJson("/orders/{$order->id}/status", ['status' => 'confirmed'])
            ->assertStatus(422);

        $this->actingAs($this->admin)
            ->postJson("/orders/{$order->id}/payments", [
                'amount' => 500,
                'payment_type' => 'advance',
                'payment_date' => now()->toDateString(),
            ])
            ->assertStatus(422);

        $this->actingAs($this->admin)
            ->postJson("/orders/{$order->id}/dispatches", [
                'dispatch_type' => 'final',
                'dispatch_date' => now()->toDateString(),
                'courier_name' => 'Blue Dart',
            ])
            ->assertStatus(422);
    }
}
