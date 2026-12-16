<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrdersRbacEnforcementTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $salesExecA;
    protected User $salesExecB;
    protected User $designer;
    protected User $accountant;
    protected User $viewer;
    protected Customer $customer;
    protected Order $orderA;
    protected Order $orderB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $this->company = Company::create([
            'name' => 'Unique World Orders RBAC',
            'slug' => 'unique-world-orders-rbac',
            'trade_name' => 'Unique World',
            'email' => 'orders@rbac.test',
            'phone' => '9876543210',
            'country' => 'India',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'state_code' => '27',
        ]);

        $salesRole = Role::where('name', 'sales_executive')->firstOrFail();
        $designerRole = Role::where('name', 'designer')->firstOrFail();
        $accountantRole = Role::where('name', 'accountant')->firstOrFail();
        $viewerRole = Role::where('name', 'viewer')->firstOrFail();

        $this->salesExecA = User::create([
            'company_id' => $this->company->id,
            'role_id' => $salesRole->id,
            'name' => 'Sales A',
            'email' => 'salesa@orders.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->salesExecB = User::create([
            'company_id' => $this->company->id,
            'role_id' => $salesRole->id,
            'name' => 'Sales B',
            'email' => 'salesb@orders.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->designer = User::create([
            'company_id' => $this->company->id,
            'role_id' => $designerRole->id,
            'name' => 'Designer',
            'email' => 'designer@orders.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->accountant = User::create([
            'company_id' => $this->company->id,
            'role_id' => $accountantRole->id,
            'name' => 'Accountant',
            'email' => 'acc@orders.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->viewer = User::create([
            'company_id' => $this->company->id,
            'role_id' => $viewerRole->id,
            'name' => 'Viewer',
            'email' => 'viewer@orders.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CUST-ORD-1',
            'company_name' => 'Order Corp',
            'contact_person' => 'Buyer',
            'phone' => '9800000021',
            'account_owner_id' => $this->salesExecA->id,
        ]);

        $this->orderA = Order::create([
            'company_id' => $this->company->id,
            'customer_id' => $this->customer->id,
            'order_number' => 'ORD-2026-0001',
            'order_date' => now()->toDateString(),
            'created_by_id' => $this->salesExecA->id,
            'assigned_to_id' => $this->designer->id,
            'subtotal' => 5000,
            'grand_total' => 5900,
            'balance_amount' => 5900,
            'status' => 'confirmed',
        ]);

        $this->orderB = Order::create([
            'company_id' => $this->company->id,
            'customer_id' => $this->customer->id,
            'order_number' => 'ORD-2026-0002',
            'order_date' => now()->toDateString(),
            'created_by_id' => $this->salesExecB->id,
            'assigned_to_id' => $this->salesExecB->id,
            'subtotal' => 8000,
            'grand_total' => 9440,
            'balance_amount' => 9440,
            'status' => 'confirmed',
        ]);
    }

    public function test_order_own_scope_checks_created_by_or_assigned_to(): void
    {
        $this->actingAs($this->salesExecA)
            ->get('/orders')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('orders', 1)
                ->where('orders.0.id', $this->orderA->id)
            );

        $this->actingAs($this->salesExecA)
            ->get("/orders/{$this->orderB->id}")
            ->assertStatus(403);
    }

    public function test_viewer_and_sales_blocked_from_dispatch_production_and_payments(): void
    {
        $this->actingAs($this->viewer)
            ->get('/orders/create')
            ->assertStatus(403);

        $this->actingAs($this->viewer)
            ->post("/orders/{$this->orderA->id}/dispatches", [
                'dispatch_date' => now()->toDateString(),
                'courier_name' => 'Self',
                'dispatched_quantity' => 10,
                'is_self_pickup' => true,
            ])
            ->assertStatus(403);

        $this->actingAs($this->salesExecA)
            ->get('/orders/dispatch-queue')
            ->assertStatus(403);

        $this->actingAs($this->salesExecA)
            ->post("/orders/{$this->orderA->id}/production-stages", ['stage_name' => 'Printing'])
            ->assertStatus(403);

        $this->actingAs($this->salesExecA)
            ->post("/orders/{$this->orderA->id}/payments", ['amount' => 1000, 'payment_date' => now()->toDateString()])
            ->assertStatus(403);
    }

    public function test_designer_can_access_dispatch_and_production_restrictions_properly(): void
    {
        $this->actingAs($this->designer)
            ->post("/orders/{$this->orderA->id}/production-stages", ['stage_name' => 'Screen Print'])
            ->assertStatus(302);

        $this->actingAs($this->designer)
            ->get('/orders/dispatch-queue')
            ->assertStatus(403);
    }
}
