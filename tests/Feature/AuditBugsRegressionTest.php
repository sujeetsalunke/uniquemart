<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditBugsRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $admin;
    protected int $sourceId;
    protected int $statusId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create([
            'name' => 'Unique World Test',
            'slug' => 'unique-world-test',
            'trade_name' => 'Unique World',
            'email' => 'sales@uniqueworld.test',
            'phone' => '9876543210',
            'state_code' => '27',
        ]);

        $adminRole = Role::create(['company_id' => $this->company->id, 'name' => 'admin', 'display_name' => 'Admin']);
        $this->admin = User::create([
            'company_id' => $this->company->id,
            'role_id' => $adminRole->id,
            'name' => 'Admin User',
            'email' => 'admin@uniqueworld.test',
            'password' => bcrypt('Password@123'),
            'status' => 'active',
        ]);

        $this->sourceId = DB::table('masters_lead_sources')->insertGetId([
            'company_id' => $this->company->id,
            'name' => 'Website',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->statusId = DB::table('masters_lead_statuses')->insertGetId([
            'company_id' => $this->company->id,
            'name' => 'New Inquiry',
            'sort_order' => 1,
            'is_won' => false,
            'is_lost' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_bug_aud_003_lead_create_accepts_empty_estimated_value(): void
    {
        $resp = $this->actingAs($this->admin)->post('/leads', [
            'contact_name' => 'Empty Budget Client',
            'company_name' => 'Budget Test Co',
            'phone' => '9811122233',
            'estimated_value' => null,
            'source_id' => $this->sourceId,
            'status_id' => $this->statusId,
        ]);

        $resp->assertRedirect();
        $this->assertDatabaseHas('leads', [
            'company_name' => 'Budget Test Co',
            'estimated_value' => 0,
        ]);
    }

    public function test_bug_aud_001_dispatch_requires_delivery_address_unless_self_pickup(): void
    {
        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CU-AUD-1',
            'company_name' => 'No Address Client',
            'contact_person' => 'Aman',
            'phone' => '9822233344',
        ]);

        $order = Order::create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'order_number' => 'ORD/26-27/0077',
            'order_type' => 'stock',
            'status' => 'ready_for_dispatch',
            'created_by_id' => $this->admin->id,
            'total_amount' => 10000,
            'delivery_address' => null,
        ]);

        // Without address or self-pickup -> validation error
        $failResp = $this->actingAs($this->admin)->post("/orders/{$order->id}/dispatches", [
            'dispatch_date' => now()->toDateString(),
            'courier_name' => 'BlueDart',
        ]);
        $failResp->assertSessionHasErrors('courier_name');

        // With self-pickup -> allowed
        $okResp = $this->actingAs($this->admin)->post("/orders/{$order->id}/dispatches", [
            'dispatch_date' => now()->toDateString(),
            'courier_name' => 'Self Pickup',
            'is_self_pickup' => true,
        ]);
        $okResp->assertRedirect();
        $this->assertDatabaseHas('order_dispatches', ['order_id' => $order->id]);
    }

    public function test_bug_aud_004_quotation_create_passes_initial_customer_id(): void
    {
        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CU-AUD-2',
            'company_name' => 'Prefill Client',
            'contact_person' => 'Riya',
            'phone' => '9833344455',
        ]);

        $resp = $this->actingAs($this->admin)->get("/quotations/create?customer_id={$customer->id}");
        $resp->assertStatus(200);
        $resp->assertInertia(fn ($page) => $page->where('initialCustomerId', $customer->id));
    }
}
