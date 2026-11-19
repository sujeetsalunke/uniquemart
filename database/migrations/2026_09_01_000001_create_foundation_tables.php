<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the foundation database migrations.
     */
    public function up(): void
    {
        // 1. Companies (Multi-Tenant Organization Baseline)
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->string('trade_name', 191)->nullable();
            $table->string('slug', 191)->unique();
            $table->string('email', 191);
            $table->string('phone', 32);
            $table->string('gstin', 15)->nullable();
            $table->string('pan_number', 10)->nullable();
            $table->string('state_code', 2)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('pincode', 10)->nullable();
            $table->string('msme_registration_no', 32)->nullable();
            $table->string('website', 191)->nullable();
            $table->string('authorized_signatory_name', 191)->nullable();
            $table->string('bank_name', 128)->nullable();
            $table->string('bank_account_no', 64)->nullable();
            $table->string('bank_ifsc', 32)->nullable();
            $table->string('bank_branch', 128)->nullable();
            $table->string('upi_id', 64)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->string('stamp_path', 255)->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->softDeletes();
            $table->timestamps();
        });

        // 2. Roles
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 64)->unique();
            $table->string('display_name', 128);
            $table->timestamps();
        });

        // 3. Users
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $table->string('name', 191);
            $table->string('email', 191);
            $table->string('password');
            $table->string('phone', 32)->nullable();
            $table->string('profile_photo_path', 255)->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        // 4. Employees (Extended HR Profile & Hierarchy)
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('employee_code', 32)->nullable();
            $table->foreignId('reporting_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('department', 64)->nullable();
            $table->string('designation', 64)->nullable();
            $table->date('joining_date')->nullable();
            $table->date('exit_date')->nullable();
            $table->enum('employment_type', ['full_time', 'part_time', 'contract'])->default('full_time');
            $table->text('address')->nullable();
            $table->string('emergency_contact_name', 191)->nullable();
            $table->string('emergency_contact_phone', 32)->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['company_id', 'employee_code']);
        });

        // 5. Permissions Matrix
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->string('module', 64);
            $table->string('action', 64);
            $table->enum('scope', ['none', 'own', 'team', 'company'])->default('own');
            $table->timestamps();

            $table->unique(['role_id', 'module', 'action']);
        });

        // 6. Login Attempts & Security Lockout
        Schema::create('login_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('email', 191);
            $table->string('ip_address', 45);
            $table->string('user_agent', 255)->nullable();
            $table->enum('status', ['success', 'failed', 'locked']);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['company_id', 'email', 'ip_address', 'created_at']);
        });

        // 7. System Audits
        Schema::create('audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 64);
            $table->string('auditable_type', 128);
            $table->unsignedBigInteger('auditable_id');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['company_id', 'user_id', 'created_at']);
        });

        // 8. System Settings Engine (Key-Value)
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('group', 64)->default('general');
            $table->string('key', 128);
            $table->longText('value')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'group', 'key']);
            $table->index(['company_id', 'group', 'key']);
        });

        // 9. Atomic Sequence Counters Table (Race-Condition Free Numbering)
        Schema::create('sequence_counters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('prefix', 16);
            $table->string('fiscal_year', 8);
            $table->unsignedInteger('last_sequence')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'prefix', 'fiscal_year'], 'uk_seq_prefix_fy');
        });

        // 10. Master Data Sub-Tables
        Schema::create('masters_lead_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 128);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('masters_lead_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 128);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_won')->default(false);
            $table->boolean('is_lost')->default(false);
            $table->timestamps();
        });

        Schema::create('masters_lost_reasons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('reason', 191);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('masters_payment_modes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 128);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('masters_dispatch_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 128);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('masters_document_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 128);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the foundation migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('masters_document_types');
        Schema::dropIfExists('masters_dispatch_methods');
        Schema::dropIfExists('masters_payment_modes');
        Schema::dropIfExists('masters_lost_reasons');
        Schema::dropIfExists('masters_lead_statuses');
        Schema::dropIfExists('masters_lead_sources');
        Schema::dropIfExists('sequence_counters');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('audits');
        Schema::dropIfExists('login_attempts');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('companies');
    }
};
