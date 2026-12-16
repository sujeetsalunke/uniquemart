<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for the 8 Pillars of Master Data.
     */
    public function up(): void
    {
        // Drop partial tables if previously created before index name fix
        Schema::dropIfExists('masters_terms_presets');
        Schema::dropIfExists('masters_whatsapp_templates');
        Schema::dropIfExists('masters_bank_accounts');
        Schema::dropIfExists('masters_tax_slabs');
        Schema::dropIfExists('masters_packaging_types');
        Schema::dropIfExists('masters_warehouses');
        Schema::dropIfExists('masters_vendors');
        Schema::dropIfExists('masters_sample_statuses');
        Schema::dropIfExists('masters_production_stages');
        Schema::dropIfExists('masters_print_positions');
        Schema::dropIfExists('masters_uoms');
        Schema::dropIfExists('masters_colors');
        Schema::dropIfExists('masters_sizes');
        Schema::dropIfExists('masters_fabrics');
        Schema::dropIfExists('masters_industries');

        // 1. Industries Master
        Schema::create('masters_industries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 128);
            $table->string('slug', 128);
            $table->string('icon', 64)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'slug']);
            $table->index(['company_id', 'is_active', 'sort_order'], 'idx_mind_comp_act_sort');
        });

        // 2. Fabrics Master
        Schema::create('masters_fabrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 128);
            $table->string('gsm', 32)->nullable();
            $table->string('composition', 191)->nullable();
            $table->string('suitable_for', 191)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'name']);
            $table->index(['company_id', 'is_active'], 'idx_mfab_comp_act');
        });

        // 3. Sizes Master
        Schema::create('masters_sizes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->enum('category_type', ['apparel_adult', 'apparel_kids', 'footwear', 'free_size'])->default('apparel_adult');
            $table->string('code', 16);
            $table->string('name', 64);
            $table->decimal('chest_size_inches', 4, 1)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'category_type', 'code'], 'uk_msiz_comp_type_code');
            $table->index(['company_id', 'category_type', 'sort_order'], 'idx_msiz_comp_type_sort');
        });

        // 4. Colors Master
        Schema::create('masters_colors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 64);
            $table->string('hex_code', 10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'name']);
            $table->index(['company_id', 'is_active'], 'idx_mcol_comp_act');
        });

        // 5. Units of Measurement (UOM) Master
        Schema::create('masters_uoms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('code', 16);
            $table->string('name', 64);
            $table->boolean('is_fractional')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'code']);
            $table->index(['company_id', 'is_active'], 'idx_muom_comp_act');
        });

        // 6. Print / Customization Positions Master
        Schema::create('masters_print_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->enum('applicable_category', ['apparel', 'drinkware', 'bags', 'stationery', 'all'])->default('apparel');
            $table->string('name', 128);
            $table->string('code', 32);
            $table->decimal('max_print_width_cm', 5, 2)->nullable();
            $table->decimal('max_print_height_cm', 5, 2)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'code']);
            $table->index(['company_id', 'applicable_category', 'is_active'], 'idx_mpp_comp_cat_act');
        });

        // 7. Manufacturing Production Stages Master
        Schema::create('masters_production_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('stage_code', 32);
            $table->string('name', 128);
            $table->integer('sort_order')->default(0);
            $table->string('color_tag', 20)->default('sky');
            $table->boolean('is_mandatory')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'stage_code']);
            $table->index(['company_id', 'sort_order'], 'idx_mps_comp_sort');
        });

        // 8. Sample Tracking Lifecycle Statuses Master
        Schema::create('masters_sample_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 128);
            $table->integer('sort_order')->default(0);
            $table->string('color_tag', 20)->default('slate');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'name']);
            $table->index(['company_id', 'sort_order'], 'idx_mss_comp_sort');
        });

        // 9. Vendors & Job-Workers Master
        Schema::create('masters_vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('vendor_code', 32);
            $table->string('name', 191);
            $table->enum('service_type', [
                'screen_printing',
                'embroidery',
                'fabric_supplier',
                'readymade_blanks',
                'bag_manufacturing',
                'packaging_supplier',
                'laser_engraving',
                'other',
            ])->default('other');
            $table->string('contact_person', 128)->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('email', 191)->nullable();
            $table->string('gstin', 15)->nullable();
            $table->string('city', 100)->nullable();
            $table->text('address')->nullable();
            $table->integer('payment_terms_days')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'vendor_code']);
            $table->index(['company_id', 'service_type', 'is_active'], 'idx_mvend_comp_type_act');
        });

        // 10. Warehouse Locations Master
        Schema::create('masters_warehouses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 128);
            $table->string('code', 32);
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'code']);
            $table->index(['company_id', 'is_active'], 'idx_mwh_comp_act');
        });

        // 11. Packaging Types Master
        Schema::create('masters_packaging_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 128);
            $table->decimal('cost_per_unit', 8, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'name']);
            $table->index(['company_id', 'is_active'], 'idx_mpkg_comp_act');
        });

        // 12. HSN & GST Tax Slabs Master
        Schema::create('masters_tax_slabs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('hsn_code', 16);
            $table->string('description', 191);
            $table->decimal('gst_rate', 5, 2);
            $table->decimal('cgst_rate', 5, 2);
            $table->decimal('sgst_rate', 5, 2);
            $table->decimal('igst_rate', 5, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'hsn_code']);
            $table->index(['company_id', 'is_active'], 'idx_mtax_comp_act');
        });

        // 13. Company Bank Accounts & Payment QR Master
        Schema::create('masters_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('account_title', 128);
            $table->string('bank_name', 128);
            $table->string('account_holder_name', 191);
            $table->string('account_number', 64);
            $table->string('ifsc_code', 32);
            $table->string('branch_name', 128)->nullable();
            $table->string('upi_id', 128)->nullable();
            $table->string('qr_code_image_path', 255)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'account_number']);
            $table->index(['company_id', 'is_active', 'is_primary'], 'idx_mbank_comp_act_prim');
        });

        // 14. WhatsApp Message Templates Master
        Schema::create('masters_whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('code', 64);
            $table->string('title', 128);
            $table->text('template_body');
            $table->json('available_variables')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'code']);
            $table->index(['company_id', 'is_active'], 'idx_mwa_comp_act');
        });

        // 15. Terms & Conditions Presets Master
        Schema::create('masters_terms_presets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('title', 128);
            $table->text('terms_content');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'title']);
            $table->index(['company_id', 'is_active', 'is_default'], 'idx_mterm_comp_act_def');
        });

        // Extend existing masters_dispatch_methods if needed
        if (Schema::hasTable('masters_dispatch_methods')) {
            Schema::table('masters_dispatch_methods', function (Blueprint $table) {
                if (!Schema::hasColumn('masters_dispatch_methods', 'tracking_url_template')) {
                    $table->string('tracking_url_template', 255)->nullable()->after('name');
                }
                if (!Schema::hasColumn('masters_dispatch_methods', 'contact_phone')) {
                    $table->string('contact_phone', 32)->nullable()->after('tracking_url_template');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('masters_dispatch_methods')) {
            Schema::table('masters_dispatch_methods', function (Blueprint $table) {
                if (Schema::hasColumn('masters_dispatch_methods', 'contact_phone')) {
                    $table->dropColumn('contact_phone');
                }
                if (Schema::hasColumn('masters_dispatch_methods', 'tracking_url_template')) {
                    $table->dropColumn('tracking_url_template');
                }
            });
        }

        Schema::dropIfExists('masters_terms_presets');
        Schema::dropIfExists('masters_whatsapp_templates');
        Schema::dropIfExists('masters_bank_accounts');
        Schema::dropIfExists('masters_tax_slabs');
        Schema::dropIfExists('masters_packaging_types');
        Schema::dropIfExists('masters_warehouses');
        Schema::dropIfExists('masters_vendors');
        Schema::dropIfExists('masters_sample_statuses');
        Schema::dropIfExists('masters_production_stages');
        Schema::dropIfExists('masters_print_positions');
        Schema::dropIfExists('masters_uoms');
        Schema::dropIfExists('masters_colors');
        Schema::dropIfExists('masters_sizes');
        Schema::dropIfExists('masters_fabrics');
        Schema::dropIfExists('masters_industries');
    }
};
