<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_automation_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->string('event_key', 64);
            $table->enum('mode', ['off', 'manual', 'automatic'])->default('off');
            $table->unsignedInteger('delay_minutes')->default(0);
            $table->string('timezone', 64)->default('UTC');
            $table->time('quiet_start')->nullable();
            $table->time('quiet_end')->nullable();
            $table->unsignedInteger('daily_limit')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['company_id', 'event_key'], 'ec_rules_company_event_uq');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Email Center storage is retained for reconciliation. Review any removal separately.');
    }
};
