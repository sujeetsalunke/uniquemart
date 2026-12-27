<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_center_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('template_id');
            $table->unsignedInteger('version_number');
            $table->string('subject', 255);
            $table->text('body_html');
            $table->enum('state', ['draft', 'published', 'archived'])->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['template_id', 'version_number'], 'ec_versions_template_number_uq');
            $table->unique(['company_id', 'id'], 'ec_versions_company_id_uq');
            $table->unique(['company_id', 'template_id', 'id'], 'ec_versions_company_template_id_uq');
            $table->foreign(['company_id', 'template_id'], 'ec_versions_template_fk')
                ->references(['company_id', 'id'])->on('email_center_templates')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Email Center storage is retained for reconciliation. Review any removal separately.');
    }
};
