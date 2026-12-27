<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_dispatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->string('idempotency_key', 128);
            $table->string('event_key', 64);
            $table->string('entity_type', 64)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->unsignedBigInteger('template_version_id')->nullable();
            $table->string('recipient', 254);
            $table->string('subject', 255);
            $table->longText('body_html');
            $table->json('attachment_refs')->nullable();
            $table->enum('state', ['queued', 'sending', 'accepted', 'failed', 'suppressed', 'ambiguous'])->default('queued');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->string('error_code', 64)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['company_id', 'idempotency_key'], 'ec_dispatch_company_key_uq');
            $table->index(['state', 'next_attempt_at'], 'ec_dispatch_due_idx');
            $table->index(['company_id', 'entity_type', 'entity_id'], 'ec_dispatch_entity_idx');
            $table->foreign(['company_id', 'template_version_id'], 'ec_dispatch_version_fk')
                ->references(['company_id', 'id'])->on('email_center_versions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Email Center storage is retained for reconciliation. Review any removal separately.');
    }
};
