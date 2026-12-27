<?php

namespace Tests\Feature;

use App\Jobs\SendEmailCenterDispatch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\EmailDispatch;
use App\Models\EmailLog;
use App\Models\EmailRecipientPreference;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\User;
use App\Services\EmailCenterDispatchService;
use App\Services\EmailCenterTemplateService;
use App\Services\EmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmailCenterPublishingDispatchTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private User $admin;
    private Quotation $quote;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['mail.default' => 'array']);
        $this->company = Company::create(['name' => 'QA Company', 'slug' => 'qa-company',
            'email' => 'qa@example.test', 'phone' => '9000000000', 'state_code' => '27']);
        $role = Role::create(['name' => 'super_admin', 'display_name' => 'Super Admin']);
        $this->admin = User::create(['company_id' => $this->company->id, 'role_id' => $role->id,
            'name' => 'QA Admin', 'email' => 'admin@example.test', 'password' => 'test-password', 'status' => 'active']);
        $customer = Customer::create(['company_id' => $this->company->id, 'customer_code' => 'QA-C1',
            'company_name' => 'QA Customer', 'contact_person' => 'QA Contact', 'phone' => '9000000000', 'email' => 'customer@example.test',
            'state_code' => '27', 'account_owner_id' => $this->admin->id, 'status' => 'active']);
        $this->quote = Quotation::create(['company_id' => $this->company->id, 'customer_id' => $customer->id,
            'created_by_id' => $this->admin->id, 'quotation_number' => 'QT/QA/001',
            'acceptance_token' => 'synthetic-quote-token', 'internal_approval_status' => 'not_required',
            'customer_acceptance' => 'sent', 'valid_until' => today()->addDays(10), 'total_amount' => 100]);
    }

    private function publish(): int
    {
        $service = app(EmailCenterTemplateService::class);
        $draft = $service->saveDraft($this->company->id, 'quotation_pdf', 'Quotation {{quotation_number}}',
            '<p>Dear {{customer_name}}, quotation {{quotation_number}} for {{amount}} from {{company_name}}.</p>', $this->admin->id);

        return $service->publish($this->company->id, 'quotation_pdf', $draft->id, $this->admin->id)->id;
    }

    private function payload(int $version): array
    {
        return ['to_email' => 'customer@example.test', 'subject' => 'Quotation QT/QA/001',
            'body_html' => '<p>Quotation attached.</p>', 'quotation_id' => $this->quote->id,
            'attach_quotation_pdf' => true, 'email_center_version_id' => $version, 'request_id' => (string) Str::uuid()];
    }

    public function test_versions_are_published_and_restored_as_new_drafts(): void
    {
        $this->actingAs($this->admin);
        $first = $this->publish();
        $service = app(EmailCenterTemplateService::class);
        $draft = $service->saveDraft($this->company->id, 'quotation_pdf', 'New subject', '<p>New body</p>', $this->admin->id);
        $this->assertSame($first, $service->published($this->company->id, 'quotation_pdf')->id);
        $service->publish($this->company->id, 'quotation_pdf', $draft->id, $this->admin->id);
        $restored = $service->restoreDraft($this->company->id, 'quotation_pdf', $first, $this->admin->id);
        $this->assertSame('draft', $restored->state);
        $this->assertSame(3, (int) $restored->version_number);
        $this->assertSame($draft->id, $service->published($this->company->id, 'quotation_pdf')->id);
        $this->postJson('/email-center/templates/password_reset/draft', ['subject' => 'X', 'body' => '<p>X</p>'])
            ->assertUnprocessable();
        $this->getJson('/emails/quotation-template/'.$this->quote->id)->assertOk()
            ->assertJsonPath('template.version_id', $draft->id);
    }

    public function test_quotation_dispatch_is_idempotent_and_sends_one_pdf_using_the_array_transport(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->actingAs($this->admin);
        $payload = $this->payload($this->publish());
        $this->from('/quotations')->post('/emails/send', $payload)->assertSessionHas('success');
        $this->from('/quotations')->post('/emails/send', $payload)->assertSessionHas('success');
        $this->assertDatabaseCount('email_dispatches', 1);
        Bus::assertDispatchedTimes(SendEmailCenterDispatch::class, 1);
        $dispatch = EmailDispatch::firstOrFail();
        $service = app(EmailCenterDispatchService::class);
        $service->process($this->company->id, $dispatch->id);
        $service->process($this->company->id, $dispatch->id);
        $this->assertSame('accepted', $dispatch->fresh()->state);
        $this->assertSame(1, (int) $dispatch->fresh()->attempts);
        $message = Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertStringContainsString('Quotation attached.', $message->getHtmlBody());
        $this->assertStringContainsString('Quotation attached.', $message->getTextBody());
        $this->assertCount(1, $message->getAttachments());
        $this->assertSame('pdf', $message->getAttachments()[0]->getMediaSubtype());
        $this->assertNotNull($this->quote->fresh()->sent_at);
        $this->assertDatabaseCount('email_logs', 1);
    }

    public function test_suppressed_recipient_does_not_send(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->actingAs($this->admin);
        $this->post('/emails/send', $this->payload($this->publish()))->assertSessionHas('success');
        $dispatch = EmailDispatch::firstOrFail();
        EmailRecipientPreference::create(['company_id' => $this->company->id,
            'recipient_hash' => EmailRecipientPreference::hashAddress('CUSTOMER@example.test'),
            'channel' => 'email', 'purpose' => 'transactional', 'state' => 'suppressed',
            'source' => 'test', 'recorded_at' => now(), 'recorded_by' => $this->admin->id]);
        app(EmailCenterDispatchService::class)->process($this->company->id, $dispatch->id);
        $this->assertSame('suppressed', $dispatch->fresh()->state);
        $this->assertDatabaseCount('email_logs', 0);
        $this->postJson('/email-center/dispatches/'.$dispatch->id.'/retry')->assertUnprocessable();
    }

    public function test_expired_quotation_is_suppressed_before_transport(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->actingAs($this->admin);
        $this->post('/emails/send', $this->payload($this->publish()))->assertSessionHas('success');
        $dispatch = EmailDispatch::firstOrFail();
        $this->quote->update(['valid_until' => today()->subDay()]);
        app(EmailCenterDispatchService::class)->process($this->company->id, $dispatch->id);
        $this->assertSame('suppressed', $dispatch->fresh()->state);
        $this->assertDatabaseCount('email_logs', 0);
    }

    public function test_suppressed_cc_is_not_sent(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->actingAs($this->admin);
        $payload = $this->payload($this->publish());
        $payload['cc_email'] = 'copy@example.test';
        $this->post('/emails/send', $payload)->assertSessionHas('success');
        EmailRecipientPreference::create(['company_id' => $this->company->id,
            'recipient_hash' => EmailRecipientPreference::hashAddress('copy@example.test'),
            'channel' => 'email', 'purpose' => 'transactional', 'state' => 'suppressed',
            'source' => 'test', 'recorded_at' => now(), 'recorded_by' => $this->admin->id]);
        $dispatch = EmailDispatch::firstOrFail();
        app(EmailCenterDispatchService::class)->process($this->company->id, $dispatch->id);
        $this->assertSame('suppressed', $dispatch->fresh()->state);
        $this->assertDatabaseCount('email_logs', 0);
    }

    public function test_changed_quotation_is_suppressed_before_transport(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->actingAs($this->admin);
        $this->post('/emails/send', $this->payload($this->publish()))->assertSessionHas('success');
        $dispatch = EmailDispatch::firstOrFail();
        $this->quote->update(['total_amount' => 200]);
        app(EmailCenterDispatchService::class)->process($this->company->id, $dispatch->id);
        $this->assertSame('suppressed', $dispatch->fresh()->state);
        $this->assertDatabaseCount('email_logs', 0);
    }

    public function test_public_quotation_links_in_subject_are_rejected(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->actingAs($this->admin);
        $payload = $this->payload($this->publish());
        $payload['subject'] = 'Quotation https://example.test/q/synthetic-token';
        $this->from('/quotations')->post('/emails/send', $payload)->assertSessionHasErrors('quotation_id');
        $this->assertDatabaseCount('email_dispatches', 0);
        Bus::assertNotDispatched(SendEmailCenterDispatch::class);
    }

    public function test_editable_templates_keep_required_links(): void
    {
        $service = app(EmailCenterTemplateService::class);
        $version = $service->saveDraft($this->company->id, 'marketing_campaign', '{{campaign_name}}',
            '<p>{{customer_name}}</p><p><a href="{{unsubscribe_url}}">Unsubscribe</a></p>', $this->admin->id);
        $this->assertSame('draft', $version->state);
        $this->actingAs($this->admin)->postJson('/email-center/templates/marketing_campaign/draft', [
            'subject' => '{{campaign_name}}',
            'body' => '<p>{{customer_name}}</p><p><a href="{{unsubscribe_url}}">Unsubscribe</a></p>',
        ])->assertCreated();
        $this->assertStringContainsString('href="{{unsubscribe_url}}"', $version->fresh()->body_html);
        $this->expectException(\InvalidArgumentException::class);
        $service->saveDraft($this->company->id, 'marketing_campaign', '{{unsubscribe_url}}',
            '<p>No unsubscribe link</p>', $this->admin->id);
    }

    public function test_rolled_back_dispatch_is_not_queued_and_foreign_company_cannot_read_versions(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->actingAs($this->admin);
        $version = $this->publish();
        $payload = $this->payload($version);
        DB::beginTransaction();
        try {
            app(EmailCenterDispatchService::class)->enqueueQuotation(
                $this->company->id, $this->admin->id, $version, $payload['request_id'], $payload
            );
        } finally {
            DB::rollBack();
        }
        Bus::assertNotDispatched(SendEmailCenterDispatch::class);
        $this->assertDatabaseCount('email_dispatches', 0);

        $other = Company::create(['name' => 'Other', 'slug' => 'other', 'email' => 'other@example.test', 'phone' => '9000000001']);
        $otherUser = User::create(['company_id' => $other->id, 'role_id' => $this->admin->role_id,
            'name' => 'Other Admin', 'email' => 'other-admin@example.test', 'password' => 'test-password', 'status' => 'active']);
        $this->actingAs($otherUser)->getJson('/email-center/templates/quotation_pdf')->assertOk()->assertJsonCount(0, 'versions');
        $this->getJson('/emails/quotation-template/'.$this->quote->id)->assertNotFound();
        $this->postJson('/email-center/templates/quotation_pdf/publish', ['version_id' => $version])->assertNotFound();
    }

    public function test_only_preflight_failures_can_be_requeued_with_an_attempt_limit(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->actingAs($this->admin);
        $this->post('/emails/send', $this->payload($this->publish()))->assertSessionHas('success');
        $dispatch = EmailDispatch::firstOrFail();
        $dispatch->update(['state' => 'failed', 'error_code' => 'preflight_failed', 'attempts' => 1]);
        $this->postJson('/email-center/dispatches/'.$dispatch->id.'/retry')->assertOk();
        $this->assertSame('queued', $dispatch->fresh()->state);
        $dispatch->update(['state' => 'failed', 'attempts' => 3]);
        $this->postJson('/email-center/dispatches/'.$dispatch->id.'/retry')->assertUnprocessable();
    }

    public function test_uncertain_transport_is_never_requeued(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->actingAs($this->admin);
        $this->post('/emails/send', $this->payload($this->publish()))->assertSessionHas('success');
        $dispatch = EmailDispatch::firstOrFail();
        $this->mock(EmailService::class, function ($mock) {
            $mock->shouldReceive('resolveMailerName')->once()->andReturn([]);
            $mock->shouldReceive('sendEmail')->once()->andReturn(new EmailLog(['status' => 'failed']));
        });
        $service = app(EmailCenterDispatchService::class);
        $service->process($this->company->id, $dispatch->id);
        $this->assertSame('ambiguous', $dispatch->fresh()->state);
        $this->postJson('/email-center/dispatches/'.$dispatch->id.'/retry')->assertUnprocessable();
        $service->process($this->company->id, $dispatch->id);
    }

    public function test_interrupted_sending_is_not_retried_or_sent_again(): void
    {
        Bus::fake([SendEmailCenterDispatch::class]);
        $this->actingAs($this->admin);
        $this->post('/emails/send', $this->payload($this->publish()))->assertSessionHas('success');
        $dispatch = EmailDispatch::firstOrFail();
        $dispatch->update(['state' => 'sending', 'attempts' => 1]);

        app(EmailCenterDispatchService::class)->process($this->company->id, $dispatch->id);

        $this->assertSame('sending', $dispatch->fresh()->state);
        $this->postJson('/email-center/dispatches/'.$dispatch->id.'/retry')->assertUnprocessable();
        $this->assertDatabaseCount('email_logs', 0);
    }

    public function test_rule_and_preference_writes_require_company_settings_permission(): void
    {
        $role = Role::create(['name' => 'viewer', 'display_name' => 'Viewer']);
        $viewer = User::create(['company_id' => $this->company->id, 'role_id' => $role->id,
            'name' => 'Viewer', 'email' => 'viewer@example.test', 'password' => 'test-password', 'status' => 'active']);
        $this->actingAs($viewer)->postJson('/email-center/preferences', [
            'email' => 'customer@example.test', 'purpose' => 'transactional', 'state' => 'suppressed', 'source' => 'test',
        ])->assertForbidden();
        $this->actingAs($this->admin)->postJson('/email-center/rules/quotation_followup', [
            'mode' => 'automatic', 'delay_minutes' => 10, 'timezone' => 'Asia/Kolkata',
        ])->assertUnprocessable();
        $this->postJson('/email-center/rules/quotation_followup', [
            'mode' => 'off', 'delay_minutes' => 10, 'timezone' => 'Asia/Kolkata',
        ])->assertOk();
        $this->assertDatabaseHas('email_automation_rules', ['company_id' => $this->company->id,
            'event_key' => 'quotation_followup', 'mode' => 'off']);
    }
}
