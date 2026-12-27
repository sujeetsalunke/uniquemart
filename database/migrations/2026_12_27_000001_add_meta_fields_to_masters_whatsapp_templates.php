<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('masters_whatsapp_templates', function (Blueprint $table) {
            $table->string('meta_template_name', 128)->nullable()->after('title');
            $table->string('meta_language', 16)->default('en')->after('meta_template_name');
            $table->string('meta_category', 32)->default('UTILITY')->after('meta_language');
            $table->string('meta_status', 32)->default('pending')->after('meta_category');
        });
    }

    public function down(): void
    {
        Schema::table('masters_whatsapp_templates', function (Blueprint $table) {
            $table->dropColumn([
                'meta_template_name',
                'meta_language',
                'meta_category',
                'meta_status',
            ]);
        });
    }
};
