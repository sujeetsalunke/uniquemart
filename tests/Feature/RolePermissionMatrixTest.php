<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\PermissionService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RolePermissionMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $superAdmin;
    protected User $admin;
    protected User $telecaller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $this->company = Company::create([
            'name' => 'Unique World RBAC Test',
            'slug' => 'unique-world-rbac-test',
            'trade_name' => 'Unique World',
            'email' => 'info@rbac.test',
            'phone' => '9876543210',
            'country' => 'India',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'state_code' => '27',
        ]);

        $superAdminRole = Role::where('name', 'super_admin')->firstOrFail();
        $adminRole = Role::where('name', 'admin')->firstOrFail();
        $telecallerRole = Role::where('name', 'telecaller')->firstOrFail();

        $this->superAdmin = User::create([
            'company_id' => $this->company->id,
            'role_id' => $superAdminRole->id,
            'name' => 'Owner User',
            'email' => 'owner@rbac.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->admin = User::create([
            'company_id' => $this->company->id,
            'role_id' => $adminRole->id,
            'name' => 'Admin User',
            'email' => 'admin@rbac.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->telecaller = User::create([
            'company_id' => $this->company->id,
            'role_id' => $telecallerRole->id,
            'name' => 'Telecaller User',
            'email' => 'tele@rbac.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
    }

    public function test_role_permission_seeder_populates_all_12_roles_idempotently(): void
    {
        $this->assertSame(12, Role::count());
        $perRole = count(app(PermissionService::class)->getAllModules()) * count(config('permissions.actions'));
        $this->assertSame(12 * $perRole, Permission::count());

        // Re-run to verify idempotency
        $this->seed(RolePermissionSeeder::class);
        $this->assertSame(12 * $perRole, Permission::count());

        $telecallerRole = Role::where('name', 'telecaller')->firstOrFail();
        $leadView = Permission::where('role_id', $telecallerRole->id)
            ->where('module', 'leads')
            ->where('action', 'view')
            ->first();

        $this->assertNotNull($leadView);
        $this->assertSame('own', $leadView->scope);
    }

    public function test_non_admin_cannot_access_or_modify_role_matrix(): void
    {
        $telecallerRole = Role::where('name', 'telecaller')->firstOrFail();

        $this->actingAs($this->telecaller)
            ->get('/team/roles')
            ->assertStatus(403);

        $this->actingAs($this->telecaller)
            ->put("/team/roles/{$telecallerRole->id}/permissions", [
                'permissions' => [
                    ['module' => 'leads', 'action' => 'view', 'scope' => 'company'],
                ],
            ])
            ->assertStatus(403);

        $this->actingAs($this->telecaller)
            ->post("/team/roles/{$telecallerRole->id}/reset-defaults")
            ->assertStatus(403);
    }

    public function test_super_admin_permissions_are_locked_against_modification_and_reset(): void
    {
        $superAdminRole = Role::where('name', 'super_admin')->firstOrFail();

        $this->actingAs($this->admin)
            ->put("/team/roles/{$superAdminRole->id}/permissions", [
                'permissions' => [
                    ['module' => 'leads', 'action' => 'view', 'scope' => 'none'],
                ],
            ])
            ->assertStatus(403);

        $this->actingAs($this->admin)
            ->post("/team/roles/{$superAdminRole->id}/reset-defaults")
            ->assertStatus(403);
    }

    public function test_admin_cannot_lock_themselves_out_of_roles_management(): void
    {
        $adminRole = Role::where('name', 'admin')->firstOrFail();

        $this->actingAs($this->admin)
            ->from('/team/roles')
            ->put("/team/roles/{$adminRole->id}/permissions", [
                'permissions' => [
                    ['module' => 'roles', 'action' => 'view', 'scope' => 'none'],
                    ['module' => 'roles', 'action' => 'update', 'scope' => 'none'],
                ],
            ])
            ->assertSessionHasErrors('permissions');
    }

    public function test_admin_can_update_and_reset_standard_role_permissions(): void
    {
        $viewerRole = Role::where('name', 'viewer')->firstOrFail();

        $this->actingAs($this->admin)
            ->from('/team/roles')
            ->put("/team/roles/{$viewerRole->id}/permissions", [
                'permissions' => [
                    ['module' => 'leads', 'action' => 'create', 'scope' => 'own'],
                    ['module' => 'leads', 'action' => 'export', 'scope' => 'company'],
                ],
            ])
            ->assertRedirect('/team/roles')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('permissions', [
            'role_id' => $viewerRole->id,
            'module' => 'leads',
            'action' => 'create',
            'scope' => 'own',
        ]);

        $this->actingAs($this->admin)
            ->from('/team/roles')
            ->post("/team/roles/{$viewerRole->id}/reset-defaults")
            ->assertRedirect('/team/roles')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('permissions', [
            'role_id' => $viewerRole->id,
            'module' => 'leads',
            'action' => 'create',
            'scope' => 'none',
        ]);
    }

    public function test_permission_service_resolves_scopes_and_map_accurately(): void
    {
        $service = app(PermissionService::class);

        $this->assertSame('company', $service->getScope($this->superAdmin, 'leads', 'delete'));
        $this->assertTrue($service->hasPermission($this->superAdmin, 'roles', 'update'));

        $this->assertSame('own', $service->getScope($this->telecaller, 'leads', 'view'));
        $this->assertTrue($service->hasPermission($this->telecaller, 'leads', 'view'));
        $this->assertFalse($service->hasPermission($this->telecaller, 'roles', 'update'));

        $map = $service->getPermissionsMap($this->telecaller);
        $this->assertSame('own', $map['leads']['view']);
        $this->assertSame('none', $map['roles']['update']);
    }
}
