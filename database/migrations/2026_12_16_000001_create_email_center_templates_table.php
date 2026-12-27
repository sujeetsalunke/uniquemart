<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_center_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->string('template_key', 64);
            $table->foreignId('legacy_template_id')->nullable()->constrained('masters_email_templates')->nullOnDelete();
            $table->unsignedBigInteger('published_version_id')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'template_key'], 'ec_templates_company_key_uq');
            $table->unique(['company_id', 'id'], 'ec_templates_company_id_uq');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Email Center storage is retained for reconciliation. Review any removal separately.');
    }
};
