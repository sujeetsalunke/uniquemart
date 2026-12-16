<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('leads')) {
            Schema::table('leads', function (Blueprint $table) {
                if (! Schema::hasColumn('leads', 'lead_score')) {
                    $table->unsignedSmallInteger('lead_score')->default(0)->index()->after('lead_priority');
                }
                if (! Schema::hasColumn('leads', 'lead_grade')) {
                    $table->string('lead_grade', 16)->default('cold')->after('lead_score');
                }
                if (! Schema::hasColumn('leads', 'score_breakdown')) {
                    $table->json('score_breakdown')->nullable()->after('lead_grade');
                }
                if (! Schema::hasColumn('leads', 'score_updated_at')) {
                    $table->timestamp('score_updated_at')->nullable()->after('score_breakdown');
                }
            });
        }

        if (! Schema::hasTable('marketing_segments')) {
            Schema::create('marketing_segments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->string('name', 128);
                $table->string('target_type', 32)->default('leads'); // leads, customers
                $table->json('filters_json')->nullable();
                $table->unsignedInteger('cached_count')->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('marketing_campaigns')) {
            Schema::create('marketing_campaigns', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->string('name', 191);
                $table->string('channel', 32)->default('email'); // email, whatsapp
                $table->unsignedBigInteger('segment_id')->nullable()->index();
                $table->string('target_type', 32)->default('leads'); // leads, customers
                $table->json('filters_json')->nullable();
                $table->unsignedBigInteger('email_template_id')->nullable();
                $table->unsignedBigInteger('whatsapp_template_id')->nullable();
                $table->string('subject', 255)->nullable();
                $table->longText('message_body');
                $table->string('status', 32)->default('draft')->index(); // draft, scheduled, running, completed, paused, failed
                $table->timestamp('scheduled_at')->nullable()->index();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->unsignedInteger('total_recipients')->default(0);
                $table->unsignedInteger('sent_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('marketing_campaign_recipients')) {
            Schema::create('marketing_campaign_recipients', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->unsignedBigInteger('campaign_id')->index();
                $table->string('recipient_type', 32); // lead, customer
                $table->unsignedBigInteger('recipient_id');
                $table->string('recipient_name', 191)->nullable();
                $table->string('destination', 191);
                $table->string('status', 32)->default('pending'); // pending, sent, failed, skipped
                $table->text('error_message')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->unique(['campaign_id', 'recipient_type', 'recipient_id'], 'mkt_camp_recipient_unique');
            });
        }

        if (! Schema::hasTable('drip_sequences')) {
            Schema::create('drip_sequences', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->string('name', 191);
                $table->string('description', 500)->nullable();
                $table->string('trigger_type', 32)->default('manual'); // manual, new_lead, status_change
                $table->unsignedBigInteger('trigger_status_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('drip_sequence_steps')) {
            Schema::create('drip_sequence_steps', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('sequence_id')->index();
                $table->unsignedSmallInteger('step_order');
                $table->unsignedSmallInteger('delay_days')->default(0);
                $table->string('channel', 32)->default('email'); // email, whatsapp, internal_task
                $table->string('subject', 255)->nullable();
                $table->longText('message_body');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('drip_enrollments')) {
            Schema::create('drip_enrollments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->unsignedBigInteger('sequence_id')->index();
                $table->unsignedBigInteger('lead_id')->index();
                $table->unsignedSmallInteger('current_step_order')->default(0);
                $table->string('status', 32)->default('active')->index(); // active, completed, paused, stopped_converted
                $table->timestamp('next_run_at')->nullable()->index();
                $table->timestamp('enrolled_at');
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->unique(['sequence_id', 'lead_id'], 'drip_seq_lead_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('drip_enrollments');
        Schema::dropIfExists('drip_sequence_steps');
        Schema::dropIfExists('drip_sequences');
        Schema::dropIfExists('marketing_campaign_recipients');
        Schema::dropIfExists('marketing_campaigns');
        Schema::dropIfExists('marketing_segments');

        if (Schema::hasTable('leads')) {
            Schema::table('leads', function (Blueprint $table) {
                foreach (['lead_score', 'lead_grade', 'score_breakdown', 'score_updated_at'] as $col) {
                    if (Schema::hasColumn('leads', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
