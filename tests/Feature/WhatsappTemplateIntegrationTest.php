<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Lead;
use App\Models\MarketingCampaign;
use App\Models\MarketingSegment;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\WhatsappMessage;
use App\Models\WhatsappTemplate;
use App\Services\CampaignService;
use App\Services\LeadService;
use App\Services\WhatsappCloudService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsappTemplateIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $admin;
    protected User $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $this->company = Company::create([
            'name' => 'Unique World Test',
            'slug' => 'uw-test',
            'trade_name' => 'Unique World',
            'email' => 'sales@uwtest.in',
            'phone' => '9876543210',
            'state_code' => '27',
        ]);
        $adminRole = Role::where('name', 'admin')->firstOrFail();
        $viewerRole = Role::where('name', 'viewer')->firstOrFail();

        $this->admin = User::create([
            'company_id' => $this->company->id,
            'role_id' => $adminRole->id,
            'name' => 'Admin User',
            'email' => 'admin@uwtest.in',
            'password' => bcrypt('Password@123'),
            'status' => 'active',
        ]);
        $this->viewer = User::create([
            'company_id' => $this->company->id,
            'role_id' => $viewerRole->id,
            'name' => 'Viewer User',
            'email' => 'viewer@uwtest.in',
            'password' => bcrypt('Password@123'),
            'status' => 'active',
        ]);
    }

    private function enableCloudApi(): void
    {
        Setting::create(['company_id' => $this->company->id, 'group' => 'whatsapp', 'key' => 'wa_enabled', 'value' => '1']);
        Setting::create(['company_id' => $this->company->id, 'group' => 'whatsapp', 'key' => 'wa_phone_number_id', 'value' => '9988776655']);
        Setting::create(['company_id' => $this->company->id, 'group' => 'whatsapp', 'key' => 'wa_access_token', 'value' => Crypt::encryptString('test-token')]);
        Setting::create(['company_id' => $this->company->id, 'group' => 'whatsapp', 'key' => 'wa_app_secret', 'value' => Crypt::encryptString('test-secret')]);
    }

    public function test_send_template_message_dispatches_ordered_parameters_to_meta_graph_api(): void
    {
        $this->enableCloudApi();
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.tpl.100']]], 200),
        ]);

        $service = app(WhatsappCloudService::class);
        $msg = $service->sendTemplateMessage(
            $this->company->id,
            '9876543210',
            'lead_welcome_intro',
            'en',
            ['Rajesh Kumar', 'Reliance Retail'],
            ['body' => 'Welcome Rajesh']
        );

        $this->assertSame('sent', $msg->status);
        $this->assertSame('template', $msg->message_type);
        $this->assertSame('lead_welcome_intro', $msg->template_name);
        $this->assertSame('wamid.tpl.100', $msg->wa_message_id);

        Http::assertSent(function ($request) {
            $data = $request->data();
            return ($data['type'] ?? null) === 'template'
                && ($data['to'] ?? null) === '919876543210'
                && ($data['template']['name'] ?? null) === 'lead_welcome_intro'
                && ($data['template']['language']['code'] ?? null) === 'en'
                && ($data['template']['components'][0]['parameters'][0]['text'] ?? null) === 'Rajesh Kumar'
                && ($data['template']['components'][0]['parameters'][1]['text'] ?? null) === 'Reliance Retail';
        });
    }

    public function test_build_template_parameters_orders_variables_with_safe_fallbacks(): void
    {
        $tpl = WhatsappTemplate::create([
            'company_id' => $this->company->id,
            'code' => 'FOLLOWUP_REMINDER',
            'title' => 'Followup',
            'meta_template_name' => 'proposal_followup_reminder',
            'meta_language' => 'en',
            'meta_category' => 'UTILITY',
            'meta_status' => 'approved',
            'template_body' => 'Hi {contact_name} {quote_code} {company_name}',
            'available_variables' => ['{contact_name}', '{quote_code}', '{company_name}'],
            'is_active' => true,
        ]);

        $params = app(WhatsappCloudService::class)->buildTemplateParameters($tpl, [
            'company_name' => 'Tata Motors',
            'quote_code' => 'QT/26-27/0009',
            'contact_name' => '',
        ]);

        $this->assertSame(['Customer', 'QT/26-27/0009', 'Tata Motors'], $params);
    }

    public function test_unconfigured_cloud_api_logs_pending_without_crashing(): void
    {
        $msg = app(WhatsappCloudService::class)->sendTemplateMessage(
            $this->company->id,
            '9876543210',
            'lead_welcome_intro',
            'en',
            ['Rajesh', 'Acme']
        );

        $this->assertSame('pending', $msg->status);
    }

    public function test_meta_131047_error_logs_actionable_24h_window_message(): void
    {
        $this->enableCloudApi();
        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'error' => ['code' => 131047, 'message' => 'Re-engagement message'],
            ], 400),
        ]);

        $msg = app(WhatsappCloudService::class)->sendTextMessage($this->company->id, '9876543210', 'Hello again');
        $this->assertSame('failed', $msg->status);
        $this->assertStringContainsString('24h window expired', (string) $msg->error_message);
    }

    public function test_lead_service_and_campaign_service_use_approved_meta_template_and_fallback_when_pending(): void
    {
        $this->enableCloudApi();
        Setting::create(['company_id' => $this->company->id, 'group' => 'general', 'key' => 'auto_send_lead_welcome', 'value' => '1']);
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.auto.1']]], 200),
        ]);

        $tpl = WhatsappTemplate::create([
            'company_id' => $this->company->id,
            'code' => 'LEAD_WELCOME',
            'title' => 'Lead Welcome',
            'meta_template_name' => 'lead_welcome_intro',
            'meta_language' => 'en',
            'meta_category' => 'UTILITY',
            'meta_status' => 'pending',
            'template_body' => 'Hello {contact_name} from {company_name}',
            'available_variables' => ['{contact_name}', '{company_name}'],
            'is_active' => true,
        ]);

        $sourceId = DB::table('masters_lead_sources')->insertGetId([
            'company_id' => $this->company->id, 'name' => 'Website Form', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $statusId = DB::table('masters_lead_statuses')->insertGetId([
            'company_id' => $this->company->id, 'name' => 'New Lead', 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Pending -> falls back to text
        $this->actingAs($this->admin);
        $lead1 = app(LeadService::class)->createLead([
            'company_name' => 'Pending Co',
            'contact_name' => 'Amit',
            'phone' => '9811111111',
            'source_id' => $sourceId,
            'status_id' => $statusId,
        ]);
        $this->assertDatabaseHas('whatsapp_messages', ['lead_id' => $lead1->id, 'message_type' => 'text']);

        // Approved -> uses template
        $tpl->update(['meta_status' => 'approved']);
        $lead2 = app(LeadService::class)->createLead([
            'company_name' => 'Approved Co',
            'contact_name' => 'Priya',
            'phone' => '9822222222',
            'source_id' => $sourceId,
            'status_id' => $statusId,
        ]);
        $this->assertDatabaseHas('whatsapp_messages', [
            'lead_id' => $lead2->id,
            'message_type' => 'template',
            'template_name' => 'lead_welcome_intro',
        ]);

        // CampaignService with approved template
        $seg = MarketingSegment::create([
            'company_id' => $this->company->id, 'name' => 'All', 'entity_type' => 'lead', 'filters' => [],
        ]);
        $camp = MarketingCampaign::create([
            'company_id' => $this->company->id,
            'name' => 'WA Promo',
            'channel' => 'whatsapp',
            'target_type' => 'leads',
            'segment_id' => $seg->id,
            'whatsapp_template_id' => $tpl->id,
            'message_body' => 'Hi {contact_name}',
            'created_by' => $this->admin->id,
        ]);
        app(CampaignService::class)->launchCampaign($camp);
        $this->assertSame(2, WhatsappMessage::where('message_type', 'template')->where('template_name', 'lead_welcome_intro')->count() >= 2 ? 2 : 0);
    }

    public function test_webhook_updates_delivery_status_for_template_messages(): void
    {
        $this->enableCloudApi();
        $msg = WhatsappMessage::create([
            'company_id' => $this->company->id,
            'direction' => 'outbound',
            'phone_number' => '919876543210',
            'message_type' => 'template',
            'template_name' => 'lead_welcome_intro',
            'wa_message_id' => 'wamid.tpl.webhook',
            'body' => 'Hello',
            'status' => 'sent',
        ]);

        $payload = json_encode([
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'metadata' => ['phone_number_id' => '9988776655'],
                        'statuses' => [['id' => 'wamid.tpl.webhook', 'status' => 'delivered']],
                    ],
                ]],
            ]],
        ]);
        $sig = 'sha256=' . hash_hmac('sha256', $payload, 'test-secret');

        $this->call('POST', '/webhooks/whatsapp', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $sig,
        ], $payload)->assertOk();

        $this->assertSame('delivered', $msg->fresh()->status);
    }

    public function test_master_data_validates_meta_template_name_and_persists_valid_mapping(): void
    {
        $this->actingAs($this->admin)
            ->post('/masters/whatsapp_templates', [
                'code' => 'QA_BAD',
                'title' => 'Bad Meta Name',
                'meta_template_name' => 'Invalid Name With Spaces',
                'template_body' => 'Hello',
                'is_active' => true,
            ])
            ->assertSessionHasErrors('meta_template_name');

        $this->actingAs($this->admin)
            ->post('/masters/whatsapp_templates', [
                'code' => 'QA_GOOD',
                'title' => 'Good Meta Name',
                'meta_template_name' => 'qa_good_template',
                'meta_language' => 'en',
                'meta_category' => 'UTILITY',
                'meta_status' => 'approved',
                'template_body' => 'Hello {contact_name}',
                'is_active' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('masters_whatsapp_templates', [
            'company_id' => $this->company->id,
            'code' => 'QA_GOOD',
            'meta_template_name' => 'qa_good_template',
            'meta_status' => 'approved',
        ]);
    }

    public function test_whatsapp_send_enforces_rbac_and_tenant_isolation(): void
    {
        $otherCompany = Company::create([
            'name' => 'Other Co',
            'slug' => 'other-co',
            'trade_name' => 'Other',
            'email' => 'sales@other.in',
            'phone' => '9899999998',
            'state_code' => '27',
        ]);
        $otherSrc = DB::table('masters_lead_sources')->insertGetId([
            'company_id' => $otherCompany->id, 'name' => 'Web', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $otherSts = DB::table('masters_lead_statuses')->insertGetId([
            'company_id' => $otherCompany->id, 'name' => 'New', 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $otherLead = Lead::withoutGlobalScopes()->create([
            'company_id' => $otherCompany->id,
            'owner_id' => $this->admin->id,
            'source_id' => $otherSrc,
            'status_id' => $otherSts,
            'lead_code' => 'LD/OTH/0001',
            'company_name' => 'Other Client',
            'contact_name' => 'Bob',
            'phone' => '9899999999',
        ]);

        $this->actingAs($this->viewer)
            ->post('/whatsapp/send', ['phone_number' => '9876543210', 'body' => 'Hi'])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->post('/whatsapp/send', [
                'phone_number' => '9899999999',
                'body' => 'Cross tenant test',
                'lead_id' => $otherLead->id,
            ])
            ->assertSessionHasErrors('lead_id');
    }
}
