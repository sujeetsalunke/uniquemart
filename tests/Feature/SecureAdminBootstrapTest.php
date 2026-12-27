<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Notifications\CompanyResetPassword;
use Database\Seeders\ProductionBootstrapSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SecureAdminBootstrapTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_bootstrap_seeds_no_admin_or_demo_business_records(): void
    {
        $this->seed(ProductionBootstrapSeeder::class);

        $this->assertDatabaseHas('companies', ['slug' => 'unique-merchandise']);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('leads', 0);
        $this->assertDatabaseCount('quotations', 0);
    }

    public function test_initial_admin_is_created_only_with_an_interactive_strong_password(): void
    {
        $this->seed(ProductionBootstrapSeeder::class);

        $this->artisan('crm:create-admin')
            ->expectsQuestion('Super Admin full name', 'Unique World Owner')
            ->expectsQuestion('Super Admin email address', 'owner@example.test')
            ->expectsQuestion('Choose a password (14+ characters, mixed case, number, symbol)', 'SecureOwner!Password2026')
            ->expectsQuestion('Confirm password', 'SecureOwner!Password2026')
            ->expectsOutputToContain('Super Admin account created for owner@example.test.')
            ->assertExitCode(0);

        $owner = User::where('email', 'owner@example.test')->firstOrFail();
        $this->assertSame('super_admin', $owner->role->name);
        $this->assertTrue(Hash::check('SecureOwner!Password2026', $owner->password));
    }

    public function test_team_account_creation_sends_a_password_setup_link_instead_of_a_shared_password(): void
    {
        Notification::fake();
        [$company, $admin] = $this->createSuperAdmin();
        $role = Role::where('name', 'telecaller')->firstOrFail();

        $this->actingAs($admin)->from('/team/users')->post('/team/users', [
            'name' => 'New Team Member',
            'email' => 'member@example.test',
            'role_id' => $role->id,
            'phone' => '8000000000',
        ])->assertRedirect('/team/users')->assertSessionHas('success');

        $member = User::where('email', 'member@example.test')->firstOrFail();
        $this->assertSame($company->id, $member->company_id);
        Notification::assertSentTo($member, CompanyResetPassword::class, fn ($notification) => $notification->setup === true);
    }

    public function test_team_password_reset_sends_a_reset_link_without_replacing_the_password(): void
    {
        Notification::fake();
        [, $admin] = $this->createSuperAdmin();
        $role = Role::where('name', 'telecaller')->firstOrFail();
        $member = User::create([
            'company_id' => $admin->company_id,
            'role_id' => $role->id,
            'name' => 'Existing Member',
            'email' => 'existing@example.test',
            'password' => Hash::make('ExistingStrong!Password2026'),
            'status' => 'active',
        ]);
        $oldHash = $member->password;

        $this->actingAs($admin)->from('/team/users')
            ->post("/team/users/{$member->id}/reset-password")
            ->assertRedirect('/team/users')
            ->assertSessionHas('success');

        $this->assertSame($oldHash, $member->fresh()->password);
        Notification::assertSentTo($member, CompanyResetPassword::class, fn ($notification) => $notification->setup === false);
    }

    private function createSuperAdmin(): array
    {
        $this->seed(ProductionBootstrapSeeder::class);
        $company = \App\Models\Company::where('slug', 'unique-merchandise')->firstOrFail();
        $role = Role::where('name', 'super_admin')->firstOrFail();
        $admin = User::create([
            'company_id' => $company->id,
            'role_id' => $role->id,
            'name' => 'Test Owner',
            'email' => 'admin@example.test',
            'password' => Hash::make('TestOwner!Password2026'),
            'status' => 'active',
        ]);

        return [$company, $admin];
    }
}
