<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database in correct dependency order.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SuperAdminUserSeeder::class,
            RolePermissionSeeder::class,
            MasterDataSeeder::class,
            UnifiedMasterDataSeeder::class,
            WebsiteContentSeeder::class,
        ]);

        if (app()->environment(['local', 'testing'])) {
            $this->call([
                Phase1SampleDataSeeder::class,
                Phase2SampleDataSeeder::class,
            ]);
        }
    }
}
