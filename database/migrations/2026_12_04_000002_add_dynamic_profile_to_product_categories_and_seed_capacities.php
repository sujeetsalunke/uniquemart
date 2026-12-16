<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_categories', function (Blueprint $table) {
            $table->string('default_uom', 16)->default('PCS')->after('description');
            $table->boolean('show_fabric_spec')->default(false)->after('default_uom');
            $table->string('variant_dimension_label', 64)->nullable()->default('Size / Spec')->after('show_fabric_spec');
            $table->string('default_hsn_code', 16)->nullable()->after('variant_dimension_label');
            $table->decimal('default_gst_rate', 5, 2)->nullable()->after('default_hsn_code');
            $table->boolean('is_kit')->default(false)->after('default_gst_rate');
        });

        // Update category profiles for seeded corporate gifting groups
        $profiles = [
            'apparel' => ['default_uom' => 'PCS', 'show_fabric_spec' => true, 'variant_dimension_label' => 'Size', 'default_hsn_code' => '6105', 'default_gst_rate' => 12.00, 'is_kit' => false],
            'uniform' => ['default_uom' => 'PCS', 'show_fabric_spec' => true, 'variant_dimension_label' => 'Size', 'default_hsn_code' => '6105', 'default_gst_rate' => 12.00, 'is_kit' => false],
            'drinkware' => ['default_uom' => 'PCS', 'show_fabric_spec' => false, 'variant_dimension_label' => 'Capacity', 'default_hsn_code' => '9617', 'default_gst_rate' => 18.00, 'is_kit' => false],
            'bag' => ['default_uom' => 'PCS', 'show_fabric_spec' => true, 'variant_dimension_label' => 'Dimension / Size', 'default_hsn_code' => '4202', 'default_gst_rate' => 18.00, 'is_kit' => false],
            'stationery' => ['default_uom' => 'PCS', 'show_fabric_spec' => false, 'variant_dimension_label' => 'Format / Size', 'default_hsn_code' => '4820', 'default_gst_rate' => 18.00, 'is_kit' => false],
            'gift' => ['default_uom' => 'SET', 'show_fabric_spec' => false, 'variant_dimension_label' => null, 'default_hsn_code' => '9608', 'default_gst_rate' => 18.00, 'is_kit' => true],
        ];

        $categories = DB::table('product_categories')->get();
        foreach ($categories as $cat) {
            $nameLower = strtolower($cat->name);
            foreach ($profiles as $keyword => $profile) {
                if (str_contains($nameLower, $keyword)) {
                    DB::table('product_categories')->where('id', $cat->id)->update($profile);
                    break;
                }
            }
        }

        // Convert masters_sizes.category_type from restrictive enum to flexible string(32)
        Schema::table('masters_sizes', function (Blueprint $table) {
            $table->string('category_type', 32)->default('apparel_adult')->change();
        });

        // Seed non-apparel capacities & dimensions for every company
        $nonApparelSizes = [
            ['category_type' => 'capacity', 'code' => '350ML', 'name' => '350 ml', 'sort_order' => 20],
            ['category_type' => 'capacity', 'code' => '500ML', 'name' => '500 ml', 'sort_order' => 21],
            ['category_type' => 'capacity', 'code' => '750ML', 'name' => '750 ml', 'sort_order' => 22],
            ['category_type' => 'capacity', 'code' => '1000ML', 'name' => '1 Litre (1000 ml)', 'sort_order' => 23],
            ['category_type' => 'dimension', 'code' => 'A5', 'name' => 'A5 Format', 'sort_order' => 30],
            ['category_type' => 'dimension', 'code' => 'A4', 'name' => 'A4 Format', 'sort_order' => 31],
            ['category_type' => 'dimension', 'code' => '14IN', 'name' => '14 Inch', 'sort_order' => 32],
            ['category_type' => 'dimension', 'code' => '15.6IN', 'name' => '15.6 Inch', 'sort_order' => 33],
            ['category_type' => 'free_size', 'code' => 'STD', 'name' => 'Standard', 'sort_order' => 40],
        ];

        $companyIds = DB::table('companies')->pluck('id');
        foreach ($companyIds as $companyId) {
            foreach ($nonApparelSizes as $row) {
                DB::table('masters_sizes')->updateOrInsert(
                    [
                        'company_id' => $companyId,
                        'category_type' => $row['category_type'],
                        'code' => $row['code'],
                    ],
                    [
                        'name' => $row['name'],
                        'sort_order' => $row['sort_order'],
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        Schema::table('product_categories', function (Blueprint $table) {
            $table->dropColumn([
                'default_uom',
                'show_fabric_spec',
                'variant_dimension_label',
                'default_hsn_code',
                'default_gst_rate',
                'is_kit',
            ]);
        });
    }
};
