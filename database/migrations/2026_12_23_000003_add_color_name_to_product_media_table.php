<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_media', function (Blueprint $table) {
            $table->string('color_name', 64)->nullable()->after('file_type');
            $table->index(['product_id', 'color_name']);
        });
    }

    public function down(): void
    {
        Schema::table('product_media', function (Blueprint $table) {
            $table->dropIndex(['product_id', 'color_name']);
            $table->dropColumn('color_name');
        });
    }
};
