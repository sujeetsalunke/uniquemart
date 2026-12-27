<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\WhatsappMessage;
use App\Services\AutomationService;
use App\Services\LeadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class Priority2ChannelsAutomationTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $admin;
    protected int $sourceId;
    protected int $statusId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create([
            'name' => 'Unique World Test',
            'slug' => 'unique-world-test',
            'trade_name' => 'Unique World',
            'email' => 'sales@uniqueworld.test',
            'phone' => '9876543210',
            'state_code' => '27',
        ]);

        $adminRole = Role::create([
            'company_id' => $this->company->id,
            'name' => 'admin',
            'display_name' => 'Admin',
        ]);

        $this->admin = User::create([
            'company_id' => $this->company->id,
            'role_id' => $adminRole->id,
            'name' => 'Admin User',
            'email' => 'admin@uniqueworld.test',
            'password' => bcrypt('Password@123'),
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->sourceId = DB::table('masters_lead_sources')->insertGetId([
            'company_id' => $this->company->id,
            'name' => 'Website',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->statusId = DB::table('masters_lead_statuses')->insertGetId([
            'company_id' => $this->company->id,
            'name' => 'New Inquiry',
            'sort_order' => 1,
            'is_won' => false,
            'is_lost' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_email_send_with_quotation_pdf_logs_email_and_marks_sent_at(): void
    {
        Mail::fake();

        $lead = Lead::create([
            'company_id' => $this->company->id,
            'source_id' => $this->sourceId,
            'status_id' => $this->statusId,
            'lead_code' => 'LD-1001',
            'contact_name' => 'Rahul Sharma',
            'company_name' => 'Apex Corp',
            'email' => 'rahul@apex.test',
            'phone' => '9811122233',
            'owner_id' => $this->admin->id,
        ]);

        $quotation = Quotation::create([
            'company_id' => $this->company->id,
            'lead_id' => $lead->id,
            'quotation_number' => 'QT/26-27/0001',
            'version_number' => 1,
            'created_by_id' => $this->admin->id,
            'valid_until' => now()->addDays(15),
            'subtotal' => 10000,
            'tax_total' => 1800,
            'grand_total' => 11800,
            'customer_acceptance' => 'draft',
            'acceptance_token' => 'test-token-123',
        ]);

        $response = $this->actingAs($this->admin)->post('/emails/send', [
            'to_email' => 'rahul@apex.test',
            'subject' => 'Quotation QT/26-27/0001',
            'body_html' => '<p>Please review our quote.</p>',
            'lead_id' => $lead->id,
            'quotation_id' => $quotation->id,
            'attach_quotation_pdf' => true,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('email_logs', [
            'company_id' => $this->company->id,
            'quotation_id' => $quotation->id,
            'to_email' => 'rahul@apex.test',
            'status' => 'sent',
        ]);

        $quotation->refresh();
        $this->assertNotNull($quotation->sent_at);
    }

    public function test_email_templates_crud_in_masters(): void
    {
        $response = $this->actingAs($this->admin)->post('/masters/email_templates', [
            'code' => 'CUSTOM_PROMO',
            'name' => 'Diwali Corporate Promo',
            'category' => 'general',
            'subject' => 'Festive Gifting from {{company_name}}',
            'body_html' => '<p>Hello {{customer_name}}</p>',
            'is_active' => true,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('masters_email_templates', [
            'company_id' => $this->company->id,
            'code' => 'CUSTOM_PROMO',
        ]);
    }

    public function test_lead_round_robin_assignment_and_auto_welcome_and_notification(): void
    {
        Mail::fake();

        $teleRole = Role::create([
            'company_id' => $this->company->id,
            'name' => 'telecaller',
            'display_name' => 'Telecaller',
        ]);

        $u1 = User::create([
            'company_id' => $this->company->id,
            'role_id' => $teleRole->id,
            'name' => 'Tele One',
            'email' => 'tele1@uniqueworld.test',
            'password' => bcrypt('Password@123'),
            'status' => 'active',
            'is_active' => true,
        ]);

        $u2 = User::create([
            'company_id' => $this->company->id,
            'role_id' => $teleRole->id,
            'name' => 'Tele Two',
            'email' => 'tele2@uniqueworld.test',
            'password' => bcrypt('Password@123'),
            'status' => 'active',
            'is_active' => true,
        ]);

        Setting::create(['company_id' => $this->company->id, 'group' => 'general', 'key' => 'auto_assign_leads_round_robin', 'value' => '1']);
        Setting::create(['company_id' => $this->company->id, 'group' => 'general', 'key' => 'auto_send_lead_welcome', 'value' => '1']);

        $leadService = app(LeadService::class);

        $l1 = $leadService->createLead([
            'company_id' => $this->company->id,
            'contact_name' => 'Client A',
            'company_name' => 'Alpha Co',
            'email' => 'a@alpha.test',
            'phone' => '9800000001',
        ]);

        $l2 = $leadService->createLead([
            'company_id' => $this->company->id,
            'contact_name' => 'Client B',
            'company_name' => 'Beta Co',
            'email' => 'b@beta.test',
            'phone' => '9800000002',
        ]);

        $this->assertEquals($u1->id, $l1->owner_id);
        $this->assertEquals($u2->id, $l2->owner_id);

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $u1->id,
            'type' => 'lead_assigned',
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $u2->id,
            'type' => 'lead_assigned',
        ]);

        $log = EmailLog::where('lead_id', $l1->id)->first();
        $this->assertNotNull($log);
        $this->assertEquals('sent', $log->status, 'Email error: ' . ($log->error_message ?? 'none'));
    }

    public function test_automation_scheduler_is_idempotent_across_escalations_quotes_and_90d_reorder(): void
    {
        Mail::fake();
        \Illuminate\Support\Facades\Bus::fake([\App\Jobs\SendEmailCenterDispatch::class]);

        // 1. Lead untouched for 4 days -> triggers 1d and 3d escalation
        $lead = Lead::create([
            'company_id' => $this->company->id,
            'source_id' => $this->sourceId,
            'status_id' => $this->statusId,
            'lead_code' => 'LD-OLD-1',
            'contact_name' => 'Old Lead',
            'company_name' => 'Old Corp',
            'email' => 'old@corp.test',
            'phone' => '9899999999',
            'owner_id' => $this->admin->id,
        ]);
        DB::table('leads')->where('id', $lead->id)->update(['created_at' => now()->subDays(4)]);

        // 2. A valid sent quotation reaches its 3d milestone after rule activation.
        $quote = Quotation::create([
            'company_id' => $this->company->id,
            'lead_id' => $lead->id,
            'quotation_number' => 'QT/26-27/0099',
            'version_number' => 1,
            'created_by_id' => $this->admin->id,
            'valid_until' => now()->addDays(15),
            'subtotal_amount' => 5000,
            'tax_amount' => 900,
            'total_amount' => 5900,
            'internal_approval_status' => 'not_required',
            'customer_acceptance' => 'sent',
            'acceptance_token' => 'quote-old-99',
            'sent_at' => now()->subDays(4),
        ]);
        $templates = app(\App\Services\EmailCenterTemplateService::class);
        $draft = $templates->saveDraft($this->company->id, 'quotation_followup', 'Following up {{quotation_number}}',
            '<p>Dear {{customer_name}}, following up on {{quotation_number}}.</p>', $this->admin->id);
        $templates->publish($this->company->id, 'quotation_followup', $draft->id, $this->admin->id);
        $rule = \App\Models\EmailAutomationRule::create([
            'company_id' => $this->company->id, 'event_key' => 'quotation_followup',
            'mode' => 'automatic', 'timezone' => 'UTC', 'daily_limit' => 10,
        ]);
        DB::table('email_automation_rules')->where('id', $rule->id)->update(['updated_at' => now()->subDays(5)]);

        // 3. Customer with delivered order 95 days ago -> triggers 90d reorder reminder
        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CU-9001',
            'company_name' => 'Repeat Client Pvt Ltd',
            'contact_person' => 'Meera Nair',
            'email' => 'meera@repeat.test',
            'phone' => '9877766655',
            'account_owner_id' => $this->admin->id,
        ]);

        Order::create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'order_number' => 'ORD/26-27/0001',
            'order_type' => 'stock',
            'status' => 'delivered',
            'created_by_id' => $this->admin->id,
            'total_amount' => 25000,
            'delivered_at' => now()->subDays(95),
        ]);

        $automation = app(AutomationService::class);
        $firstRun = $automation->run($this->company->id);

        $this->assertEquals(2, $firstRun['followup_escalations']); // 1d + 3d
        $this->assertEquals(0, $firstRun['quotation_followups']); // queued, not sent
        $this->assertDatabaseHas('email_dispatches', ['event_key' => 'quotation_followup', 'entity_id' => $quote->id]);
        $this->assertEquals(1, $firstRun['reorder_reminders']);    // 90d

        // Second run must be 100% idempotent (0 duplicates)
        $secondRun = $automation->run($this->company->id);
        $this->assertEquals(0, $secondRun['followup_escalations']);
        $this->assertEquals(0, $secondRun['quotation_followups']);
        $this->assertEquals(0, $secondRun['reorder_reminders']);
        $this->assertSame(1, \App\Models\EmailDispatch::where('event_key', 'quotation_followup')->count());
    }

    public function test_whatsapp_cloud_api_send_and_two_way_webhook_flow(): void
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.TEST_OUTBOUND_1']],
            ], 200),
        ]);

        Setting::create(['company_id' => $this->company->id, 'group' => 'whatsapp', 'key' => 'wa_enabled', 'value' => '1']);
        Setting::create(['company_id' => $this->company->id, 'group' => 'whatsapp', 'key' => 'wa_phone_number_id', 'value' => '9988776655']);
        Setting::create(['company_id' => $this->company->id, 'group' => 'whatsapp', 'key' => 'wa_access_token', 'value' => 'test-wa-token']);
        Setting::create(['company_id' => $this->company->id, 'group' => 'whatsapp', 'key' => 'wa_webhook_verify_token', 'value' => 'my-verify-secret']);
        Setting::create(['company_id' => $this->company->id, 'group' => 'whatsapp', 'key' => 'wa_app_secret', 'value' => Crypt::encryptString('qa-app-secret')]);

        $lead = Lead::create([
            'company_id' => $this->company->id,
            'source_id' => $this->sourceId,
            'status_id' => $this->statusId,
            'lead_code' => 'LD-WA-1',
            'contact_name' => 'Vikram Joshi',
            'company_name' => 'Joshi Traders',
            'phone' => '9822334455',
            'whatsapp_number' => '9822334455',
            'owner_id' => $this->admin->id,
        ]);

        // 1. Outbound send
        $sendResp = $this->actingAs($this->admin)->post('/whatsapp/send', [
            'phone_number' => '9822334455',
            'body' => 'Hello Vikram, sharing our catalog.',
            'lead_id' => $lead->id,
        ]);
        $sendResp->assertRedirect();

        $this->assertDatabaseHas('whatsapp_messages', [
            'lead_id' => $lead->id,
            'direction' => 'outbound',
            'wa_message_id' => 'wamid.TEST_OUTBOUND_1',
            'status' => 'sent',
        ]);

        // 2. Webhook GET verification
        $verifyResp = $this->get('/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=my-verify-secret&hub_challenge=CHALLENGE_OK');
        $verifyResp->assertStatus(200);
        $verifyResp->assertSee('CHALLENGE_OK');

        // 3. Webhook POST status update + inbound reply
        $payload = json_encode([
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'metadata' => ['phone_number_id' => '9988776655'],
                        'statuses' => [[
                            'id' => 'wamid.TEST_OUTBOUND_1',
                            'status' => 'read',
                        ]],
                        'messages' => [[
                            'from' => '919822334455',
                            'id' => 'wamid.INBOUND_99',
                            'type' => 'text',
                            'text' => ['body' => 'Yes please send 500 pcs quote!'],
                        ]],
                    ],
                ]],
            ]],
        ], JSON_UNESCAPED_UNICODE);
        $webhookResp = $this->call('POST', '/webhooks/whatsapp', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $payload, 'qa-app-secret'),
        ], $payload);
        $webhookResp->assertStatus(200);

        $this->assertDatabaseHas('whatsapp_messages', [
            'wa_message_id' => 'wamid.TEST_OUTBOUND_1',
            'status' => 'read',
        ]);

        $this->assertDatabaseHas('whatsapp_messages', [
            'lead_id' => $lead->id,
            'direction' => 'inbound',
            'wa_message_id' => 'wamid.INBOUND_99',
            'body' => 'Yes please send 500 pcs quote!',
        ]);

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $this->admin->id,
            'type' => 'whatsapp_inbound',
        ]);
    }
}
