<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed the 12 system roles.
     */
    public function run(): void
    {
        $roles = [
            ['name' => 'super_admin', 'display_name' => 'Super Admin (Owner)'],
            ['name' => 'admin', 'display_name' => 'System Administrator'],
            ['name' => 'sales_manager', 'display_name' => 'Sales Manager'],
            ['name' => 'telecaller', 'display_name' => 'Telecaller / Sales Executive'],
            ['name' => 'sales_executive', 'display_name' => 'Field Sales Executive'],
            ['name' => 'production_manager', 'display_name' => 'Production Manager'],
            ['name' => 'designer', 'display_name' => 'Graphic Designer'],
            ['name' => 'dispatch', 'display_name' => 'Dispatch Executive'],
            ['name' => 'accountant', 'display_name' => 'Accountant'],
            ['name' => 'customer_support', 'display_name' => 'Customer Support'],
            ['name' => 'marketing', 'display_name' => 'Marketing Specialist'],
            ['name' => 'viewer', 'display_name' => 'Read-Only Viewer'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
