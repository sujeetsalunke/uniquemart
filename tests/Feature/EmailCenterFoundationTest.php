<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\EmailLog;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\EmailMessageRenderer;
use App\Services\EmailService;
use App\Services\EmailTemplateRegistry;
use App\Support\EmailBranding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Crypt;
use Inertia\Testing\AssertableInertia as Assert;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Tests\TestCase;

class EmailCenterFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function company(): Company
    {
        return Company::create(['name' => 'Sample Company', 'slug' => 'email-test', 'email' => 'company@example.test',
            'phone' => '9000000000', 'state_code' => '27']);
    }

    private function setting(int $companyId, string $key, string $value): void
    {
        Setting::create(['company_id' => $companyId, 'group' => 'email', 'key' => $key, 'value' => $value]);
    }

    private function user(Company $company, string $roleName): User
    {
        $role = Role::create(['company_id' => $company->id, 'name' => $roleName, 'display_name' => $roleName]);

        return User::create(['company_id' => $company->id, 'role_id' => $role->id,
            'name' => 'Sample User', 'email' => $roleName.'@example.test', 'password' => 'SamplePassword123!', 'status' => 'active']);
    }

    public function test_all_thirty_previews_use_synthetic_values_and_safe_html(): void
    {
        $registry = app(EmailTemplateRegistry::class);
        $this->assertCount(30, $registry->all());
        foreach ($registry->all() as $key => $definition) {
            $preview = $registry->preview($key);
            $this->assertNotEmpty($preview['subject']);
            $this->assertStringNotContainsString('{{', $preview['body_html']);
            $this->assertStringNotContainsString('<script', $preview['body_html']);
            $this->assertArrayHasKey('attachment', $definition);
        }
    }

    public function test_brand_logos_are_limited_to_images_on_the_application_domain(): void
    {
        config(['app.url' => 'https://crm.example.test']);
        $this->assertSame('https://crm.example.test/images/logo.png', EmailBranding::logoUrl('https://crm.example.test/images/logo.png'));
        foreach (['https://other.example/images/logo.png', 'http://crm.example.test/images/logo.png',
            'https://crm.example.test/storage/../index.php', 'https://crm.example.test/images/logo.php'] as $url) {
            $this->assertNull(EmailBranding::logoUrl($url));
        }
    }

    public function test_registry_rejects_unknown_missing_and_unapproved_values(): void
    {
        $registry = app(EmailTemplateRegistry::class);
        foreach ([
            ['unknown', '', '', []],
            ['lead_welcome', '{{unknown}}', '', []],
            ['lead_welcome', '{{lead_code}}', '', []],
            ['payment_request', '', '<a href="{{payment_url}}">Pay</a>', ['payment_url' => 'https://unapproved.example/pay']],
        ] as [$key, $subject, $body, $values]) {
            try {
                $registry->render($key, $subject, $body, $values);
                $this->fail('Invalid template input was accepted.');
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_template_values_are_escaped_and_html_is_sanitized(): void
    {
        $rendered = app(EmailTemplateRegistry::class)->render('lead_welcome', 'Hi {{customer_name}}',
            '<p>{{customer_name}}</p><script>alert(1)</script>',
            ['customer_name' => '<img src=x onerror=alert(1)>', 'company_name' => 'Sample', 'lead_code' => 'LEAD-001']);
        $this->assertStringContainsString('&lt;img', $rendered['body_html']);
        $this->assertStringNotContainsString('<script', $rendered['body_html']);
    }

    public function test_all_messages_get_html_and_text_and_quote_attachment_notice_is_conditional(): void
    {
        $company = $this->company();
        $rendered = app(EmailMessageRenderer::class)->render($company->id, '<p>Hello ₹ 100</p><script>bad()</script>');
        $this->assertStringContainsString('Sample Company', $rendered['html']);
        $this->assertStringContainsString('Hello ₹ 100', $rendered['text']);
        $this->assertStringNotContainsString('bad()', $rendered['html']);
        $this->assertStringNotContainsString('PDF is attached', $rendered['html']);
        $quote = app(EmailMessageRenderer::class)->render($company->id, 'Hello', 'QT-001', true);
        $this->assertStringContainsString('QT-001', $quote['text']);
        $this->assertStringContainsString('PDF is attached', $quote['html']);
    }

    public function test_company_smtp_requires_tls_before_authentication(): void
    {
        $company = $this->company();
        foreach (['smtp_enabled' => '1', 'smtp_host' => '127.0.0.1', 'smtp_port' => '587',
            'smtp_encryption' => 'tls', 'smtp_username' => 'test'] as $key => $value) {
            $this->setting($company->id, $key, $value);
        }
        $config = app(EmailService::class)->resolveMailerName($company->id);
        $transport = Mail::mailer($config['mailer'])->getSymfonyTransport();
        $this->assertTrue($transport->isTlsRequired());
        $this->assertTrue($transport->isAutoTls());

        Setting::where('company_id', $company->id)->where('key', 'smtp_encryption')->update(['value' => 'ssl']);
        app(EmailService::class)->resolveMailerName($company->id);
        $this->assertTrue(Mail::mailer($config['mailer'])->getSymfonyTransport()->getStream()->isTLS());

        Setting::where('company_id', $company->id)->where('key', 'smtp_encryption')->update(['value' => 'none']);
        $this->expectException(RuntimeException::class);
        app(EmailService::class)->resolveMailerName($company->id);
    }

    public function test_smtp_refuses_to_authenticate_when_starttls_is_unavailable(): void
    {
        if (! function_exists('proc_open')) {
            $this->markTestSkipped('Local process support is unavailable.');
        }
        $process = proc_open([PHP_BINARY, base_path('tests/Fixtures/smtp_without_tls.php')],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (! is_resource($process)) {
            $this->markTestSkipped('Local SMTP fixture could not start.');
        }
        $address = trim(fgets($pipes[1]) ?: '');
        if (! str_starts_with($address, '127.0.0.1:')) {
            foreach ($pipes as $pipe) {
                fclose($pipe);
            }
            proc_close($process);
            $this->markTestSkipped('Loopback sockets are unavailable.');
        }
        $company = $this->company();
        foreach (['smtp_enabled' => '1', 'smtp_host' => '127.0.0.1', 'smtp_port' => substr($address, strrpos($address, ':') + 1),
            'smtp_encryption' => 'tls', 'smtp_username' => 'synthetic', 'smtp_password' => Crypt::encryptString('synthetic')] as $key => $value) {
            $this->setting($company->id, $key, $value);
        }
        $commands = '';
        try {
            $config = app(EmailService::class)->resolveMailerName($company->id);
            $transport = Mail::mailer($config['mailer'])->getSymfonyTransport();
            try {
                $transport->start();
                $this->fail('SMTP connected without STARTTLS.');
            } catch (TransportExceptionInterface $e) {
                $this->assertStringContainsString('TLS required', $e->getMessage());
            } finally {
                $transport->stop();
            }
        } finally {
            proc_terminate($process);
            fclose($pipes[0]);
            $commands = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);
        }
        $this->assertStringContainsString('EHLO', $commands);
        $this->assertStringNotContainsString('AUTH', $commands);
    }

    public function test_default_smtp_also_requires_tls(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp' => [
            'transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 587, 'username' => 'synthetic',
        ]]);
        $config = app(EmailService::class)->resolveMailerName($this->company()->id);
        $this->assertTrue(Mail::mailer($config['mailer'])->getSymfonyTransport()->isTlsRequired());
    }

    public function test_production_does_not_report_log_transport_as_sent(): void
    {
        $company = $this->company();
        config(['mail.default' => 'log']);
        app()->detectEnvironment(fn () => 'production');
        try {
            $log = app(EmailService::class)->sendEmail([
                'company_id' => $company->id, 'to_email' => 'sample@example.test',
                'subject' => 'Test', 'body_html' => '<p>Test</p>',
            ]);
            $this->assertSame('failed', $log->status);
            $this->assertStringContainsString('Configure a delivering SMTP transport', $log->error_message);
        } finally {
            app()->detectEnvironment(fn () => 'testing');
        }
    }

    public function test_smtp_test_failure_is_logged_without_exposing_exception_details(): void
    {
        $company = $this->company();
        $this->setting($company->id, 'smtp_enabled', '1');
        try {
            app(EmailService::class)->sendTestEmail($company->id, 'sample@example.test');
            $this->fail('Expected a failed SMTP test.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('SMTP host', $e->getMessage());
        }
        $this->assertDatabaseHas('email_logs', ['company_id' => $company->id, 'status' => 'failed']);
        $this->assertStringNotContainsString('secret-value', EmailService::safeFailureMessage(new RuntimeException('authentication secret-value')));
    }

    public function test_catalog_email_contains_html_text_and_pdf(): void
    {
        config(['mail.default' => 'array']);
        $company = $this->company();
        $log = app(EmailService::class)->sendEmail([
            'company_id' => $company->id, 'to_email' => 'sample@example.test',
            'subject' => 'Catalog', 'body_html' => '<p>Catalog attached.</p>', 'attach_catalog_pdf' => true,
        ]);
        $this->assertSame('sent', $log->status);
        $message = Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertStringContainsString('Catalog attached.', $message->getHtmlBody());
        $this->assertStringContainsString('Catalog attached.', $message->getTextBody());
        $this->assertCount(1, $message->getAttachments());
        $this->assertSame('pdf', $message->getAttachments()[0]->getMediaSubtype());
    }

    public function test_password_reset_uses_company_mail_without_storing_tokens_in_email_logs(): void
    {
        config(['app.url' => 'http://localhost', 'mail.default' => 'array']);
        $company = $this->company();
        $role = Role::create(['company_id' => $company->id, 'name' => 'admin', 'display_name' => 'Admin']);
        $user = User::create(['company_id' => $company->id, 'name' => 'Sample User',
            'role_id' => $role->id, 'email' => 'sample@example.test', 'password' => 'SamplePassword123!', 'status' => 'active']);
        $user->sendPasswordResetNotification('synthetic-token');
        $message = Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertStringContainsString('synthetic-token', $message->getHtmlBody());
        $this->assertStringContainsString('synthetic-token', $message->getTextBody());
        $this->assertDatabaseCount('email_logs', 0);
    }

    public function test_center_scopes_history_and_does_not_expose_smtp_secrets(): void
    {
        $company = $this->company();
        $admin = $this->user($company, 'admin');
        $other = Company::create(['name' => 'Other', 'slug' => 'other', 'email' => 'other@example.test',
            'phone' => '9000000001', 'state_code' => '27']);
        foreach ([$company, $other] as $tenant) {
            EmailLog::create(['company_id' => $tenant->id, 'to_email' => 'sample@example.test',
                'subject' => 'Test message', 'body_html' => '<p>Private body</p>', 'status' => 'sent']);
        }
        $this->setting($company->id, 'smtp_password', 'not-for-the-browser');
        $this->actingAs($admin)->get('/email-center?tab=history')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('EmailCenter/Index')->has('templates', 30)->where('logs.total', 1)
            ->where('logs.data.0.recipient', 's***@example.test')->missing('logs.data.0.body_html')
            ->where('smtp.has_password', true)->missing('smtp.password'));
    }

    public function test_center_rejects_unauthorized_access_and_scopes_brand_changes(): void
    {
        $company = $this->company();
        $viewer = $this->user($company, 'telecaller');
        $admin = $this->user($company, 'admin');
        $this->actingAs($viewer)->get('/email-center')->assertForbidden();
        $this->actingAs($viewer)->post('/email-center/branding', ['primary_color' => '#123456'])->assertForbidden();
        $this->actingAs($admin)->from('/email-center')->post('/email-center/branding', [
            'primary_color' => '#123456', 'logo_url' => 'https://untrusted.example/logo.png',
        ])->assertSessionHasErrors('logo_url');
        $this->actingAs($admin)->from('/email-center')->post('/email-center/branding', [
            'company_id' => 9999, 'primary_color' => '#123456', 'footer' => 'Sample footer',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('settings', ['company_id' => $company->id, 'group' => 'email_brand',
            'key' => 'primary_color', 'value' => '#123456']);
    }

    public function test_preview_is_synthetic_and_rejects_unlisted_variables(): void
    {
        $admin = $this->user($this->company(), 'admin');
        $this->actingAs($admin)->postJson('/email-center/preview', [
            'key' => 'lead_welcome', 'subject' => 'Hi {{customer_name}}',
            'body' => '<p>{{customer_name}}</p><script>bad()</script>',
        ])->assertOk()->assertJsonPath('subject', 'Hi Sample Customer')
            ->assertJsonMissing(['bad()']);
        $this->actingAs($admin)->postJson('/email-center/preview', [
            'key' => 'lead_welcome', 'subject' => 'Hi {{unknown}}', 'body' => '<p>Hello</p>',
        ])->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->assertDatabaseCount('email_logs', 0);
    }
}
