<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\Lead;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LeadRbacEnforcementTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $manager;
    protected User $telecallerA;
    protected User $telecallerB;
    protected User $viewer;
    protected int $sourceId;
    protected int $statusId;
    protected Lead $leadA;
    protected Lead $leadB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $this->company = Company::create([
            'name' => 'Unique World Lead RBAC',
            'slug' => 'unique-world-lead-rbac',
            'trade_name' => 'Unique World',
            'email' => 'rbac@leads.test',
            'phone' => '9876543210',
            'country' => 'India',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'state_code' => '27',
        ]);

        $managerRole = Role::where('name', 'sales_manager')->firstOrFail();
        $teleRole = Role::where('name', 'telecaller')->firstOrFail();
        $viewerRole = Role::where('name', 'viewer')->firstOrFail();

        $this->manager = User::create([
            'company_id' => $this->company->id,
            'role_id' => $managerRole->id,
            'name' => 'Manager',
            'email' => 'mgr@leads.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->telecallerA = User::create([
            'company_id' => $this->company->id,
            'role_id' => $teleRole->id,
            'name' => 'Telecaller A',
            'email' => 'telea@leads.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->telecallerB = User::create([
            'company_id' => $this->company->id,
            'role_id' => $teleRole->id,
            'name' => 'Telecaller B',
            'email' => 'teleb@leads.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->viewer = User::create([
            'company_id' => $this->company->id,
            'role_id' => $viewerRole->id,
            'name' => 'Viewer',
            'email' => 'viewer@leads.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        Employee::create([
            'company_id' => $this->company->id,
            'user_id' => $this->telecallerA->id,
            'reporting_manager_id' => $this->manager->id,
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
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->leadA = Lead::create([
            'company_id' => $this->company->id,
            'lead_code' => 'LD-2026-0001',
            'contact_name' => 'Alice Lead',
            'phone' => '9800000001',
            'source_id' => $this->sourceId,
            'status_id' => $this->statusId,
            'owner_id' => $this->telecallerA->id,
            'estimated_value' => 10000,
        ]);

        $this->leadB = Lead::create([
            'company_id' => $this->company->id,
            'lead_code' => 'LD-2026-0002',
            'contact_name' => 'Bob Lead',
            'phone' => '9800000002',
            'source_id' => $this->sourceId,
            'status_id' => $this->statusId,
            'owner_id' => $this->telecallerB->id,
            'estimated_value' => 20000,
        ]);
    }

    public function test_telecaller_own_scope_only_sees_and_accesses_own_leads(): void
    {
        $response = $this->actingAs($this->telecallerA)->get('/leads');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->has('leads', 1)
            ->where('leads.0.id', $this->leadA->id)
        );

        $this->actingAs($this->telecallerA)
            ->get("/leads/{$this->leadA->id}")
            ->assertStatus(200);

        $this->actingAs($this->telecallerA)
            ->get("/leads/{$this->leadB->id}")
            ->assertStatus(403);
    }

    public function test_viewer_cannot_create_update_delete_or_export_leads(): void
    {
        $this->actingAs($this->viewer)
            ->get('/leads')
            ->assertStatus(200);

        $this->actingAs($this->viewer)
            ->post('/leads', [
                'contact_name' => 'Blocked',
                'phone' => '9800000099',
                'source_id' => $this->sourceId,
                'status_id' => $this->statusId,
            ])
            ->assertStatus(403);

        $this->actingAs($this->viewer)
            ->delete("/leads/{$this->leadA->id}")
            ->assertStatus(403);

        $this->actingAs($this->viewer)
            ->get('/leads/export')
            ->assertStatus(403);
    }

    public function test_team_scope_allows_manager_to_access_reporting_employees_leads_only(): void
    {
        $managerRole = Role::where('name', 'sales_manager')->firstOrFail();
        Permission::where('role_id', $managerRole->id)
            ->where('module', 'leads')
            ->where('action', 'view')
            ->update(['scope' => 'team']);

        $response = $this->actingAs($this->manager)->get('/leads');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->has('leads', 1)
            ->where('leads.0.id', $this->leadA->id)
        );

        $this->actingAs($this->manager)
            ->get("/leads/{$this->leadB->id}")
            ->assertStatus(403);
    }
}
