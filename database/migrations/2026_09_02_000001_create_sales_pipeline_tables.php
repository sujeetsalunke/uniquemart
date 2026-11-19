<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the sales pipeline database migrations.
     */
    public function up(): void
    {
        // 1. Customer Segments
        Schema::create('segments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 128);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'name']);
        });

        // 2. Customers
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('segment_id')->nullable()->constrained('segments')->nullOnDelete();
            $table->foreignId('account_owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('merged_into_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('customer_code', 64);
            $table->string('company_name', 191);
            $table->string('contact_person', 191);
            $table->string('phone', 32);
            $table->string('email', 191)->nullable();
            $table->string('gstin', 15)->nullable();
            $table->string('pan_number', 10)->nullable();
            $table->string('state_code', 2)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('pincode', 10)->nullable();
            $table->text('billing_address')->nullable();
            $table->text('shipping_address')->nullable();
            $table->decimal('credit_limit', 12, 2)->default(0.00);
            $table->integer('payment_terms_days')->default(0);
            $table->enum('status', ['active', 'archived', 'merged'])->default('active');
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['company_id', 'customer_code']);
            $table->index(['company_id', 'account_owner_id', 'status']);
        });

        // 3. Customer Secondary Contacts
        Schema::create('customer_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('name', 191);
            $table->string('designation', 128)->nullable();
            $table->string('phone', 32);
            $table->string('email', 191)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        // 4. Leads
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('source_id')->constrained('masters_lead_sources')->restrictOnDelete();
            $table->foreignId('status_id')->constrained('masters_lead_statuses')->restrictOnDelete();
            $table->foreignId('lost_reason_id')->nullable()->constrained('masters_lost_reasons')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('transferred_from_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('lead_code', 64);
            $table->string('contact_name', 191);
            $table->string('company_name', 191)->nullable();
            $table->string('phone', 32);
            $table->string('whatsapp_number', 32)->nullable();
            $table->string('email', 191)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state_code', 2)->nullable();
            $table->text('requirement_description')->nullable();
            $table->string('transfer_reason', 255)->nullable();
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $table->decimal('estimated_value', 12, 2)->default(0.00);
            $table->dateTime('next_followup_at')->nullable();
            $table->dateTime('last_contacted_at')->nullable();
            $table->dateTime('sla_breached_at')->nullable();
            $table->dateTime('won_at')->nullable();
            $table->dateTime('lost_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['company_id', 'lead_code']);
            $table->index(['company_id', 'owner_id', 'next_followup_at'], 'idx_leads_sla');
            $table->index(['company_id', 'status_id', 'created_at']);
        });

        // 5. Lead Followups
        Schema::create('lead_followups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('action_by_name', 191);
            $table->dateTime('scheduled_at');
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('reminder_sent_at')->nullable();
            $table->enum('outcome', ['pending', 'called_connected', 'called_no_answer', 'meeting_scheduled', 'quote_requested', 'postponed', 'cancelled'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'user_id', 'scheduled_at', 'completed_at'], 'idx_lf_status');
        });

        // 6. Lead Notes
        Schema::create('lead_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('action_by_name', 191);
            $table->text('note');
            $table->timestamps();
        });

        // 7. Lead Activities Log
        Schema::create('lead_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('action_by_name', 191);
            $table->string('activity_type', 64);
            $table->text('description');
            $table->timestamps();
        });

        // 8. Lead Merges Audit Table
        Schema::create('lead_merges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->unsignedBigInteger('primary_lead_id');
            $table->unsignedBigInteger('merged_lead_id');
            $table->foreignId('merged_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('merged_by_name', 191);
            $table->timestamps();
        });
    }

    /**
     * Reverse the sales pipeline migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lead_merges');
        Schema::dropIfExists('lead_activities');
        Schema::dropIfExists('lead_notes');
        Schema::dropIfExists('lead_followups');
        Schema::dropIfExists('leads');
        Schema::dropIfExists('customer_contacts');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('segments');
    }
};
