<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\WhatsappMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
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
        config(['app.url' => 'https://crm.example.com']);
        $this->setting('wa_enabled', '1');
        $this->setting('wa_phone_number_id', '123');
        $this->setting('wa_access_token', Crypt::encryptString('qa-token'));
        $this->setting('wa_quote_template_name', 'quotation_document');
        $this->setting('wa_quote_template_language', 'en_US');
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.qa']]], 200)]);
        $this->actingAs($this->admin)->post("/quotations/{$this->quote->id}/whatsapp", ['consent_confirmed' => true])
            ->assertSessionHas('success');
        Http::assertSent(fn ($request) => $request['type'] === 'template'
            && $request['template']['name'] === 'quotation_document'
            && $request['template']['language']['code'] === 'en_US'
            && $request['template']['components'][0]['parameters'][0]['document']['link'] === 'https://crm.example.com/q/qa-quotation-token/pdf'
            && $request['template']['components'][1]['parameters'][0]['text'] === 'QT/QA/001');
        $this->assertDatabaseHas('whatsapp_messages', [
            'company_id' => $this->company->id, 'wa_message_id' => 'wamid.qa', 'message_type' => 'template', 'status' => 'sent',
        ]);
        $this->assertNotNull($this->quote->fresh()->sent_at);
        WhatsappMessage::where('wa_message_id', 'wamid.qa')->update(['status' => 'delivered', 'delivered_at' => now()]);
        $this->get("/quotations/{$this->quote->id}")
            ->assertInertia(fn ($page) => $page->where('whatsappLogs.0.status', 'delivered'));
    }

    public function test_sharing_blocks_unapproved_missing_consent_and_nonpublic_urls(): void
    {
        Http::fake();
        config(['app.url' => 'http://localhost']);
        $url = "/quotations/{$this->quote->id}/whatsapp";
        $this->actingAs($this->admin)->post($url, [])->assertSessionHasErrors('consent_confirmed');
        $this->post($url, ['consent_confirmed' => true])->assertSessionHasErrors('whatsapp');
        config(['app.url' => 'https://crm.example.com']);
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
}
