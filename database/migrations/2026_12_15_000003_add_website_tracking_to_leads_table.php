<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->boolean('is_sample_request')->default(false)->after('is_existing_customer');
            $table->string('utm_source', 64)->nullable()->after('is_sample_request');
            $table->string('utm_medium', 64)->nullable()->after('utm_source');
            $table->string('utm_campaign', 128)->nullable()->after('utm_medium');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['is_sample_request', 'utm_source', 'utm_medium', 'utm_campaign']);
        });
    }
};
