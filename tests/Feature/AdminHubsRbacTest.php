<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Lead;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminHubsRbacTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $accountant;
    protected User $telecallerA;
    protected User $telecallerB;
    protected User $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $this->company = Company::create([
            'name' => 'Unique World Hubs RBAC',
            'slug' => 'unique-world-hubs-rbac',
            'trade_name' => 'Unique World',
            'email' => 'hubs@rbac.test',
            'phone' => '9876543210',
            'country' => 'India',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'state_code' => '27',
        ]);

        $accountantRole = Role::where('name', 'accountant')->firstOrFail();
        $teleRole = Role::where('name', 'telecaller')->firstOrFail();
        $viewerRole = Role::where('name', 'viewer')->firstOrFail();

        $this->accountant = User::create([
            'company_id' => $this->company->id,
            'role_id' => $accountantRole->id,
            'name' => 'Accountant',
            'email' => 'acc@hubs.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->telecallerA = User::create([
            'company_id' => $this->company->id,
            'role_id' => $teleRole->id,
            'name' => 'Tele A',
            'email' => 'telea@hubs.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->telecallerB = User::create([
            'company_id' => $this->company->id,
            'role_id' => $teleRole->id,
            'name' => 'Tele B',
            'email' => 'teleb@hubs.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->viewer = User::create([
            'company_id' => $this->company->id,
            'role_id' => $viewerRole->id,
            'name' => 'Viewer',
            'email' => 'viewer@hubs.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $sourceId = DB::table('masters_lead_sources')->insertGetId([
            'company_id' => $this->company->id,
            'name' => 'Website',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $statusId = DB::table('masters_lead_statuses')->insertGetId([
            'company_id' => $this->company->id,
            'name' => 'New',
            'sort_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Lead::create([
            'company_id' => $this->company->id,
            'lead_code' => 'LD-SRCH-001',
            'contact_name' => 'SearchAlpha',
            'phone' => '9811111111',
            'source_id' => $sourceId,
            'status_id' => $statusId,
            'owner_id' => $this->telecallerA->id,
            'estimated_value' => 5000,
        ]);

        Lead::create([
            'company_id' => $this->company->id,
            'lead_code' => 'LD-SRCH-002',
            'contact_name' => 'SearchBeta',
            'phone' => '9822222222',
            'source_id' => $sourceId,
            'status_id' => $statusId,
            'owner_id' => $this->telecallerB->id,
            'estimated_value' => 6000,
        ]);
    }

    public function test_admin_hubs_block_unauthorized_roles_and_allow_permitted_roles(): void
    {
        $this->actingAs($this->accountant)->get('/reports')->assertStatus(200);
        $this->actingAs($this->telecallerA)->get('/reports')->assertStatus(403);

        $this->actingAs($this->viewer)->get('/masters')->assertStatus(403);
        $this->actingAs($this->viewer)->get('/team/users')->assertStatus(403);
        $this->actingAs($this->viewer)->get('/settings/company')->assertStatus(403);
        $this->actingAs($this->viewer)->get('/admin/audit-logs')->assertStatus(403);
    }

    public function test_global_search_respects_own_owner_scope(): void
    {
        $response = $this->actingAs($this->telecallerA)->getJson('/search?q=Search');
        $response->assertStatus(200);

        $titles = collect($response->json('results'))->pluck('title')->all();
        $this->assertContains('SearchAlpha', $titles);
        $this->assertNotContains('SearchBeta', $titles);
    }
}
