<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['company_id', 'created_at', 'status'], 'idx_orders_report_created_status');
            $table->index(['company_id', 'balance_amount'], 'idx_orders_report_balance');
        });

        Schema::table('order_payments', function (Blueprint $table) {
            $table->index(['company_id', 'payment_date'], 'idx_order_payments_report_date');
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->index(['company_id', 'created_at', 'source_id'], 'idx_leads_report_created_source');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_report_created_status');
            $table->dropIndex('idx_orders_report_balance');
        });

        Schema::table('order_payments', function (Blueprint $table) {
            $table->dropIndex('idx_order_payments_report_date');
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex('idx_leads_report_created_source');
        });
    }
};
