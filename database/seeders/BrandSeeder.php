<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Company;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $companyId = Company::query()->value('id') ?? 1;

        $brands = [
            'Unique World',
            'Milton',
            'Cello',
            'Borosil',
            'Wildcraft',
            'American Tourister',
            'Samsonite',
            'boAt',
            'Portronics',
            'JBL',
            'Noise',
            'Parker',
            'Cross',
            'Titan',
            'Victorinox',
        ];

        foreach ($brands as $index => $name) {
            Brand::withoutGlobalScopes()->updateOrCreate(
                [
                    'company_id' => $companyId,
                    'slug' => Str::slug($name),
                ],
                [
                    'name' => $name,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );
        }
    }
}
