<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\EmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailCenterSmtpMimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_quotation_pdf_and_both_bodies_match_the_log_over_smtp(): void
    {
        $this->assertDocumentOverSmtp('quotation');
    }

    public function test_catalog_pdf_and_both_bodies_match_the_log_over_smtp(): void
    {
        $this->assertDocumentOverSmtp('catalog');
    }

    private function assertDocumentOverSmtp(string $document): void
    {
        if (! function_exists('proc_open')) {
            $this->markTestSkipped('Local process support is unavailable.');
        }
        $capture = tempnam(sys_get_temp_dir(), 'smtp-mime-');
        $this->assertNotFalse($capture);
        $process = proc_open([PHP_BINARY, base_path('tests/Fixtures/smtp_capture.php'), $capture],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (! is_resource($process)) {
            unlink($capture);
            $this->markTestSkipped('Local SMTP fixture could not start.');
        }

        try {
            $address = trim(fgets($pipes[1]) ?: '');
            if (! str_starts_with($address, '127.0.0.1:')) {
                $this->markTestSkipped('Loopback sockets are unavailable.');
            }
            $company = Company::create(['name' => 'SMTP QA', 'slug' => 'smtp-qa',
                'email' => 'sender@example.test', 'phone' => '9000000000', 'state_code' => '27']);
            foreach (['smtp_enabled' => '1', 'smtp_host' => '127.0.0.1',
                'smtp_port' => substr($address, strrpos($address, ':') + 1), 'smtp_encryption' => 'none'] as $key => $value) {
                Setting::create(['company_id' => $company->id, 'group' => 'email', 'key' => $key, 'value' => $value]);
            }
            $payload = ['company_id' => $company->id, 'to_email' => 'recipient@example.test',
                'subject' => 'TEST document', 'body_html' => '<p>TEST document message.</p>'];
            if ($document === 'quotation') {
                $role = Role::create(['name' => 'super_admin', 'display_name' => 'Super Admin']);
                $user = User::create(['company_id' => $company->id, 'role_id' => $role->id, 'name' => 'QA Admin',
                    'email' => 'admin@example.test', 'password' => 'test-password', 'status' => 'active']);
                $customer = Customer::create(['company_id' => $company->id, 'customer_code' => 'QA-C1',
                    'company_name' => 'QA Customer', 'contact_person' => 'QA Contact', 'phone' => '9000000000',
                    'email' => 'recipient@example.test', 'state_code' => '27', 'account_owner_id' => $user->id, 'status' => 'active']);
                $quote = Quotation::create(['company_id' => $company->id, 'customer_id' => $customer->id,
                    'created_by_id' => $user->id, 'quotation_number' => 'QT/QA/001', 'acceptance_token' => 'synthetic-token',
                    'internal_approval_status' => 'not_required', 'customer_acceptance' => 'sent',
                    'valid_until' => today()->addDays(10), 'total_amount' => 100]);
                $payload += ['quotation_id' => $quote->id, 'attach_quotation_pdf' => true];
                $filename = 'Quotation-QT-QA-001.pdf';
            } else {
                $payload['attach_catalog_pdf'] = true;
                $filename = 'Unique-World-Product-Catalog.pdf';
            }

            $log = app(EmailService::class)->sendEmail($payload);
            $transport = Mail::mailer("company_{$company->id}_smtp")->getSymfonyTransport();

            $this->assertSame('sent', $log->status, $log->error_message ?? '');
            $this->assertSame([$filename], $log->attachment_names);
            $raw = file_get_contents($capture);
            $this->assertNotEmpty($raw);
            $parts = $this->mimeParts($raw);
            $this->assertCount(3, $parts);
            $this->assertSame(['text/plain', 'text/html', 'application/pdf'], array_column($parts, 'type'));
            $this->assertStringContainsString('TEST document message.', $parts[0]['body']);
            $this->assertStringContainsString('SMTP QA', $parts[0]['body']);
            $this->assertStringNotContainsString('<p>', $parts[0]['body']);
            if ($document === 'quotation') {
                $this->assertStringContainsString('QT/QA/001', $parts[0]['body']);
                $this->assertStringContainsString('quotation PDF is attached', $parts[0]['body']);
            }
            $this->assertSame(trim($log->body_html), trim(str_replace("\r\n", "\n", $parts[1]['body'])));
            $this->assertStringContainsString($filename, $parts[2]['headers']);
            $this->assertStringStartsWith('%PDF-', $parts[2]['body']);
        } finally {
            try {
                if (isset($transport)) {
                    $transport->stop();
                }
            } finally {
                proc_terminate($process);
                foreach ($pipes as $pipe) {
                    fclose($pipe);
                }
                proc_close($process);
                unlink($capture);
            }
        }
    }

    /** Decode the multipart messages produced by the mailer for inspection. */
    private function mimeParts(string $message): array
    {
        [$headers, $body] = array_pad(explode("\r\n\r\n", $message, 2), 2, '');
        if (preg_match('/boundary="?([^";\s]+)"?/i', $headers, $boundary)) {
            $parts = [];
            foreach (array_slice(explode('--'.$boundary[1], $body), 1) as $part) {
                if (str_starts_with($part, '--')) {
                    break;
                }
                array_push($parts, ...$this->mimeParts(ltrim($part, "\r\n")));
            }
            return $parts;
        }
        preg_match('/^Content-Type:\s*([^;\r\n]+)/mi', $headers, $type);
        preg_match('/^Content-Transfer-Encoding:\s*([^\r\n]+)/mi', $headers, $encoding);
        $body = match (strtolower(trim($encoding[1] ?? ''))) {
            'base64' => base64_decode($body),
            'quoted-printable' => quoted_printable_decode($body),
            default => $body,
        };

        return [['type' => strtolower(trim($type[1] ?? '')), 'headers' => $headers, 'body' => $body]];
    }
}
