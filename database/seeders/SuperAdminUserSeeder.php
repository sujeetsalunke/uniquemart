<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;

class SuperAdminUserSeeder extends Seeder
{
    /**
     * Seed the initial company. Create the first administrator with crm:create-admin.
     */
    public function run(): void
    {
        // 1. Create Default Company
        Company::firstOrCreate(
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

        // No user or password is seeded. Bootstrap the first owner interactively.
    }
}
