<?php

use App\Models\Company;
use App\Models\ProductCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations to seed standardized corporate gifting & apparel categories and subcategories.
     */
    public function up(): void
    {
        $categoryTree = [
            'Corporate Apparel & Uniforms' => [
                'description' => 'Branded promotional apparel, uniforms, and headwear.',
                'children' => [
                    'Collared Polo T-Shirts',
                    'Round Neck Promotional T-Shirts',
                    'Corporate Formal Shirts',
                    'Industrial Workwear & Trousers',
                    'Safety Reflective Jackets',
                    'Embroidered Caps & Headwear',
                ],
            ],
            'Drinkware & Flasks' => [
                'description' => 'Insulated bottles, coffee mugs, and luxury drinkware.',
                'children' => [
                    'Stainless Steel Water Bottles',
                    'Smart LED Temperature Flasks',
                    'Ceramic Coffee Mugs & Sippers',
                    'Pure Copper Drinkware Sets',
                ],
            ],
            'Corporate Bags & Luggage' => [
                'description' => 'Office backpacks, travel duffles, and eco-friendly bags.',
                'children' => [
                    'Executive Laptop Backpacks',
                    'Travel Duffle Bags',
                    'Eco-Friendly Jute & Cotton Totes',
                    'Conference Document Folders',
                ],
            ],
            'Office Stationery & Writing' => [
                'description' => 'Executive diaries, engraved pens, and desktop essentials.',
                'children' => [
                    'Executive Leatherette Diaries',
                    'Metal Engraved Pens & Combos',
                    'Desktop Organizers & Stands',
                ],
            ],
            'Gift Sets & Joining Kits' => [
                'description' => 'Welcome kits for new joiners, festive hampers, and VIP combos.',
                'children' => [
                    'New Hire Employee Joining Kits',
                    'Festive & Diwali Gift Hampers',
                    'Executive VIP Tech Gifting Combos',
                ],
            ],
        ];

        $companies = Company::all();

        foreach ($companies as $company) {
            $sortOrder = 1;

            foreach ($categoryTree as $parentName => $data) {
                $parentSlug = Str::slug($parentName);

                $parent = ProductCategory::firstOrCreate(
                    [
                        'company_id' => $company->id,
                        'name' => $parentName,
                    ],
                    [
                        'slug' => $parentSlug,
                        'description' => $data['description'],
                        'parent_id' => null,
                        'sort_order' => $sortOrder++,
                        'is_active' => true,
                    ]
                );

                $childSort = 1;
                foreach ($data['children'] as $childName) {
                    $childSlug = Str::slug($childName);

                    ProductCategory::firstOrCreate(
                        [
                            'company_id' => $company->id,
                            'name' => $childName,
                        ],
                        [
                            'slug' => $childSlug,
                            'description' => "Subcategory under {$parentName}",
                            'parent_id' => $parent->id,
                            'sort_order' => $childSort++,
                            'is_active' => true,
                        ]
                    );
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No destructive reversal of operational categories
    }
};
