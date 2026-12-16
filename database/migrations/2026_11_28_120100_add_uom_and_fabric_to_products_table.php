<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations to persist UOM and Fabric specification on products.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('uom', 16)->default('PCS')->after('moq');
            $table->foreignId('fabric_id')->nullable()->constrained('masters_fabrics')->nullOnDelete()->after('uom');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['fabric_id']);
            $table->dropColumn(['uom', 'fabric_id']);
        });
    }
};
