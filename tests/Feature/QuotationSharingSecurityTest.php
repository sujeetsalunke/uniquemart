<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\WhatsappMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class QuotationSharingSecurityTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private User $admin;
    private Customer $customer;
    private Quotation $quote;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = Company::create([
            'name' => 'QA Company', 'slug' => 'qa-company', 'email' => 'qa@example.test',
            'phone' => '9000000000', 'state_code' => '27',
        ]);
        $role = Role::create(['name' => 'super_admin', 'display_name' => 'Super Admin']);
        $this->admin = User::create([
            'company_id' => $this->company->id, 'role_id' => $role->id, 'name' => 'QA Admin',
            'email' => 'admin@example.test', 'password' => 'test-password', 'status' => 'active',
        ]);
        $this->customer = Customer::create([
            'company_id' => $this->company->id, 'customer_code' => 'QA-C1', 'company_name' => 'QA Customer',
            'contact_person' => 'QA Contact', 'phone' => '9000000000', 'email' => 'customer@example.test',
            'state_code' => '27', 'account_owner_id' => $this->admin->id, 'status' => 'active',
        ]);
        $this->quote = Quotation::create([
            'company_id' => $this->company->id, 'customer_id' => $this->customer->id,
            'created_by_id' => $this->admin->id, 'quotation_number' => 'QT/QA/001',
            'acceptance_token' => 'qa-quotation-token', 'internal_approval_status' => 'not_required',
            'customer_acceptance' => 'sent', 'valid_until' => today()->addDays(10),
        ]);
    }

    private function setting(string $key, string $value, ?int $companyId = null): void
    {
        Setting::create([
            'company_id' => $companyId ?? $this->company->id,
            'group' => 'whatsapp', 'key' => $key, 'value' => $value,
        ]);
    }

    private function webhook(array $value, ?string $secret = null)
    {
        $body = json_encode(['entry' => [['changes' => [['value' => $value]]]]], JSON_UNESCAPED_UNICODE);
        $headers = ['CONTENT_TYPE' => 'application/json'];
        if ($secret !== null) {
            $headers['HTTP_X_HUB_SIGNATURE_256'] = 'sha256='.hash_hmac('sha256', $body, $secret);
        }

        return $this->call('POST', '/webhooks/whatsapp', [], [], [], $headers, $body);
    }

    public function test_public_acceptance_requires_internal_clearance_and_validity(): void
    {
        foreach (['pending', 'rejected'] as $status) {
            $this->quote->update(['internal_approval_status' => $status]);
            $this->get('/q/qa-quotation-token')->assertOk()->assertSee('currently unavailable for acceptance');
            $this->post('/q/qa-quotation-token/accept', ['signatory_name' => 'QA Contact'])
                ->assertSessionHas('error');
            $this->assertNotSame('accepted', $this->quote->fresh()->customer_acceptance);
        }
        $this->quote->update(['internal_approval_status' => 'approved', 'valid_until' => today()->subDay()]);
        $this->post('/q/qa-quotation-token/accept', ['signatory_name' => 'QA Contact'])->assertSessionHas('error');
        $this->quote->update(['valid_until' => today()->addDay()]);
        $this->post('/q/qa-quotation-token/accept', ['signatory_name' => 'QA Contact'])->assertSessionHas('success');
        $this->assertSame('accepted', $this->quote->fresh()->customer_acceptance);
        $this->post('/q/qa-quotation-token/accept', ['signatory_name' => 'Another'])
            ->assertSessionHas('error');
    }

    public function test_webhook_requires_a_known_number_and_valid_signature_and_scopes_updates(): void
    {
        $this->setting('wa_phone_number_id', '111');
        $this->setting('wa_app_secret', Crypt::encryptString('qa-secret'));
        $other = Company::create(['name' => 'Other', 'slug' => 'other', 'email' => 'other@example.test', 'phone' => '9000000001']);
        $this->setting('wa_phone_number_id', '222', $other->id);
        $this->setting('wa_app_secret', Crypt::encryptString('other-secret'), $other->id);
        foreach ([$this->company->id, $other->id] as $companyId) {
            WhatsappMessage::create([
                'company_id' => $companyId, 'direction' => 'outbound', 'phone_number' => '919000000000',
                'message_type' => 'text', 'body' => 'QA', 'wa_message_id' => 'wamid.shared', 'status' => 'sent',
            ]);
        }
        $value = [
            'metadata' => ['phone_number_id' => '111'],
            'statuses' => [['id' => 'wamid.shared', 'status' => 'read']],
            'messages' => [['id' => 'wamid.in', 'from' => '919000000000', 'type' => 'text', 'text' => ['body' => 'QA reply']]],
        ];
        $this->webhook($value)->assertForbidden();
        $this->webhook($value, 'wrong-secret')->assertForbidden();
        $this->webhook(['metadata' => ['phone_number_id' => 'unknown']], 'qa-secret')->assertForbidden();
        $this->webhook($value, 'qa-secret')->assertOk();
        $this->webhook($value, 'qa-secret')->assertOk();
        $this->assertDatabaseHas('whatsapp_messages', ['company_id' => $this->company->id, 'wa_message_id' => 'wamid.shared', 'status' => 'read']);
        $this->assertDatabaseHas('whatsapp_messages', ['company_id' => $other->id, 'wa_message_id' => 'wamid.shared', 'status' => 'sent']);
        $this->assertSame(1, WhatsappMessage::withoutGlobalScopes()->where('wa_message_id', 'wamid.in')->count());
    }

    public function test_only_the_webhook_is_exempt_from_csrf(): void
    {
        $this->app->instance('env', 'local');
        try {
            $this->postJson('/webhooks/whatsapp', ['entry' => []])->assertForbidden();
            $this->postJson('/login', [])->assertStatus(419);
        } finally {
            $this->app->instance('env', 'testing');
        }
    }

    public function test_quotation_uses_a_document_template_and_records_api_acceptance(): void
    {
        config(['app.url' => 'http://localhost']);
        $this->setting('wa_enabled', '1');
        $this->setting('wa_phone_number_id', '123');
        $this->setting('wa_access_token', Crypt::encryptString('qa-token'));
        $this->setting('wa_quote_template_name', 'quotation_document');
        $this->setting('wa_quote_template_language', 'en_US');
        Http::fake([
            'https://graph.facebook.com/v25.0/123/media' => Http::response(['id' => 'media.qa'], 200),
            'https://graph.facebook.com/v25.0/123/messages' => Http::response(['messages' => [['id' => 'wamid.qa']]], 200),
        ]);
        $this->actingAs($this->admin)->post("/quotations/{$this->quote->id}/whatsapp", ['consent_confirmed' => true])
            ->assertSessionHas('success');
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/media')
            && str_contains($request->body(), '%PDF-')
            && str_contains($request->body(), 'application/pdf')
            && str_contains($request->body(), 'name="file"'));
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/messages') && $request['type'] === 'template'
            && $request['template']['name'] === 'quotation_document'
            && $request['template']['language']['code'] === 'en_US'
            && $request['template']['components'][0]['parameters'][0]['document'] === ['id' => 'media.qa', 'filename' => 'Quotation-QT-QA-001.pdf']
            && $request['template']['components'][1]['parameters'][0]['text'] === 'QT/QA/001');
        $this->assertDatabaseHas('whatsapp_messages', [
            'company_id' => $this->company->id, 'wa_message_id' => 'wamid.qa', 'message_type' => 'template', 'status' => 'sent', 'media_url' => null,
        ]);
        $this->assertNotNull($this->quote->fresh()->sent_at);
        WhatsappMessage::where('wa_message_id', 'wamid.qa')->update(['status' => 'delivered', 'delivered_at' => now()]);
        $this->get("/quotations/{$this->quote->id}")
            ->assertInertia(fn ($page) => $page->where('whatsappLogs.0.status', 'delivered'));
    }

    public function test_sharing_blocks_unapproved_and_missing_consent(): void
    {
        Http::fake();
        config(['app.url' => 'http://localhost']);
        $url = "/quotations/{$this->quote->id}/whatsapp";
        $this->actingAs($this->admin)->post($url, [])->assertSessionHasErrors('consent_confirmed');
        $this->post($url, ['consent_confirmed' => true])->assertSessionHasErrors('whatsapp');
        $this->quote->update(['internal_approval_status' => 'pending']);
        $this->post($url, ['consent_confirmed' => true])->assertSessionHasErrors('whatsapp');
        $this->post('/emails/send', [
            'to_email' => 'customer@example.test', 'subject' => 'QA', 'body_html' => 'QA', 'quotation_id' => $this->quote->id,
        ])->assertSessionHasErrors('quotation_id');
        Http::assertNothingSent();
    }

    public function test_sharing_rejects_other_companies_and_records_api_failure(): void
    {
        $other = Company::create(['name' => 'Other', 'slug' => 'other', 'email' => 'other@example.test', 'phone' => '9000000001']);
        $otherQuote = Quotation::create([
            'company_id' => $other->id, 'created_by_id' => $this->admin->id,
            'quotation_number' => 'QT/OTHER/1', 'acceptance_token' => 'other-token', 'valid_until' => today()->addDay(),
        ]);
        config(['app.url' => 'https://crm.example.com']);
        $this->setting('wa_enabled', '1');
        $this->setting('wa_phone_number_id', '123');
        $this->setting('wa_access_token', Crypt::encryptString('qa-token'));
        $this->setting('wa_quote_template_name', 'quotation_document');
        $this->setting('wa_quote_template_language', 'en_US');
        Http::fake(['https://graph.facebook.com/*' => Http::response(['error' => ['message' => 'Template rejected']], 400)]);
        $this->actingAs($this->admin)->post("/quotations/{$otherQuote->id}/whatsapp", ['consent_confirmed' => true])->assertNotFound();
        Http::assertNothingSent();
        $this->post("/quotations/{$this->quote->id}/whatsapp", ['consent_confirmed' => true])
            ->assertSessionHasErrors('whatsapp');
        $this->assertDatabaseHas('whatsapp_messages', ['company_id' => $this->company->id, 'status' => 'failed']);
        $this->assertNull($this->quote->fresh()->sent_at);
    }

    public function test_failed_pdf_upload_never_sends_a_message(): void
    {
        $this->setting('wa_enabled', '1');
        $this->setting('wa_phone_number_id', '123');
        $this->setting('wa_access_token', Crypt::encryptString('qa-token'));
        $this->setting('wa_quote_template_name', 'quotation_document');
        $this->setting('wa_quote_template_language', 'en_US');
        Http::fake(['https://graph.facebook.com/v25.0/123/media' => Http::response(['error' => ['message' => 'Rejected']], 400)]);

        $this->actingAs($this->admin)->post("/quotations/{$this->quote->id}/whatsapp", ['consent_confirmed' => true])
            ->assertSessionHasErrors('whatsapp');
        Http::assertSentCount(1);
        Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/messages'));
        $this->assertNull($this->quote->fresh()->sent_at);
        $this->assertDatabaseHas('whatsapp_messages', ['company_id' => $this->company->id, 'status' => 'failed']);
    }

    public function test_quotation_email_wraps_the_message_in_branded_html(): void
    {
        Mail::fake();
        $this->actingAs($this->admin)->post('/emails/send', [
            'to_email' => 'customer@example.test', 'subject' => 'Quotation', 'body_html' => "Hello\nPlease review the PDF.",
            'quotation_id' => $this->quote->id, 'attach_quotation_pdf' => true,
        ])->assertSessionHas('success');

        $log = EmailLog::where('quotation_id', $this->quote->id)->firstOrFail();
        $this->assertStringContainsString('<!doctype html>', $log->body_html);
        $this->assertStringContainsString('QA Company', $log->body_html);
        $this->assertStringContainsString('QT/QA/001', $log->body_html);
        $this->assertStringContainsString('The quotation PDF is attached', $log->body_html);
        $this->assertStringContainsString('Please review the PDF.', $log->body_html);
    }

    public function test_complete_quotation_email_html_is_preserved(): void
    {
        Mail::fake();
        $html = '<!doctype html><html><body><p>Custom design</p></body></html>';
        $this->actingAs($this->admin)->post('/emails/send', [
            'to_email' => 'customer@example.test', 'subject' => 'Quotation', 'body_html' => $html,
            'quotation_id' => $this->quote->id, 'attach_quotation_pdf' => true,
        ])->assertSessionHas('success');

        $stored = EmailLog::where('quotation_id', $this->quote->id)->firstOrFail()->body_html;
        $this->assertStringContainsString('<p>Custom design</p>', $stored);
        $this->assertSame(1, substr_count($stored, '<html'));
        $this->assertStringNotContainsString('The quotation PDF is attached', $stored);
    }

    public function test_quotation_email_requires_a_pdf_and_rejects_public_links(): void
    {
        Mail::fake();
        $this->actingAs($this->admin)->post('/emails/send', [
            'to_email' => 'customer@example.test', 'subject' => 'Quotation',
            'body_html' => '<p>Review https://crm.example.test/q/qa-quotation-token</p>',
            'quotation_id' => $this->quote->id,
        ])->assertSessionHasErrors('quotation_id');
        $this->assertDatabaseCount('email_logs', 0);

        $this->actingAs($this->admin)->post('/emails/send', [
            'to_email' => 'customer@example.test', 'subject' => 'Quotation',
            'body_html' => '<p>Please see the attached quotation.</p>',
            'quotation_id' => $this->quote->id, 'attach_quotation_pdf' => false,
        ])->assertSessionHas('success');
        $log = EmailLog::where('quotation_id', $this->quote->id)->firstOrFail();
        $this->assertCount(1, $log->attachment_names);
        $this->assertStringEndsWith('.pdf', $log->attachment_names[0]);
    }

    public function test_quotation_email_contains_html_text_and_a_pdf_attachment(): void
    {
        config(['mail.default' => 'array']);
        $this->actingAs($this->admin)->post('/emails/send', [
            'to_email' => 'customer@example.test', 'subject' => 'Quotation',
            'body_html' => '<p>Please see the attached quotation.</p>',
            'quotation_id' => $this->quote->id,
        ])->assertSessionHas('success');

        $message = Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertStringContainsString('Please see the attached quotation.', $message->getHtmlBody());
        $this->assertStringContainsString('Please see the attached quotation.', $message->getTextBody());
        $this->assertCount(1, $message->getAttachments());
        $this->assertSame('application', $message->getAttachments()[0]->getMediaType());
        $this->assertSame('pdf', $message->getAttachments()[0]->getMediaSubtype());
    }

    public function test_email_template_saves_safe_formatting_and_removes_executable_html(): void
    {
        $this->actingAs($this->admin)->post('/masters/email_templates', [
            'code' => 'QA_HTML', 'name' => 'QA HTML', 'category' => 'quotation_send',
            'subject' => 'Quotation', 'is_active' => true,
            'body_html' => '<p style="color: #123456" onclick="alert(1)">Hello <strong>client</strong></p><script>alert(2)</script><a href="javascript:alert(3)">Bad link</a><a href="https://example.test">Safe link</a>',
        ])->assertSessionHas('success');

        $html = EmailTemplate::where('code', 'QA_HTML')->firstOrFail()->body_html;
        $this->assertStringContainsString('<strong>client</strong>', $html);
        $this->assertStringContainsString('color:#123456', $html);
        $this->assertStringContainsString('https://example.test', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }
}
