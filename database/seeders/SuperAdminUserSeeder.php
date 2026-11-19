<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Employee;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminUserSeeder extends Seeder
{
    /**
     * Seed initial company, super admin user, employee profile, and permissions.
     */
    public function run(): void
    {
        // 1. Create Default Company
        $company = Company::updateOrCreate(
            ['slug' => 'unique-merchandise'],
            [
                'name' => 'Unique Merchandise & Corporate Gifting',
                'trade_name' => 'Unique Mart Enterprise',
                'email' => 'admin@uniquemart.com',
                'phone' => '9876543210',
                'state_code' => '27',
                'status' => 'active',
            ]
        );

        // 2. Fetch Super Admin Role
        $role = Role::where('name', 'super_admin')->first();

        // 3. Create Super Admin User
        $user = User::updateOrCreate(
            ['email' => 'admin@uniquemart.com'],
            [
                'company_id' => $company->id,
                'role_id' => $role->id,
                'name' => 'System Owner (Super Admin)',
                'password' => Hash::make('Password@123'),
                'phone' => '9876543210',
                'status' => 'active',
            ]
        );

        // 4. Create Employee Profile
        Employee::updateOrCreate(
            ['user_id' => $user->id],
            [
                'company_id' => $company->id,
                'department' => 'Executive Management',
                'designation' => 'Managing Director / Owner',
                'joining_date' => now()->toDateString(),
            ]
        );

        // 5. Seed Super Admin Permissions Across All 21 Modules with Company Scope
        $modules = [
            'dashboard', 'leads', 'customers', 'quotations', 'orders',
            'production', 'dispatch', 'payments', 'whatsapp', 'email',
            'marketing', 'analytics', 'categories', 'products', 'masters',
            'users', 'roles', 'settings', 'audits', 'reports', 'inventory',
        ];

        $actions = ['view', 'create', 'update', 'delete', 'export'];

        foreach ($modules as $mod) {
            foreach ($actions as $act) {
                Permission::updateOrCreate(
                    [
                        'role_id' => $role->id,
                        'module' => $mod,
                        'action' => $act,
                    ],
                    [
                        'scope' => 'company',
                    ]
                );
            }
        }
    }
}
