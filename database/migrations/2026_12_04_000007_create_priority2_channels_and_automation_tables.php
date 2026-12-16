<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('masters_email_templates')) {
            Schema::create('masters_email_templates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->string('code', 64);
                $table->string('name', 128);
                $table->string('category', 64)->default('general');
                $table->string('subject', 255);
                $table->text('body_html');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'code']);
            });
        }

        if (! Schema::hasTable('email_logs')) {
            Schema::create('email_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->unsignedBigInteger('lead_id')->nullable()->index();
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->unsignedBigInteger('quotation_id')->nullable()->index();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->unsignedBigInteger('sent_by')->nullable();
                $table->unsignedBigInteger('template_id')->nullable();
                $table->string('to_email', 191);
                $table->string('cc_email', 191)->nullable();
                $table->string('subject', 255);
                $table->longText('body_html');
                $table->json('attachment_names')->nullable();
                $table->string('status', 32)->default('sent'); // queued, sent, failed
                $table->text('error_message')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('whatsapp_messages')) {
            Schema::create('whatsapp_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->unsignedBigInteger('lead_id')->nullable()->index();
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('direction', 16)->default('outbound'); // outbound, inbound
                $table->string('phone_number', 32)->index();
                $table->string('message_type', 32)->default('text'); // text, template, document
                $table->string('template_name', 128)->nullable();
                $table->text('body');
                $table->string('media_url', 500)->nullable();
                $table->string('wa_message_id', 191)->nullable()->index();
                $table->string('status', 32)->default('pending'); // pending, sent, delivered, read, failed
                $table->text('error_message')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('user_notifications')) {
            Schema::create('user_notifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('type', 64)->index();
                $table->string('title', 191);
                $table->text('message');
                $table->string('action_url', 255)->nullable();
                $table->timestamp('read_at')->nullable()->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('automation_logs')) {
            Schema::create('automation_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->string('rule_key', 64);
                $table->string('entity_type', 64);
                $table->unsignedBigInteger('entity_id');
                $table->string('milestone_key', 64);
                $table->string('channel', 32)->default('notification');
                $table->string('status', 32)->default('sent');
                $table->text('notes')->nullable();
                $table->timestamp('executed_at');
                $table->timestamps();

                $table->unique(['company_id', 'rule_key', 'entity_type', 'entity_id', 'milestone_key'], 'auto_unique_execution');
            });
        }

        // Seed default Email Templates for existing companies
        if (Schema::hasTable('companies')) {
            $companyIds = DB::table('companies')->pluck('id');
            $now = now();
            foreach ($companyIds as $companyId) {
                $defaults = [
                    [
                        'company_id' => $companyId,
                        'code' => 'LEAD_WELCOME',
                        'name' => 'Lead Welcome & Introduction',
                        'category' => 'lead_welcome',
                        'subject' => 'Thank you for contacting {{company_name}} ({{lead_code}})',
                        'body_html' => "<p>Dear {{customer_name}},</p><p>Thank you for your B2B inquiry (Ref: <strong>{{lead_code}}</strong>). Our dedicated account executive is reviewing your requirements and will reach out shortly.</p><p>Best Regards,<br>{{company_name}}</p>",
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'company_id' => $companyId,
                        'code' => 'QUOTATION_SEND',
                        'name' => 'Quotation Proposal with PDF',
                        'category' => 'quotation_send',
                        'subject' => 'Quotation {{quotation_number}} from {{company_name}}',
                        'body_html' => "<p>Dear {{customer_name}},</p><p>Please find attached our formal quotation <strong>{{quotation_number}}</strong> for a total value of <strong>INR {{grand_total}}</strong>.</p><p>You can also view and accept this quotation online here: {{public_quote_url}}</p><p>Warm Regards,<br>{{company_name}}</p>",
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'company_id' => $companyId,
                        'code' => 'CATALOG_SHARE',
                        'name' => 'Product Catalog Brochure',
                        'category' => 'catalog_share',
                        'subject' => '{{company_name}} — Corporate Uniforms & Merchandise Catalog',
                        'body_html' => "<p>Dear {{customer_name}},</p><p>Attached is our latest B2B Product Catalog PDF covering custom corporate uniforms, polo t-shirts, gifting, and branding options.</p><p>Let us know the SKUs and quantities you would like a quote for.</p><p>Regards,<br>{{company_name}}</p>",
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'company_id' => $companyId,
                        'code' => 'ORDER_CONFIRMATION',
                        'name' => 'Order Confirmation Notice',
                        'category' => 'order_confirmation',
                        'subject' => 'Order Confirmed: {{order_number}} — {{company_name}}',
                        'body_html' => "<p>Dear {{customer_name}},</p><p>Your order <strong>{{order_number}}</strong> (Total: INR {{grand_total}}) has been confirmed and scheduled for production.</p><p>We will keep you updated on artwork proof and dispatch milestones.</p><p>Thank you for your business!<br>{{company_name}}</p>",
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'company_id' => $companyId,
                        'code' => 'REORDER_90D',
                        'name' => '90-Day Reorder Reminder',
                        'category' => 'reorder_reminder',
                        'subject' => 'Time to restock? Special B2B Reorder Check-in from {{company_name}}',
                        'body_html' => "<p>Dear {{customer_name}},</p><p>It has been 90 days since your last order with {{company_name}}. Would you like to place a repeat order or review our newest seasonal catalog?</p><p>Reply to this email or message us anytime!</p><p>Best Regards,<br>{{company_name}}</p>",
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                ];

                foreach ($defaults as $tpl) {
                    DB::table('masters_email_templates')->updateOrInsert(
                        ['company_id' => $companyId, 'code' => $tpl['code']],
                        $tpl
                    );
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_logs');
        Schema::dropIfExists('user_notifications');
        Schema::dropIfExists('whatsapp_messages');
        Schema::dropIfExists('email_logs');
        Schema::dropIfExists('masters_email_templates');
    }
};
