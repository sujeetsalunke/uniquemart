<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the Phase 2 Product & Quotation database migrations with multi-tenant denormalization and financial snapshots.
     */
    public function up(): void
    {
        // 1. Product Categories
        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->string('name', 191);
            $table->string('slug', 191);
            $table->text('description')->nullable();
            $table->string('icon_path', 255)->nullable();
            $table->string('banner_path', 255)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('meta_title', 191)->nullable();
            $table->text('meta_description')->nullable();
            $table->text('meta_keywords')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'slug']);
        });

        // 2. Products Master
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('product_categories')->restrictOnDelete();
            $table->string('sku', 64);
            $table->string('name', 191);
            $table->string('slug', 191);
            $table->string('hsn_code', 16);
            $table->decimal('gst_rate', 5, 2)->default(18.00);
            $table->decimal('base_cost', 12, 2)->default(0.00);
            $table->decimal('selling_price', 12, 2)->default(0.00);
            $table->integer('moq')->default(1);
            $table->text('short_description')->nullable();
            $table->longText('long_description')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_bestseller')->default(false);
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['company_id', 'sku']);
        });

        // 3. Product Variants (with direct company_id for TenancyScope)
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('variant_sku', 64);
            $table->string('color', 64)->nullable();
            $table->string('size', 32)->nullable();
            $table->string('material', 64)->nullable();
            $table->decimal('price_modifier', 12, 2)->default(0.00);
            $table->integer('stock_quantity')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'variant_sku']);
        });

        // 4. Product Bulk Pricing Tiers (with direct company_id for TenancyScope)
        Schema::create('product_bulk_pricing', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->integer('min_qty');
            $table->integer('max_qty')->nullable(); // NULL means infinity (e.g. 501+)
            $table->enum('discount_type', ['percentage', 'flat_price'])->default('percentage');
            $table->decimal('discount_value', 12, 2);
            $table->timestamps();
        });

        // 5. Customization Options (Screen Print, Embroidery, Laser, UV)
        Schema::create('customization_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 128);
            $table->enum('type', ['screen_printing', 'embroidery', 'laser_engraving', 'uv_printing', 'embossing']);
            $table->decimal('setup_cost', 12, 2)->default(0.00);
            $table->decimal('unit_cost', 12, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 6. Product Media Gallery & Spec Sheet PDFs
        Schema::create('product_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->enum('file_type', ['image', 'pdf'])->default('image');
            $table->string('file_path', 255);
            $table->boolean('is_primary')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // 7. Quotations Engine (with dual approval, parent_quotation_id, acceptance_token, and GST breakdown)
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('parent_quotation_id')->nullable()->constrained('quotations')->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('created_by_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('discount_approved_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('quotation_number', 64);
            $table->integer('version_number')->default(1);
            $table->string('acceptance_token', 64)->unique()->nullable();
            $table->boolean('is_igst')->default(false);
            $table->enum('internal_approval_status', ['not_required', 'pending', 'approved', 'rejected'])->default('not_required');
            $table->enum('customer_acceptance', ['draft', 'sent', 'viewed', 'accepted', 'rejected', 'expired'])->default('draft');
            $table->string('customer_acceptance_channel', 64)->nullable();
            $table->string('customer_acceptance_evidence_path', 255)->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->string('discount_rejection_reason', 255)->nullable();
            $table->text('terms_and_conditions_snapshot')->nullable();
            $table->decimal('subtotal_amount', 12, 2)->default(0.00);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('round_off_amount', 8, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2)->default(0.00);
            $table->dateTime('discount_approved_at')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('viewed_at')->nullable();
            $table->dateTime('accepted_at')->nullable();
            $table->dateTime('rejected_at')->nullable();
            $table->date('valid_until');
            $table->string('pdf_path', 255)->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['company_id', 'quotation_number', 'version_number']);
            $table->index(['company_id', 'customer_acceptance', 'created_at']);
        });

        // 8. Quotation Items (with direct company_id, taxable_amount, and CGST/SGST/IGST breakdown)
        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('quotation_id')->constrained('quotations')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->foreignId('customization_option_id')->nullable()->constrained('customization_options')->nullOnDelete();
            $table->string('product_name_snapshot', 191);
            $table->string('sku_snapshot', 64);
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('discount_percent', 5, 2)->default(0.00);
            $table->decimal('customization_setup_cost', 12, 2)->default(0.00);
            $table->decimal('customization_unit_cost', 12, 2)->default(0.00);
            $table->decimal('taxable_amount', 12, 2)->default(0.00);
            $table->string('hsn_code', 16);
            $table->decimal('gst_rate', 5, 2);
            $table->decimal('cgst_amount', 12, 2)->default(0.00);
            $table->decimal('sgst_amount', 12, 2)->default(0.00);
            $table->decimal('igst_amount', 12, 2)->default(0.00);
            $table->decimal('tax_amount', 12, 2);
            $table->decimal('total_amount', 12, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the Phase 2 database migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quotation_items');
        Schema::dropIfExists('quotations');
        Schema::dropIfExists('product_media');
        Schema::dropIfExists('customization_options');
        Schema::dropIfExists('product_bulk_pricing');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
        Schema::dropIfExists('product_categories');
    }
};
