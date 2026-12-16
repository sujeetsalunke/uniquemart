<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ProductionBootstrapSeeder extends Seeder
{
    /**
     * Seed only production-safe roles, company, permissions, and lookup masters.
     * The initial Super Admin must be created separately with crm:create-admin.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SuperAdminUserSeeder::class,
            RolePermissionSeeder::class,
            MasterDataSeeder::class,
            UnifiedMasterDataSeeder::class,
        ]);
    }
}
