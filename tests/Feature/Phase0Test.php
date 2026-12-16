<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Lead;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase0Test extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create([
            'name' => 'Unique Merchandise',
            'slug' => 'unique-merchandise',
            'email' => 'admin@uniquemart.com',
            'phone' => '9876543210',
            'status' => 'active',
        ]);

        // 1. Seed Roles & Master Data
        $this->seed(RoleSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $role = Role::where('name', 'super_admin')->first();

        $this->user = User::create([
            'company_id' => $this->company->id,
            'role_id' => $role->id,
            'name' => 'Super Admin User',
            'email' => 'admin@uniquemart.com',
            'password' => bcrypt('Password@123'),
            'status' => 'active',
        ]);
    }

    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_user_can_login_with_correct_credentials(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@uniquemart.com',
            'password' => 'Password@123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_authenticated_user_can_access_all_phase_0_screens(): void
    {
        $this->actingAs($this->user);

        // Dashboard
        $this->get('/dashboard')->assertStatus(200);

        // Team Directory
        $this->get('/team/users')->assertStatus(200);

        // Role Matrix
        $this->get('/team/roles')->assertStatus(200);

        // Master Data
        $this->get('/masters')->assertStatus(200);

        // System Settings Engine
        $this->get('/settings/company')->assertStatus(200);
    }

    public function test_authenticated_user_can_view_lead_details_via_route_model_binding(): void
    {
        $this->actingAs($this->user);

        $statusId = DB::table('masters_lead_statuses')
            ->where('company_id', $this->company->id)
            ->value('id');

        $sourceId = DB::table('masters_lead_sources')
            ->where('company_id', $this->company->id)
            ->value('id');

        $lead = Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->user->id,
            'source_id' => $sourceId,
            'status_id' => $statusId,
            'lead_code' => 'LD/26-27/0001',
            'contact_name' => 'Tata Motors Procurement',
            'company_name' => 'Tata Motors Ltd',
            'phone' => '9876543210',
            'email' => 'tata@motors.com',
            'priority' => 'high',
            'estimated_value' => 250000.00,
        ]);

        $response = $this->get('/leads/'.$lead->id);
        $response->assertStatus(200);
    }

    public function test_cross_company_lead_access_is_blocked(): void
    {
        $otherCompany = Company::create([
            'name' => 'Other Corp',
            'slug' => 'other-corp',
            'email' => 'admin@other.com',
            'phone' => '9123456780',
            'status' => 'active',
        ]);

        $statusId = DB::table('masters_lead_statuses')
            ->where('company_id', $this->company->id)
            ->value('id');

        $sourceId = DB::table('masters_lead_sources')
            ->where('company_id', $this->company->id)
            ->value('id');

        $foreignLead = Lead::create([
            'company_id' => $otherCompany->id,
            'owner_id' => $this->user->id,
            'source_id' => $sourceId,
            'status_id' => $statusId,
            'lead_code' => 'LD/26-27/9999',
            'contact_name' => 'Foreign Corp Buyer',
            'phone' => '9999999999',
        ]);

        // Current user belongs to $this->company, accessing foreign lead must be blocked with 404 due to TenancyScope
        $this->actingAs($this->user);
        $response = $this->get('/leads/'.$foreignLead->id);
        $response->assertStatus(404);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->user->update(['status' => 'inactive']);

        $response = $this->post('/login', [
            'email' => 'admin@uniquemart.com',
            'password' => 'Password@123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_cross_company_reporting_manager_is_rejected(): void
    {
        $otherCompany = Company::create([
            'name' => 'Foreign Corp',
            'slug' => 'foreign-corp',
            'email' => 'admin@foreign.com',
            'phone' => '9000000001',
            'status' => 'active',
        ]);

        $role = Role::where('name', 'sales_executive')->first() ?? Role::first();

        $foreignManager = User::create([
            'company_id' => $otherCompany->id,
            'role_id' => $role->id,
            'name' => 'Foreign Manager',
            'email' => 'mgr@foreign.com',
            'password' => bcrypt('Password@123'),
            'status' => 'active',
        ]);

        $this->actingAs($this->user);

        $response = $this->post('/team/users', [
            'name' => 'New Local Rep',
            'email' => 'localrep@uniquemart.com',
            'role_id' => $role->id,
            'reporting_manager_id' => $foreignManager->id,
        ]);

        $response->assertSessionHasErrors('reporting_manager_id');
    }

    public function test_company_settings_validation_rejects_invalid_hex_and_email(): void
    {
        $this->actingAs($this->user);

        $response = $this->post('/settings/company', [
            'email' => 'not-an-email',
            'theme_primary_color' => 'invalid-color',
        ]);

        $response->assertSessionHasErrors(['email', 'theme_primary_color']);
    }

    public function test_master_models_enforce_tenancy_scope(): void
    {
        $otherCompany = Company::create([
            'name' => 'Other Master Corp',
            'slug' => 'other-master-corp',
            'email' => 'admin@othermaster.com',
            'phone' => '9000000002',
            'status' => 'active',
        ]);

        \App\Models\Fabric::create([
            'company_id' => $otherCompany->id,
            'name' => 'Foreign Silk',
            'is_active' => true,
        ]);

        $this->actingAs($this->user);

        $this->assertNull(\App\Models\Fabric::where('name', 'Foreign Silk')->first());
    }
}
