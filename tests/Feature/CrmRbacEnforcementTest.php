<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CrmRbacEnforcementTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $telecallerA;
    protected User $telecallerB;
    protected User $viewer;
    protected Customer $customerA;
    protected Customer $customerB;
    protected Quotation $quoteA;
    protected Quotation $quoteB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $this->company = Company::create([
            'name' => 'Unique World CRM RBAC',
            'slug' => 'unique-world-crm-rbac',
            'trade_name' => 'Unique World',
            'email' => 'crm@rbac.test',
            'phone' => '9876543210',
            'country' => 'India',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'state_code' => '27',
        ]);

        $teleRole = Role::where('name', 'telecaller')->firstOrFail();
        $viewerRole = Role::where('name', 'viewer')->firstOrFail();

        $this->telecallerA = User::create([
            'company_id' => $this->company->id,
            'role_id' => $teleRole->id,
            'name' => 'Tele A',
            'email' => 'telea@crm.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->telecallerB = User::create([
            'company_id' => $this->company->id,
            'role_id' => $teleRole->id,
            'name' => 'Tele B',
            'email' => 'teleb@crm.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->viewer = User::create([
            'company_id' => $this->company->id,
            'role_id' => $viewerRole->id,
            'name' => 'Viewer',
            'email' => 'viewer@crm.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->customerA = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CUST-001',
            'company_name' => 'Alpha Corp',
            'contact_person' => 'Alice A',
            'phone' => '9800000011',
            'account_owner_id' => $this->telecallerA->id,
        ]);

        $this->customerB = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CUST-002',
            'company_name' => 'Beta Corp',
            'contact_person' => 'Bob B',
            'phone' => '9800000012',
            'account_owner_id' => $this->telecallerB->id,
        ]);

        $this->quoteA = Quotation::create([
            'company_id' => $this->company->id,
            'customer_id' => $this->customerA->id,
            'quotation_number' => 'QT-2026-0001',
            'version_number' => 1,
            'created_by_id' => $this->telecallerA->id,
            'valid_until' => now()->addDays(15)->toDateString(),
            'subtotal' => 1000,
            'grand_total' => 1180,
            'status' => 'draft',
            'public_token' => 'tok-a-123',
        ]);

        $this->quoteB = Quotation::create([
            'company_id' => $this->company->id,
            'customer_id' => $this->customerB->id,
            'quotation_number' => 'QT-2026-0002',
            'version_number' => 1,
            'created_by_id' => $this->telecallerB->id,
            'valid_until' => now()->addDays(15)->toDateString(),
            'subtotal' => 2000,
            'grand_total' => 2360,
            'status' => 'draft',
            'public_token' => 'tok-b-123',
        ]);
    }

    public function test_customer_own_scope_restricts_listing_and_show(): void
    {
        $this->actingAs($this->telecallerA)
            ->get('/customers')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('customers', 1)
                ->where('customers.0.id', $this->customerA->id)
            );

        $this->actingAs($this->telecallerA)
            ->get("/customers/{$this->customerB->id}")
            ->assertStatus(403);
    }

    public function test_quotation_own_scope_restricts_listing_show_and_export(): void
    {
        $this->actingAs($this->telecallerA)
            ->get('/quotations')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('quotations', 1)
                ->where('quotations.0.id', $this->quoteA->id)
            );

        $this->actingAs($this->telecallerA)
            ->get("/quotations/{$this->quoteB->id}")
            ->assertStatus(403);

        $this->actingAs($this->telecallerA)
            ->get("/quotations/{$this->quoteB->id}/pdf")
            ->assertStatus(403);
    }

    public function test_viewer_blocked_from_lead_import_customer_create_and_quotation_create(): void
    {
        $this->actingAs($this->viewer)
            ->get('/leads/import/template')
            ->assertStatus(403);

        $this->actingAs($this->viewer)
            ->post('/customers', ['company_name' => 'X', 'contact_person' => 'Y', 'phone' => '999'])
            ->assertStatus(403);

        $this->actingAs($this->viewer)
            ->get('/quotations/create')
            ->assertStatus(403);
    }

    public function test_telecaller_creating_customer_can_immediately_view_it_under_own_scope(): void
    {
        $this->actingAs($this->telecallerA)
            ->post('/customers', [
                'company_name' => 'Self Created Corp',
                'contact_person' => 'Self Contact',
                'phone' => '9899999999',
            ])
            ->assertStatus(302);

        $created = Customer::where('company_name', 'Self Created Corp')->firstOrFail();
        $this->assertSame($this->telecallerA->id, $created->account_owner_id);

        $this->actingAs($this->telecallerA)
            ->get("/customers/{$created->id}")
            ->assertStatus(200);
    }
}
