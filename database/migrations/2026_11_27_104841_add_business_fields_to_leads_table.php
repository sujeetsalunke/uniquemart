<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations to add missing client SRS business fields and 12 pipeline stages.
     */
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('designation', 128)->nullable()->after('contact_name');
            $table->string('alternate_phone', 32)->nullable()->after('phone');
            $table->string('gst_number', 15)->nullable()->after('email');
            $table->text('address')->nullable()->after('state_code');
            $table->string('pincode', 10)->nullable()->after('address');
            $table->string('industry', 64)->default('Others')->after('pincode');
            $table->string('product_category_inquiry', 128)->nullable()->after('industry');
            $table->unsignedInteger('moq')->default(1)->after('product_category_inquiry');
            $table->boolean('is_existing_customer')->default(false)->after('moq');
            $table->enum('lead_priority', ['hot', 'warm', 'cold'])->default('warm')->after('is_existing_customer');
        });

        // Seed 12 SRS Lead Statuses for existing companies
        $companies = DB::table('companies')->pluck('id');
        $srsStatuses = [
            ['name' => 'New', 'sort_order' => 1, 'is_won' => false, 'is_lost' => false],
            ['name' => 'Contacted', 'sort_order' => 2, 'is_won' => false, 'is_lost' => false],
            ['name' => 'Interested', 'sort_order' => 3, 'is_won' => false, 'is_lost' => false],
            ['name' => 'Sample Sent', 'sort_order' => 4, 'is_won' => false, 'is_lost' => false],
            ['name' => 'Meeting Scheduled', 'sort_order' => 5, 'is_won' => false, 'is_lost' => false],
            ['name' => 'Quotation Sent', 'sort_order' => 6, 'is_won' => false, 'is_lost' => false],
            ['name' => 'Negotiation', 'sort_order' => 7, 'is_won' => false, 'is_lost' => false],
            ['name' => 'Won', 'sort_order' => 8, 'is_won' => true, 'is_lost' => false],
            ['name' => 'Lost', 'sort_order' => 9, 'is_won' => false, 'is_lost' => true],
            ['name' => 'Not Interested', 'sort_order' => 10, 'is_won' => false, 'is_lost' => true],
            ['name' => 'Future Follow-up', 'sort_order' => 11, 'is_won' => false, 'is_lost' => false],
            ['name' => 'Hold', 'sort_order' => 12, 'is_won' => false, 'is_lost' => false],
        ];

        $srsSources = [
            'IndiaMART', 'Justdial', 'Google Business', 'Website',
            'WhatsApp', 'Instagram', 'Facebook', 'Reference',
            'Direct Call', 'Walk-in', 'Exhibition', 'Email'
        ];

        foreach ($companies as $companyId) {
            foreach ($srsStatuses as $st) {
                DB::table('masters_lead_statuses')->updateOrInsert(
                    ['company_id' => $companyId, 'name' => $st['name']],
                    [
                        'sort_order' => $st['sort_order'],
                        'is_won' => $st['is_won'],
                        'is_lost' => $st['is_lost'],
                        'updated_at' => now(),
                    ]
                );
            }

            foreach ($srsSources as $src) {
                DB::table('masters_lead_sources')->updateOrInsert(
                    ['company_id' => $companyId, 'name' => $src],
                    [
                        'is_active' => true,
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn([
                'designation',
                'alternate_phone',
                'gst_number',
                'address',
                'pincode',
                'industry',
                'product_category_inquiry',
                'moq',
                'is_existing_customer',
                'lead_priority',
            ]);
        });
    }
};
