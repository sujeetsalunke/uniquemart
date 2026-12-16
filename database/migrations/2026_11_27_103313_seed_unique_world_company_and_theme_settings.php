<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Update company brand name to Unique World
        DB::table('companies')->update([
            'name' => 'Unique World',
            'trade_name' => 'Unique World Merchandise & Corporate Gifting',
            'email' => 'sales@uniqueworld.com',
            'website' => 'https://uniqueworld.com',
        ]);

        // 2. Seed Unique World Brand Colors for all companies
        $companies = DB::table('companies')->get();
        foreach ($companies as $comp) {
            $themeData = [
                'theme_preset' => 'unique_royal_blue',
                'theme_primary_color' => '#0284C7',
                'theme_secondary_color' => '#0F172A',
                'theme_accent_color' => '#DC2626',
                'theme_success_color' => '#16A34A',
                'theme_warning_color' => '#F59E0B',
            ];

            foreach ($themeData as $key => $val) {
                DB::table('settings')->updateOrInsert(
                    ['company_id' => $comp->id, 'key' => $key],
                    [
                        'group' => 'theme',
                        'value' => $val,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        DB::table('settings')->where('group', 'theme')->delete();
    }
};
