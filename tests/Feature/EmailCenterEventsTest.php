<?php

namespace Tests\Feature;

use App\Jobs\SendEmailCenterDispatch;
use App\Models\Company;
use App\Models\EmailAutomationRule;
use App\Models\EmailDispatch;
use App\Models\EmailLog;
use App\Models\EmailRecipientPreference;
use App\Models\Lead;
use App\Models\Order;
use App\Models\OrderArtworkProof;
use App\Models\OrderDispatch;
use App\Models\OrderPayment;
use App\Models\OrderProductionStage;
use App\Models\Quotation;
use App\Models\Customer;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\EmailCenterEventService;
use App\Services\EmailCenterEventResolver;
use App\Services\EmailTemplateRegistry;
use App\Services\EmailCenterManualService;
use App\Services\EmailCenterTemplateService;
use App\Services\EmailMarketingConsent;
use App\Services\EmailService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportException;
use RuntimeException;
use Tests\TestCase;

class EmailCenterEventsTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private User $admin;
    private Lead $lead;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['app.url' => 'https://crm.example.test', 'mail.default' => 'array']);
        $this->company = Company::create(['name' => 'QA Company', 'slug' => 'qa-events',
            'email' => 'company@example.test', 'phone' => '9000000000', 'state_code' => '27']);
        $role = Role::create(['name' => 'super_admin', 'display_name' => 'Super Admin']);
        $this->admin = User::create(['company_id' => $this->company->id, 'role_id' => $role->id,
            'name' => 'QA Admin', 'email' => 'admin@example.test', 'password' => 'test-password', 'status' => 'active']);
        $source = DB::table('masters_lead_sources')->insertGetId(['company_id' => $this->company->id,
            'name' => 'Website', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $status = DB::table('masters_lead_statuses')->insertGetId(['company_id' => $this->company->id,
            'name' => 'New', 'sort_order' => 1, 'is_won' => false, 'is_lost' => false, 'created_at' => now(), 'updated_at' => now()]);
        $this->lead = Lead::create(['company_id' => $this->company->id, 'owner_id' => $this->admin->id,
            'source_id' => $source, 'status_id' => $status,
            'lead_code' => 'LD-QA-1', 'contact_name' => 'QA Contact', 'company_name' => 'QA Customer',
            'phone' => '9000000001', 'email' => 'customer@example.test']);
    }

    private function publish(string $key): int
    {
        $definition = app(\App\Services\EmailTemplateRegistry::class)->definition($key);
        $service = app(EmailCenterTemplateService::class);
        $draft = $service->saveDraft($this->company->id, $key, $definition['subject'], $definition['body'], $this->admin->id);
        return $service->publish($this->company->id, $key, $draft->id, $this->admin->id)->id;
    }

    private function relative(string $url): string
    {
        return parse_url($url, PHP_URL_PATH).'?'.parse_url($url, PHP_URL_QUERY);
    }

    public function test_website_opt_in_requires_confirmation_and_unsubscribe_revokes_it(): void
    {
        $consent = app(EmailMarketingConsent::class);
        $consent->requestWebsiteOptIn($this->company->id, 'customer@example.test');
        $consent->requestWebsiteOptIn($this->company->id, 'customer@example.test');
        $this->assertFalse($consent->allows($this->company->id, 'customer@example.test'));
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $message = $messages->last()->getOriginalMessage();
        $dom = new \DOMDocument();
        @$dom->loadHTML($message->getHtmlBody());
        $url = $dom->getElementsByTagName('a')->item(0)->getAttribute('href');
        $this->assertStringNotContainsString('signature=', EmailLog::firstOrFail()->body_html);
        $this->get($this->relative($url))->assertOk();
        $this->assertFalse($consent->allows($this->company->id, 'customer@example.test'));
        $this->post($this->relative($url))->assertOk();
        $this->assertTrue($consent->allows($this->company->id, 'customer@example.test'));
        $this->post($this->relative($url))->assertStatus(409);
        $prepared = $consent->prepare($this->company->id, 'customer@example.test', '<p>Offers</p>');
        $this->assertNotNull($prepared);
        $unsubscribe = $prepared['sensitive_links'][0];
        $this->post($this->relative($unsubscribe))->assertOk();
        $this->assertFalse($consent->allows($this->company->id, 'customer@example.test'));
        $this->post($this->relative($unsubscribe).'tampered')->assertForbidden();
    }

    public function test_website_opt_in_can_retry_after_smtp_preflight_fails(): void
    {
        $this->mock(EmailService::class, function ($mock) {
            $mock->shouldReceive('resolveMailerName')->once()->andThrow(new RuntimeException('SMTP unavailable'));
            $mock->shouldReceive('sendEmail')->never();
        });

        try {
            app(EmailMarketingConsent::class)->requestWebsiteOptIn($this->company->id, 'customer@example.test');
            $this->fail('Expected the SMTP preflight to fail.');
        } catch (RuntimeException $e) {
            $this->assertSame('SMTP unavailable', $e->getMessage());
        }
        $this->assertDatabaseCount('email_recipient_preferences', 0);

        $this->app->forgetInstance(EmailService::class);
        app(EmailMarketingConsent::class)->requestWebsiteOptIn($this->company->id, 'customer@example.test');
        $this->assertDatabaseHas('email_logs', ['to_email' => 'customer@example.test', 'status' => 'sent']);
        $this->assertFalse(app(EmailMarketingConsent::class)->allows($this->company->id, 'customer@example.test'));
    }

    public function test_rule_requires_dry_run_and_dispatch_is_deduplicated_and_rechecked(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->actingAs($this->admin);
        $this->publish('lead_welcome');
        $rule = ['mode' => 'automatic', 'delay_minutes' => 0, 'timezone' => 'Asia/Kolkata', 'daily_limit' => 10];
        $this->postJson('/email-center/rules/lead_welcome', $rule)->assertUnprocessable();
        $token = $this->postJson('/email-center/rules/lead_welcome/dry-run', ['entity_id' => $this->lead->id])
            ->assertOk()->assertJsonPath('eligible', true)->json('dry_run_token');
        $this->postJson('/email-center/rules/lead_welcome', $rule + ['dry_run_token' => $token, 'activation_confirmed' => true])->assertOk();
        $events = app(EmailCenterEventService::class);
        $events->trigger($this->company->id, 'lead_welcome', $this->lead->id);
        $events->trigger($this->company->id, 'lead_welcome', $this->lead->id);
        $this->assertDatabaseCount('email_dispatches', 1);
        Bus::assertDispatchedTimes(SendEmailCenterDispatch::class, 1);
        $row = EmailDispatch::firstOrFail();
        $events->process($this->company->id, $row->id);
        $this->assertSame('accepted', $row->fresh()->state);
        $events->process($this->company->id, $row->id);
        $this->assertDatabaseCount('email_logs', 1);
    }

    public function test_disabled_rule_suppresses_queued_event(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->publish('lead_welcome');
        $rule = EmailAutomationRule::create(['company_id' => $this->company->id, 'event_key' => 'lead_welcome', 'mode' => 'automatic']);
        $events = app(EmailCenterEventService::class);
        $events->trigger($this->company->id, 'lead_welcome', $this->lead->id);
        $row = EmailDispatch::firstOrFail();
        $rule->update(['mode' => 'off']);
        $events->process($this->company->id, $row->id);
        $this->assertSame('suppressed', $row->fresh()->state);
        $this->assertDatabaseCount('email_logs', 0);
    }

    public function test_manual_published_lead_email_uses_the_queue(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->actingAs($this->admin);
        $version = $this->publish('manual_email');
        $this->getJson('/emails/center-templates?lead_id='.$this->lead->id)
            ->assertOk()->assertJsonPath('templates.0.version_id', $version);
        $payload = ['lead_id' => $this->lead->id, 'to_email' => 'customer@example.test', 'subject' => 'Hello',
            'body_html' => '<p>Hello</p>', 'email_center_version_id' => $version, 'request_id' => (string) Str::uuid()];
        $this->post('/emails/send', $payload)->assertSessionHas('success');
        $row = EmailDispatch::firstOrFail();
        app(EmailCenterManualService::class)->process($this->company->id, $row->id);
        $this->assertSame('accepted', $row->fresh()->state);
        $this->assertDatabaseCount('email_logs', 1);
    }

    public function test_quiet_hours_and_daily_limit_defer_without_sending(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-16 17:30:00', 'UTC'));
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->publish('lead_welcome');
        $rule = EmailAutomationRule::create(['company_id' => $this->company->id, 'event_key' => 'lead_welcome',
            'mode' => 'automatic', 'timezone' => 'Asia/Kolkata', 'quiet_start' => '22:00', 'quiet_end' => '08:00', 'daily_limit' => 1]);
        $events = app(EmailCenterEventService::class);
        $events->trigger($this->company->id, 'lead_welcome', $this->lead->id);
        $row = EmailDispatch::firstOrFail();
        $this->assertSame('2026-12-17 02:30:00', $row->next_attempt_at->format('Y-m-d H:i:s'));
        $events->process($this->company->id, $row->id);
        $this->assertSame('queued', $row->fresh()->state);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-17 02:30:00', 'UTC'));
        $events->process($this->company->id, $row->id);
        $this->assertSame('accepted', $row->fresh()->state);
        $second = $this->lead->replicate(['lead_code']);
        $second->lead_code = 'LD-QA-2';
        $second->save();
        $events->trigger($this->company->id, 'lead_welcome', $second->id);
        $next = EmailDispatch::latest('id')->firstOrFail();
        $events->process($this->company->id, $next->id);
        $this->assertSame('queued', $next->fresh()->state);
        $this->assertTrue($next->fresh()->next_attempt_at->gt(now()));
        $this->assertDatabaseCount('email_logs', 1);
    }

    public function test_preflight_retries_only_transient_connection_errors(): void
    {
        $row = EmailDispatch::create(['company_id' => $this->company->id, 'idempotency_key' => 'qa:retry',
            'event_key' => 'lead_welcome', 'entity_type' => 'lead', 'entity_id' => $this->lead->id,
            'recipient' => 'customer@example.test', 'subject' => 'Test', 'body_html' => '<p>Test</p>',
            'state' => 'sending', 'attempts' => 1]);
        EmailCenterEventService::preflightFailed($row, new TransportException('Connection refused'));
        $this->assertSame('queued', $row->fresh()->state);
        $this->assertTrue($row->fresh()->next_attempt_at->gt(now()));
        $row->update(['state' => 'sending', 'attempts' => 3]);
        EmailCenterEventService::preflightFailed($row, new TransportException('Connection refused'));
        $this->assertSame('failed', $row->fresh()->state);
        $row->update(['state' => 'sending', 'attempts' => 1]);
        EmailCenterEventService::preflightFailed($row, new TransportException('TLS certificate error'));
        $this->assertSame('failed', $row->fresh()->state);
    }

    public function test_admin_cannot_grant_marketing_consent_and_history_filters_dispatches(): void
    {
        $this->actingAs($this->admin);
        $this->postJson('/email-center/preferences', ['email' => 'customer@example.test', 'purpose' => 'marketing',
            'state' => 'consented', 'source' => 'admin'])->assertUnprocessable();
        $this->postJson('/email-center/preferences/lookup', ['email' => 'customer@example.test', 'purpose' => 'marketing'])
            ->assertOk()->assertJsonPath('state', 'unknown');
        $this->postJson('/email-center/rules/payment_request', ['mode' => 'manual', 'delay_minutes' => 0,
            'timezone' => 'Asia/Kolkata'])->assertUnprocessable();
        $this->assertFalse(app(EmailMarketingConsent::class)->allows($this->company->id, 'customer@example.test'));
        $this->get('/email-center?tab=history&dispatch_state=failed&dispatch_event=lead_welcome')
            ->assertOk()->assertInertia(fn ($page) => $page->where('dispatchFilters.state', 'failed')->has('dispatchPage.data', 0));
    }

    public function test_artwork_revision_queues_only_after_a_valid_transition(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $customer = Customer::create(['company_id' => $this->company->id, 'customer_code' => 'CU-QA-1',
            'company_name' => 'QA Customer', 'contact_person' => 'QA Contact', 'email' => 'customer@example.test', 'phone' => '9000000001']);
        $order = Order::create(['company_id' => $this->company->id, 'customer_id' => $customer->id,
            'created_by_id' => $this->admin->id, 'order_number' => 'ORD-QA-1', 'order_type' => 'stock', 'status' => 'confirmed']);
        $proof = OrderArtworkProof::create(['company_id' => $this->company->id, 'order_id' => $order->id,
            'uploaded_by_id' => $this->admin->id, 'title' => 'QA proof', 'version_number' => 1, 'status' => 'shared']);
        $this->publish('artwork_decision');
        EmailAutomationRule::create(['company_id' => $this->company->id, 'event_key' => 'artwork_decision', 'mode' => 'automatic']);
        $service = app(OrderService::class);
        $service->rejectArtworkProof($proof, 'Change the layout');
        $this->assertSame('rejected', $proof->fresh()->status);
        $row = EmailDispatch::firstOrFail();
        $this->assertSame('artwork_decision', $row->event_key);
        app(EmailCenterEventService::class)->process($this->company->id, $row->id);
        $this->assertSame('accepted', $row->fresh()->state);
    }

    public function test_password_broker_rejects_invalid_and_reused_tokens(): void
    {
        $token = Password::broker()->createToken($this->admin);
        $credentials = ['email' => $this->admin->email, 'password' => 'NewTestPassword!123',
            'password_confirmation' => 'NewTestPassword!123', 'token' => 'invalid'];
        $reset = function ($user, $password) { $user->forceFill(['password' => Hash::make($password)])->save(); };
        $this->assertSame(Password::INVALID_TOKEN, Password::reset($credentials, $reset));
        $credentials['token'] = $token;
        $this->assertSame(Password::PASSWORD_RESET, Password::reset($credentials, $reset));
        $this->assertSame(Password::INVALID_TOKEN, Password::reset($credentials, $reset));
        $this->assertTrue(Hash::check('NewTestPassword!123', $this->admin->fresh()->password));
    }

    public function test_rolled_back_business_event_does_not_queue(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->publish('lead_welcome');
        EmailAutomationRule::create(['company_id' => $this->company->id, 'event_key' => 'lead_welcome', 'mode' => 'automatic']);
        DB::beginTransaction();
        app(EmailCenterEventService::class)->trigger($this->company->id, 'lead_welcome', $this->lead->id);
        DB::rollBack();
        $this->assertDatabaseCount('email_dispatches', 0);
        Bus::assertNothingDispatched();
    }

    public function test_marketing_event_is_suppressed_without_verified_consent(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $customer = Customer::create(['company_id' => $this->company->id, 'customer_code' => 'CU-QA-2',
            'company_name' => 'QA Customer', 'contact_person' => 'QA Contact', 'email' => 'customer@example.test', 'phone' => '9000000001']);
        $order = Order::create(['company_id' => $this->company->id, 'customer_id' => $customer->id,
            'created_by_id' => $this->admin->id, 'order_number' => 'ORD-QA-2', 'order_type' => 'stock',
            'status' => 'delivered', 'delivered_at' => now()]);
        $this->publish('feedback');
        EmailAutomationRule::create(['company_id' => $this->company->id, 'event_key' => 'feedback', 'mode' => 'automatic']);
        $events = app(EmailCenterEventService::class);
        $events->trigger($this->company->id, 'feedback', $order->id);
        $row = EmailDispatch::firstOrFail();
        $events->process($this->company->id, $row->id);
        $this->assertSame('suppressed', $row->fresh()->state);
        $this->assertDatabaseCount('email_logs', 0);
    }

    public function test_saved_off_rule_does_not_fall_back_to_legacy_welcome_email(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        \App\Models\Setting::create(['company_id' => $this->company->id, 'group' => 'general',
            'key' => 'auto_send_lead_welcome', 'value' => '1']);
        EmailAutomationRule::create(['company_id' => $this->company->id, 'event_key' => 'lead_welcome', 'mode' => 'off']);
        app(\App\Services\LeadService::class)->createLead([
            'company_id' => $this->company->id, 'source_id' => $this->lead->source_id, 'status_id' => $this->lead->status_id,
            'owner_id' => $this->admin->id, 'contact_name' => 'Second Contact', 'company_name' => 'Second Customer',
            'phone' => '9000000002', 'email' => 'second@example.test',
        ]);
        $this->assertDatabaseCount('email_logs', 0);
        $this->assertDatabaseCount('email_dispatches', 0);
    }

    public function test_explicit_center_permissions_override_legacy_settings_access(): void
    {
        $role = Role::create(['name' => 'qa_editor', 'display_name' => 'QA Editor']);
        $user = User::create(['company_id' => $this->company->id, 'role_id' => $role->id,
            'name' => 'QA Editor', 'email' => 'editor@example.test', 'password' => 'test-password', 'status' => 'active']);
        foreach ([['settings', 'view', 'company'], ['settings', 'update', 'company'], ['email', 'view', 'company'],
            ['email_center', 'view', 'company'], ['email_publish', 'update', 'none'], ['email_smtp', 'update', 'none']] as [$module, $action, $scope]) {
            Permission::create(['role_id' => $role->id, 'module' => $module, 'action' => $action, 'scope' => $scope]);
        }
        $this->actingAs($user)->get('/email-center')->assertOk()->assertInertia(fn ($page) => $page->where('canPublish', false)->where('canTest', false));
        $this->postJson('/email-center/templates/lead_welcome/publish', ['version_id' => 1])->assertForbidden();
        $this->postJson('/settings/company/check-email')->assertForbidden();
        $this->postJson('/settings/company', ['smtp_enabled' => true])->assertForbidden();
    }

    public function test_preview_test_requires_confirmation_and_uses_only_sample_data(): void
    {
        $this->actingAs($this->admin);
        $payload = ['key' => 'quotation_pdf', 'recipient' => 'test@example.test'];
        $this->postJson('/email-center/test', $payload)->assertUnprocessable();
        $this->postJson('/email-center/test', $payload + ['confirmed' => true])->assertOk();
        $log = EmailLog::firstOrFail();
        $this->assertStringStartsWith('TEST:', $log->subject);
        $this->assertNull($log->quotation_id);
        $this->assertStringContainsString('sample data only', $log->body_html);
        $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage()->getAttachments());
    }

    public function test_event_sources_render_and_block_unapproved_or_terminal_states(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $company = $this->company->id;
        $resolver = app(EmailCenterEventResolver::class);
        $registry = app(EmailTemplateRegistry::class);
        $events = app(EmailCenterEventService::class);
        $check = function (string $key, int $id, string $context = '') use ($resolver, $registry, $events, $company) {
            $result = $resolver->resolve($company, $key, $id, $context);
            $this->assertNotNull($result, $key.' should resolve');
            $rendered = $registry->preview($key);
            $definition = $registry->definition($key);
            $actual = $registry->render($key, $definition['subject'], $definition['body'], $result['values']);
            $this->assertStringNotContainsString('{{', $actual['body_html']);
            $this->assertNotEmpty($rendered['subject']);

            $this->publish($key);
            $rule = EmailAutomationRule::updateOrCreate(['company_id' => $company, 'event_key' => $key], ['mode' => 'automatic']);
            $before = EmailDispatch::count();
            $events->trigger($company, $key, $id, $context);
            $events->trigger($company, $key, $id, $context);
            $this->assertSame($before + 1, EmailDispatch::count(), $key);
            $row = EmailDispatch::latest('id')->firstOrFail();
            $rule->update(['mode' => 'off']);
            $events->process($company, $row->id);
            $this->assertSame('suppressed', $row->fresh()->state, $key);
        };
        $this->lead->update(['next_followup_at' => now()->subHour(), 'last_contacted_at' => now()->subDays(4)]);
        foreach (['lead_welcome', 'website_acknowledgement', 'website_staff_alert'] as $key) $check($key, $this->lead->id);
        $check('lead_followup', $this->lead->id, $this->lead->fresh()->next_followup_at->format('YmdHi'));
        $check('lead_escalation', $this->lead->id, '3d');
        $quote = Quotation::create(['company_id' => $company, 'lead_id' => $this->lead->id, 'created_by_id' => $this->admin->id,
            'quotation_number' => 'QT-QA-MATRIX', 'acceptance_token' => 'qa-matrix-token', 'internal_approval_status' => 'not_required',
            'customer_acceptance' => 'sent', 'sent_at' => now()->subDays(16), 'valid_until' => now()->addDays(2)]);
        foreach (['3d', '7d', '15d'] as $context) $check('quotation_followup', $quote->id, $context);
        $check('quotation_rejected_expiring', $quote->id, 'expiring');
        $quote->update(['customer_acceptance' => 'accepted', 'accepted_at' => now()]);
        $check('quotation_accepted', $quote->id);
        $this->assertNull($resolver->resolve($company, 'quotation_followup', $quote->id, '3d'));
        $quote->update(['customer_acceptance' => 'rejected']);
        $check('quotation_rejected_expiring', $quote->id, 'rejected');

        $customer = Customer::create(['company_id' => $company, 'customer_code' => 'CU-QA-MATRIX', 'company_name' => 'QA Customer',
            'contact_person' => 'QA Contact', 'email' => 'customer@example.test', 'phone' => '9000000001']);
        $order = Order::create(['company_id' => $company, 'customer_id' => $customer->id, 'created_by_id' => $this->admin->id,
            'order_number' => 'ORD-QA-MATRIX', 'order_type' => 'stock', 'status' => 'confirmed', 'confirmed_at' => now(), 'total_amount' => 100]);
        $check('order_confirmation', $order->id);
        $order->update(['status' => 'ready_for_dispatch']);
        $check('ready_dispatch', $order->id);
        $order->update(['status' => 'delivered', 'delivered_at' => now()]);
        $check('delivery_confirmation', $order->id);
        $check('feedback', $order->id);
        $order->update(['delivered_at' => now()->subDays(91)]);
        $check('reorder_reminder', $customer->id, (string) $order->id);

        $stageId = DB::table('masters_production_stages')->insertGetId(['company_id' => $company, 'stage_code' => 'QA', 'name' => 'QA stage']);
        $stage = OrderProductionStage::create(['company_id' => $company, 'order_id' => $order->id,
            'production_stage_id' => $stageId, 'stage_name' => 'QA stage', 'status' => 'completed']);
        $this->assertNull($resolver->resolve($company, 'production_update', $stage->id));
        config(['email_center.customer_production_stage_ids.'.$company => [$stageId]]);
        $check('production_update', $stage->id);
        $proof = OrderArtworkProof::create(['company_id' => $company, 'order_id' => $order->id, 'uploaded_by_id' => $this->admin->id,
            'title' => 'QA proof', 'version_number' => 1, 'status' => 'approved']);
        $check('artwork_decision', $proof->id);
        $proof->update(['status' => 'rejected']);
        $check('artwork_decision', $proof->id, 'rejected');
        $dispatch = OrderDispatch::create(['company_id' => $company, 'order_id' => $order->id, 'created_by_id' => $this->admin->id,
            'challan_number' => 'CH-QA-MATRIX', 'dispatch_date' => today(), 'courier_name' => 'QA Carrier', 'status' => 'dispatched',
            'tracking_number' => 'QA-123', 'tracking_url' => 'https://tracking.example.test/QA-123']);
        config(['email_center.tracking_hosts' => ['tracking.example.test']]);
        $check('dispatch_tracking', $dispatch->id);
        $payment = OrderPayment::create(['company_id' => $company, 'order_id' => $order->id, 'recorded_by_id' => $this->admin->id,
            'receipt_number' => 'PAY-QA-MATRIX', 'amount' => 100, 'payment_date' => today()]);
        $check('payment_received', $payment->id);
        $order->update(['status' => 'cancelled']);
        $check('order_cancelled', $order->id);
        $this->assertNull($resolver->resolve($company, 'payment_received', $payment->id));
        $this->assertNull($resolver->resolve($company + 10000, 'lead_welcome', $this->lead->id));
    }

    public function test_quotation_scan_queues_each_due_milestone_once_and_stops_after_acceptance(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->publish('quotation_followup');
        $rule = EmailAutomationRule::create(['company_id' => $this->company->id, 'event_key' => 'quotation_followup',
            'mode' => 'automatic', 'timezone' => 'UTC', 'daily_limit' => 10]);
        DB::table('email_automation_rules')->where('id', $rule->id)->update(['updated_at' => now()->subDays(20)]);
        $quotes = [];
        foreach ([4, 8, 16] as $days) {
            $quotes[] = Quotation::create(['company_id' => $this->company->id, 'lead_id' => $this->lead->id,
                'created_by_id' => $this->admin->id, 'quotation_number' => 'QT-QA-'.$days,
                'acceptance_token' => 'qa-token-'.$days, 'internal_approval_status' => 'not_required',
                'customer_acceptance' => 'sent', 'sent_at' => now()->subDays($days), 'valid_until' => now()->addDays(5)]);
        }
        $events = app(EmailCenterEventService::class);
        $events->scanDue($this->company->id, 'quotation_followup');
        $events->scanDue($this->company->id, 'quotation_followup');
        $this->assertDatabaseCount('email_dispatches', 3);
        $this->assertEqualsCanonicalizing(['3d', '7d', '15d'], EmailDispatch::all()->pluck('attachment_refs.context')->all());
        $quotes[0]->update(['customer_acceptance' => 'accepted', 'accepted_at' => now()]);
        $row = EmailDispatch::where('entity_id', $quotes[0]->id)->firstOrFail();
        $events->process($this->company->id, $row->id);
        $this->assertSame('suppressed', $row->fresh()->state);
        $this->assertDatabaseCount('email_logs', 0);
    }

    public function test_rescheduled_followup_and_recent_contact_stop_queued_reminders(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->lead->update(['next_followup_at' => now()->subHour(), 'last_contacted_at' => now()->subDays(4)]);
        $events = app(EmailCenterEventService::class);
        foreach (['lead_followup', 'lead_escalation'] as $key) {
            $this->publish($key);
            EmailAutomationRule::create(['company_id' => $this->company->id, 'event_key' => $key, 'mode' => 'automatic']);
        }
        $events->trigger($this->company->id, 'lead_followup', $this->lead->id, $this->lead->fresh()->next_followup_at->format('YmdHi'));
        $events->trigger($this->company->id, 'lead_escalation', $this->lead->id, '3d');
        $this->assertDatabaseCount('email_dispatches', 2);

        $this->lead->update(['next_followup_at' => now()->addDay(), 'last_contacted_at' => now()]);
        foreach (EmailDispatch::all() as $row) {
            $events->process($this->company->id, $row->id);
            $this->assertSame('suppressed', $row->fresh()->state);
        }
        $this->assertDatabaseCount('email_logs', 0);
    }

    public function test_quotation_followups_stop_after_rejection_or_expiry(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->publish('quotation_followup');
        EmailAutomationRule::create(['company_id' => $this->company->id, 'event_key' => 'quotation_followup', 'mode' => 'automatic']);
        $events = app(EmailCenterEventService::class);
        foreach (['rejected', 'expired', 'past_validity'] as $state) {
            $quote = Quotation::create(['company_id' => $this->company->id, 'lead_id' => $this->lead->id,
                'created_by_id' => $this->admin->id, 'quotation_number' => 'QT-QA-'.$state,
                'acceptance_token' => 'qa-'.$state, 'internal_approval_status' => 'not_required',
                'customer_acceptance' => 'sent', 'sent_at' => now()->subDays(4), 'valid_until' => today()->addDays(5)]);
            $events->trigger($this->company->id, 'quotation_followup', $quote->id, '3d');
            $row = EmailDispatch::where('entity_id', $quote->id)->firstOrFail();
            $quote->update($state === 'past_validity' ? ['valid_until' => today()->subDay()] : ['customer_acceptance' => $state]);
            $events->process($this->company->id, $row->id);
            $this->assertSame('suppressed', $row->fresh()->state, $state);
        }
        $this->assertDatabaseCount('email_logs', 0);
    }

    public function test_unsubscribe_after_queue_stops_feedback_email(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $customer = Customer::create(['company_id' => $this->company->id, 'customer_code' => 'CU-QA-STOP',
            'company_name' => 'QA Customer', 'contact_person' => 'QA Contact', 'email' => 'customer@example.test', 'phone' => '9000000001']);
        $order = Order::create(['company_id' => $this->company->id, 'customer_id' => $customer->id,
            'created_by_id' => $this->admin->id, 'order_number' => 'ORD-QA-STOP', 'order_type' => 'stock',
            'status' => 'delivered', 'delivered_at' => now()]);
        $hash = EmailRecipientPreference::hashAddress($customer->email);
        EmailRecipientPreference::create(['company_id' => $this->company->id, 'recipient_hash' => $hash,
            'channel' => 'email', 'purpose' => 'marketing', 'state' => 'consented', 'source' => 'website_confirmed', 'recorded_at' => now()]);
        $this->publish('feedback');
        EmailAutomationRule::create(['company_id' => $this->company->id, 'event_key' => 'feedback', 'mode' => 'automatic']);
        $events = app(EmailCenterEventService::class);
        $events->trigger($this->company->id, 'feedback', $order->id);
        $row = EmailDispatch::firstOrFail();

        app(EmailMarketingConsent::class)->unsubscribe($this->company->id, $hash);
        $events->process($this->company->id, $row->id);
        $this->assertSame('suppressed', $row->fresh()->state);
        $this->assertDatabaseCount('email_logs', 0);
    }

    public function test_queued_events_stop_when_their_source_state_changes(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $company = $this->company->id;
        $events = app(EmailCenterEventService::class);
        $resolver = app(EmailCenterEventResolver::class);
        $stop = function (string $key, int $id, callable $change, string $context = '') use ($company, $events, $resolver) {
            $this->publish($key);
            EmailAutomationRule::updateOrCreate(['company_id' => $company, 'event_key' => $key], ['mode' => 'automatic']);
            $count = EmailDispatch::count();
            $events->trigger($company, $key, $id, $context);
            $this->assertSame($count + 1, EmailDispatch::count(), $key);
            $row = EmailDispatch::latest('id')->firstOrFail();
            $change();
            $this->assertNull($resolver->resolve($company, $key, $id, $context), $key);
            $events->process($company, $row->id);
            $this->assertSame('suppressed', $row->fresh()->state, $key);
        };

        $stop('lead_welcome', $this->lead->id, fn () => $this->lead->update(['email' => 'invalid']));
        $this->lead->update(['email' => 'customer@example.test']);
        foreach (['website_acknowledgement', 'website_staff_alert'] as $key) {
            $source = DB::table('masters_lead_sources')->where('id', $this->lead->source_id);
            $stop($key, $this->lead->id, fn () => $source->update(['name' => 'Other']));
            $source->update(['name' => 'Website']);
        }
        $this->lead->update(['next_followup_at' => now()->subHour(), 'last_contacted_at' => now()->subDays(4)]);
        $context = $this->lead->fresh()->next_followup_at->format('YmdHi');
        $stop('lead_followup', $this->lead->id, fn () => $this->lead->update(['won_at' => now()]), $context);
        $this->lead->update(['won_at' => null]);
        $stop('lead_escalation', $this->lead->id, fn () => $this->lead->update(['lost_at' => now()]), '3d');

        $quote = Quotation::create(['company_id' => $company, 'lead_id' => $this->lead->id,
            'created_by_id' => $this->admin->id, 'quotation_number' => 'QT-QA-STATE', 'acceptance_token' => 'qa-state',
            'internal_approval_status' => 'not_required', 'customer_acceptance' => 'sent',
            'sent_at' => now()->subDays(4), 'valid_until' => today()->addDays(2)]);
        $stop('quotation_rejected_expiring', $quote->id, fn () => $quote->update(['valid_until' => today()->addDays(10)]), 'expiring');
        $quote->update(['customer_acceptance' => 'rejected']);
        $stop('quotation_rejected_expiring', $quote->id, fn () => $quote->update(['customer_acceptance' => 'accepted']), 'rejected');
        $quote->update(['customer_acceptance' => 'accepted', 'accepted_at' => now()]);
        $stop('quotation_accepted', $quote->id, fn () => $quote->update(['customer_acceptance' => 'rejected']));

        $customer = Customer::create(['company_id' => $company, 'customer_code' => 'CU-QA-STATE',
            'company_name' => 'QA Customer', 'contact_person' => 'QA Contact', 'email' => 'customer@example.test', 'phone' => '9000000001']);
        EmailRecipientPreference::create(['company_id' => $company, 'recipient_hash' => EmailRecipientPreference::hashAddress($customer->email),
            'channel' => 'email', 'purpose' => 'marketing', 'state' => 'consented', 'source' => 'website_confirmed', 'recorded_at' => now()]);
        $order = Order::create(['company_id' => $company, 'customer_id' => $customer->id, 'created_by_id' => $this->admin->id,
            'order_number' => 'ORD-QA-STATE', 'order_type' => 'stock', 'status' => 'confirmed', 'confirmed_at' => now()]);
        $order->update(['status' => 'cancelled']);
        $stop('order_cancelled', $order->id, fn () => $order->update(['status' => 'confirmed']));
        $stop('order_confirmation', $order->id, fn () => $order->update(['status' => 'cancelled']));
        $order->update(['status' => 'ready_for_dispatch']);
        $stop('ready_dispatch', $order->id, fn () => $order->update(['status' => 'cancelled']));
        foreach (['delivery_confirmation', 'feedback'] as $key) {
            $order->update(['status' => 'delivered', 'delivered_at' => now()]);
            $stop($key, $order->id, fn () => $order->update(['status' => 'cancelled']));
        }
        $order->update(['status' => 'confirmed']);
        $stageId = DB::table('masters_production_stages')->insertGetId(['company_id' => $company, 'stage_code' => 'QA', 'name' => 'QA stage']);
        config(['email_center.customer_production_stage_ids.'.$company => [$stageId], 'email_center.tracking_hosts' => ['tracking.example.test']]);
        $stage = OrderProductionStage::create(['company_id' => $company, 'order_id' => $order->id,
            'production_stage_id' => $stageId, 'stage_name' => 'QA stage', 'status' => 'completed']);
        $stop('production_update', $stage->id, fn () => $order->update(['status' => 'cancelled']));
        $order->update(['status' => 'confirmed']);
        $proof = OrderArtworkProof::create(['company_id' => $company, 'order_id' => $order->id, 'uploaded_by_id' => $this->admin->id,
            'title' => 'QA proof', 'version_number' => 1, 'status' => 'approved']);
        $stop('artwork_decision', $proof->id, fn () => $order->update(['status' => 'cancelled']));
        $order->update(['status' => 'confirmed']);
        $dispatch = OrderDispatch::create(['company_id' => $company, 'order_id' => $order->id, 'created_by_id' => $this->admin->id,
            'challan_number' => 'CH-QA-STATE', 'dispatch_date' => today(), 'courier_name' => 'QA Carrier', 'status' => 'dispatched',
            'tracking_number' => 'QA-123', 'tracking_url' => 'https://tracking.example.test/QA-123']);
        $stop('dispatch_tracking', $dispatch->id, fn () => $order->update(['status' => 'cancelled']));
        $order->update(['status' => 'confirmed']);
        $payment = OrderPayment::create(['company_id' => $company, 'order_id' => $order->id, 'recorded_by_id' => $this->admin->id,
            'receipt_number' => 'PAY-QA-STATE', 'amount' => 100, 'payment_date' => today()]);
        $stop('payment_received', $payment->id, fn () => $order->update(['status' => 'cancelled']));
        $order->update(['status' => 'delivered', 'delivered_at' => now()->subDays(91)]);
        $stop('reorder_reminder', $customer->id, fn () => Order::create(['company_id' => $company, 'customer_id' => $customer->id,
            'created_by_id' => $this->admin->id, 'order_number' => 'ORD-QA-NEW', 'order_type' => 'stock', 'status' => 'confirmed']), (string) $order->id);
        $this->assertDatabaseCount('email_logs', 0);
    }
}
