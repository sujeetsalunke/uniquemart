<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_recipient_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->char('recipient_hash', 64);
            $table->string('channel', 32)->default('email');
            $table->string('purpose', 64);
            $table->enum('state', ['unknown', 'consented', 'suppressed'])->default('unknown');
            $table->string('source', 128);
            $table->timestamp('recorded_at');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['company_id', 'recipient_hash', 'channel', 'purpose'], 'ec_preferences_recipient_uq');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Email Center storage is retained for reconciliation. Review any removal separately.');
    }
};
