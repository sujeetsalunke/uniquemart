<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_categories', function (Blueprint $table) {
            $table->boolean('is_customizable')->default(true)->after('is_kit');
            $table->boolean('show_print_position')->default(false)->after('is_customizable');
            $table->json('default_spec_labels_json')->nullable()->after('show_print_position');
        });
    }

    public function down(): void
    {
        Schema::table('product_categories', function (Blueprint $table) {
            $table->dropColumn(['is_customizable', 'show_print_position', 'default_spec_labels_json']);
        });
    }
};
