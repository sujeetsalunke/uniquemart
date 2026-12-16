<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. orders
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quotation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_to_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('order_number', 64)->index();
            $table->string('po_number', 128)->nullable();
            $table->date('po_date')->nullable();
            $table->string('po_document_path')->nullable();

            $table->enum('order_type', ['stock', 'custom'])->default('custom');
            $table->boolean('require_artwork_approval')->default(false);
            $table->enum('status', [
                'confirmed',
                'in_production',
                'ready_for_dispatch',
                'partially_dispatched',
                'dispatched',
                'delivered',
                'cancelled',
            ])->default('confirmed')->index();

            $table->date('target_dispatch_date')->nullable();
            $table->boolean('is_igst')->default(false);

            // Financial Breakdown
            $table->decimal('subtotal_amount', 12, 2)->default(0);
            $table->decimal('customization_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('taxable_amount', 12, 2)->default(0);
            $table->decimal('cgst_amount', 12, 2)->default(0);
            $table->decimal('sgst_amount', 12, 2)->default(0);
            $table->decimal('igst_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('round_off_amount', 8, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);

            // Payment Ledger Summary
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('balance_amount', 12, 2)->default(0);
            $table->enum('payment_status', [
                'pending',
                'partial_advance',
                'advance_paid',
                'fully_paid',
            ])->default('pending')->index();

            // Delivery Logistics
            $table->text('delivery_address')->nullable();
            $table->string('delivery_city', 64)->nullable();
            $table->string('delivery_state_code', 2)->nullable();
            $table->string('delivery_pincode', 10)->nullable();
            $table->text('special_instructions')->nullable();

            // Milestones & Cancellation Timestamps
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('artwork_approved_at')->nullable();
            $table->timestamp('in_production_at')->nullable();
            $table->timestamp('ready_for_dispatch_at')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();

            $table->softDeletes();
            $table->timestamps();

            $table->unique(['company_id', 'order_number']);
        });

        // 2. order_items
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->foreignId('customization_option_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('print_position_id')->nullable()->constrained('masters_print_positions')->nullOnDelete();
            $table->string('print_position_name', 128)->nullable();

            $table->string('product_name_snapshot');
            $table->string('sku_snapshot')->nullable();
            $table->string('uom', 16)->default('PCS');
            $table->json('variant_attributes_snapshot')->nullable();
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('customization_setup_cost', 10, 2)->default(0);
            $table->decimal('customization_unit_cost', 10, 2)->default(0);
            $table->string('hsn_code', 16)->nullable();
            $table->decimal('gst_rate', 5, 2)->default(18);
            $table->decimal('taxable_amount', 12, 2);
            $table->decimal('cgst_amount', 10, 2)->default(0);
            $table->decimal('sgst_amount', 10, 2)->default(0);
            $table->decimal('igst_amount', 10, 2)->default(0);
            $table->decimal('tax_amount', 10, 2);
            $table->decimal('total_amount', 12, 2);
            $table->timestamps();
        });

        // 3. order_artwork_proofs (Optional / Zero-Friction)
        Schema::create('order_artwork_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by_id')->constrained('users')->cascadeOnDelete();

            $table->string('title', 191);
            $table->integer('version_number')->default(1);
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('file_type', 32)->nullable();
            $table->integer('file_size')->nullable();

            $table->enum('status', ['pending', 'shared', 'approved', 'rejected'])->default('pending')->index();
            $table->text('notes')->nullable();

            $table->string('approval_channel', 32)->nullable();
            $table->string('client_approved_by')->nullable();
            $table->string('client_approval_evidence_path')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });

        // 4. order_production_stages (Job-Work & Stage Tracking)
        Schema::create('order_production_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('production_stage_id')->nullable()->constrained('masters_production_stages')->nullOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained('masters_vendors')->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('stage_name', 128);
            $table->integer('sort_order')->default(1);
            $table->enum('status', ['pending', 'in_progress', 'completed', 'skipped'])->default('pending')->index();
            $table->date('target_date')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 5. order_dispatches (Delivery Challan Engine)
        Schema::create('order_dispatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('dispatch_method_id')->nullable()->constrained('masters_dispatch_methods')->nullOnDelete();
            $table->foreignId('packaging_type_id')->nullable()->constrained('masters_packaging_types')->nullOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('masters_warehouses')->nullOnDelete();

            $table->string('challan_number', 64)->index();
            $table->enum('dispatch_type', ['partial', 'final'])->default('final');
            $table->date('dispatch_date');
            $table->string('courier_name', 128);
            $table->string('tracking_number', 128)->nullable();
            $table->string('tracking_url')->nullable();
            $table->integer('boxes_count')->default(1);
            $table->decimal('total_weight_kg', 8, 2)->nullable();
            $table->string('challan_document_path')->nullable();
            $table->enum('status', ['packed', 'dispatched', 'in_transit', 'delivered'])->default('dispatched');
            $table->string('recipient_name')->nullable();
            $table->string('delivery_acknowledgment_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'challan_number']);
        });

        // 6. order_payments (Payments Schedule & Receipts Ledger)
        Schema::create('order_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('payment_mode_id')->nullable()->constrained('masters_payment_modes')->nullOnDelete();
            $table->foreignId('bank_account_id')->nullable()->constrained('masters_bank_accounts')->nullOnDelete();

            $table->string('receipt_number', 64)->index();
            $table->enum('payment_type', ['advance', 'balance', 'full', 'ad_hoc'])->default('advance');
            $table->decimal('amount', 12, 2);
            $table->date('payment_date');
            $table->string('payment_mode', 64)->default('NEFT/RTGS');
            $table->string('transaction_reference', 128)->nullable();
            $table->string('receipt_document_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'receipt_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_payments');
        Schema::dropIfExists('order_dispatches');
        Schema::dropIfExists('order_production_stages');
        Schema::dropIfExists('order_artwork_proofs');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
