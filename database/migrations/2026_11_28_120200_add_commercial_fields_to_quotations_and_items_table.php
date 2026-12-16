<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations to persist bank account, payment mode, dispatch method, and print positions on quotations.
     */
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->foreignId('bank_account_id')->nullable()->after('customer_id')->constrained('masters_bank_accounts')->nullOnDelete();
            $table->foreignId('payment_mode_id')->nullable()->after('bank_account_id')->constrained('masters_payment_modes')->nullOnDelete();
            $table->foreignId('dispatch_method_id')->nullable()->after('payment_mode_id')->constrained('masters_dispatch_methods')->nullOnDelete();
        });

        Schema::table('quotation_items', function (Blueprint $table) {
            $table->foreignId('print_position_id')->nullable()->after('customization_option_id')->constrained('masters_print_positions')->nullOnDelete();
            $table->string('print_position_name', 128)->nullable()->after('print_position_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quotation_items', function (Blueprint $table) {
            $table->dropForeign(['print_position_id']);
            $table->dropColumn(['print_position_id', 'print_position_name']);
        });

        Schema::table('quotations', function (Blueprint $table) {
            $table->dropForeign(['bank_account_id']);
            $table->dropForeign(['payment_mode_id']);
            $table->dropForeign(['dispatch_method_id']);
            $table->dropColumn(['bank_account_id', 'payment_mode_id', 'dispatch_method_id']);
        });
    }
};
