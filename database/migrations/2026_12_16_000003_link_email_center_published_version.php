<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_center_templates', function (Blueprint $table) {
            // The published version must belong to this template and company.
            $table->foreign(['company_id', 'id', 'published_version_id'], 'ec_templates_published_fk')
                ->references(['company_id', 'template_id', 'id'])->on('email_center_versions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Email Center storage is retained for reconciliation. Review any removal separately.');
    }
};
