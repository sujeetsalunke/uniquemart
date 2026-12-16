<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('uploaded_by_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 191);
            $table->string('file_path');
            $table->string('file_name', 255);
            $table->string('file_type', 32)->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'lead_id']);
        });

        Schema::create('customer_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('uploaded_by_id')->constrained('users')->cascadeOnDelete();
            $table->string('document_type', 64)->default('Other');
            $table->string('title', 191);
            $table->string('file_path');
            $table->string('file_name', 255);
            $table->string('file_type', 32)->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'customer_id']);
        });

        Schema::create('employee_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('daily_calls_target')->default(20);
            $table->unsignedInteger('daily_interested_target')->default(5);
            $table->unsignedInteger('monthly_quotations_target')->default(25);
            $table->decimal('monthly_revenue_target', 12, 2)->default(500000.00);
            $table->timestamps();

            $table->unique(['company_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_targets');
        Schema::dropIfExists('customer_documents');
        Schema::dropIfExists('lead_attachments');
    }
};
