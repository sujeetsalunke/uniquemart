<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Customer;
use App\Models\EmailLog;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Quotation;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ConfigurationUrlParser;
use RuntimeException;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

class EmailService
{
    public function __construct(
        protected QuotationService $quotationService,
        protected EmailMessageRenderer $renderer
    ) {}

    /**
     * Configure a runtime per-company SMTP mailer if enabled, otherwise return default mailer.
     */
    public function resolveMailerName(int $companyId): array
    {
        $settings = Setting::where('company_id', $companyId)
            ->where('group', 'email')
            ->pluck('value', 'key');

        $company = Company::find($companyId);
        $fromAddress = ($settings['smtp_from_address'] ?? null) ?: $company?->email ?: config('mail.from.address', 'noreply@uniqueworld.com');
        $fromName = ($settings['smtp_from_name'] ?? null) ?: $company?->name ?: config('mail.from.name', 'Unique World CRM');

        if (($settings['smtp_enabled'] ?? '0') === '1') {
            if (empty($settings['smtp_host'])) {
                throw new RuntimeException('Company SMTP host is not configured.');
            }
            $password = null;
            if (! empty($settings['smtp_password'])) {
                try {
                    $password = Crypt::decryptString($settings['smtp_password']);
                } catch (\Throwable) {
                    $password = $settings['smtp_password'];
                }
            }

            $mailerKey = "company_{$companyId}_smtp";
            $encryption = ($settings['smtp_encryption'] ?? null) ?: 'tls';
            if (! in_array($encryption, ['tls', 'ssl', 'none'], true)) {
                throw new RuntimeException('Invalid SMTP encryption setting.');
            }
            if ($encryption === 'none' && (! empty($settings['smtp_username']) || $password !== null)) {
                throw new RuntimeException('Authenticated SMTP requires TLS or SSL.');
            }

            $mailerConfig = [
                'transport' => 'smtp',
                'host' => $settings['smtp_host'],
                'port' => (int) (($settings['smtp_port'] ?? null) ?: 587),
                'scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
                'auto_tls' => $encryption !== 'none',
                'require_tls' => $encryption === 'tls',
                'username' => $settings['smtp_username'] ?? null,
                'password' => $password,
                'timeout' => 15,
            ];
            $this->configureMailer($mailerKey, $mailerConfig);

            return [
                'mailer' => $mailerKey,
                'from_address' => $fromAddress,
                'from_name' => $fromName,
            ];
        }

        // Safe fallback: if company SMTP is disabled, use 'log' when default mailer is unconfigured mailpit
        $defaultMailer = config('mail.default', 'log');
        if ($defaultMailer === 'smtp' && config('mail.mailers.smtp.host') === 'mailpit') {
            $defaultMailer = 'log';
        }
        if (! app()->environment('testing') && in_array(config("mail.mailers.{$defaultMailer}.transport"), ['log', 'array', 'failover'], true)) {
            throw new RuntimeException('Configure a delivering SMTP transport before sending email.');
        }
        $defaultConfig = config("mail.mailers.{$defaultMailer}", []);
        if (($defaultConfig['transport'] ?? null) === 'smtp') {
            $parsed = (new ConfigurationUrlParser)->parseConfiguration($defaultConfig);
            $scheme = $parsed['scheme'] ?? (($parsed['driver'] ?? null) === 'smtps' || (int) ($parsed['port'] ?? 0) === 465 ? 'smtps' : 'smtp');
            if (! in_array($scheme, ['smtp', 'smtps'], true)) {
                throw new RuntimeException('Invalid SMTP encryption setting.');
            }
            $mailerKey = "company_{$companyId}_default_smtp";
            $this->configureMailer($mailerKey, [
                'transport' => 'smtp', 'scheme' => $scheme,
                'host' => $parsed['host'] ?? '127.0.0.1', 'port' => (int) ($parsed['port'] ?? ($scheme === 'smtps' ? 465 : 587)),
                'username' => $parsed['username'] ?? null, 'password' => $parsed['password'] ?? null,
                'require_tls' => $scheme === 'smtp', 'auto_tls' => true,
                'local_domain' => $parsed['local_domain'] ?? null, 'timeout' => $parsed['timeout'] ?? 15,
            ]);
            $defaultMailer = $mailerKey;
        }

        return [
            'mailer' => $defaultMailer,
            'from_address' => $fromAddress,
            'from_name' => $fromName,
        ];
    }

    private function configureMailer(string $key, array $config): void
    {
        $configKey = "mail.mailers.{$key}";
        if (! Mail::isFake() && config($configKey) !== null && config($configKey) !== $config) {
            Mail::purge($key);
        }
        Config::set($configKey, $config);
    }

    /**
     * Replace {{merge_tags}} in subject or body.
     */
    public function renderTemplate(string $content, array $variables = []): string
    {
        return preg_replace_callback('/\{\{([a-zA-Z0-9_]+)\}\}/',
            fn (array $match) => array_key_exists($match[1], $variables) ? (string) ($variables[$match[1]] ?? '') : $match[0], $content);
    }

    public function renderHtmlTemplate(string $content, array $variables = []): string
    {
        return $this->renderTemplate($content, array_map(fn ($value) => e((string) ($value ?? '')), $variables));
    }

    /**
     * Send a test email to verify company SMTP settings.
     */
    public function sendTestEmail(int $companyId, string $toEmail): void
    {
        $log = $this->sendEmail([
            'company_id' => $companyId,
            'to_email' => $toEmail,
            'subject' => 'TEST: Unique World CRM SMTP verification',
            'body_html' => '<p>This is an SMTP verification email from your CRM.</p>',
        ]);
        if ($log->status !== 'sent') {
            throw new RuntimeException($log->error_message ?: 'Email could not be sent. Check the SMTP configuration and connection.');
        }
    }

    /** Check the SMTP handshake and authentication without sending a message. */
    public function checkSmtpConnection(int $companyId): void
    {
        $config = $this->resolveMailerName($companyId);
        $transport = Mail::mailer($config['mailer'])->getSymfonyTransport();
        if (! $transport instanceof EsmtpTransport) {
            throw new RuntimeException('Configure a delivering SMTP transport before sending email.');
        }
        try {
            $transport->start();
        } finally {
            $transport->stop();
        }
    }

    /**
     * Send an email with optional Quotation PDF and/or Product Catalog PDF attachments and log it.
     */
    public function sendEmail(array $payload): EmailLog
    {
        $companyId = (int) ($payload['company_id'] ?? Auth::user()?->company_id);
        $sentBy = array_key_exists('sent_by', $payload) ? $payload['sent_by'] : Auth::id();
        $toEmail = trim($payload['to_email']);
        $ccEmail = ! empty($payload['cc_email']) ? trim($payload['cc_email']) : null;
        $subject = (string) $payload['subject'];
        $bodyHtml = (string) $payload['body_html'];

        $attachments = [];
        $attachmentNames = [];
        $quotationNumber = null;

        if (! empty($payload['attach_quotation_pdf']) && ! empty($payload['quotation_id'])) {
            $quotation = Quotation::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->find($payload['quotation_id']);

            if ($quotation) {
                $quotationNumber = $quotation->quotation_number;
                $pdf = $this->quotationService->generatePdf($quotation);
                $safeNumber = str_replace(['/', '\\', ' '], '-', $quotation->quotation_number);
                $filename = "Quotation-{$safeNumber}.pdf";
                $attachments[] = ['data' => $pdf->output(), 'name' => $filename];
                $attachmentNames[] = $filename;
            } else {
                throw new RuntimeException('The requested quotation attachment was not found.');
            }
        }

        if (! empty($payload['attach_catalog_pdf'])) {
            $company = Company::find($companyId);
            $categories = ProductCategory::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
            $products = Product::withoutGlobalScopes()
                ->with(['category', 'variants'])
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->groupBy('category_id');

            $pdf = Pdf::loadView('products.catalog_pdf', [
                'company' => $company,
                'categories' => $categories,
                'groupedProducts' => $products,
                'generatedAt' => now()->format('d M Y'),
            ])->setPaper('a4', 'portrait');

            $filename = 'Unique-World-Product-Catalog.pdf';
            $attachments[] = ['data' => $pdf->output(), 'name' => $filename];
            $attachmentNames[] = $filename;
        }

        $rendered = $this->renderer->render($companyId, $bodyHtml, $quotationNumber, $quotationNumber !== null);
        $bodyHtml = $rendered['html'];
        $log = EmailLog::create([
            'company_id' => $companyId,
            'lead_id' => $payload['lead_id'] ?? null,
            'customer_id' => $payload['customer_id'] ?? null,
            'quotation_id' => $payload['quotation_id'] ?? null,
            'order_id' => $payload['order_id'] ?? null,
            'sent_by' => $sentBy,
            'template_id' => $payload['template_id'] ?? null,
            'to_email' => $toEmail,
            'cc_email' => $ccEmail,
            'subject' => $subject,
            'body_html' => $this->redactLinks($bodyHtml, $payload['sensitive_links'] ?? []),
            'attachment_names' => $attachmentNames,
            'status' => 'queued',
        ]);

        try {
            $config = $this->resolveMailerName($companyId);

            Mail::mailer($config['mailer'])->send([], [], function ($message) use ($toEmail, $ccEmail, $subject, $bodyHtml, $rendered, $config, $attachments) {
                $message->from($config['from_address'], $config['from_name'])
                    ->to($toEmail)
                    ->subject($subject)
                    ->html($bodyHtml)
                    ->text($rendered['text']);

                if ($ccEmail) {
                    $message->cc($ccEmail);
                }

                foreach ($attachments as $att) {
                    $message->attachData($att['data'], $att['name'], ['mime' => 'application/pdf']);
                }
            });

            $log->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            if (! empty($payload['lead_id'])) {
                $lead = Lead::withoutGlobalScopes()->where('company_id', $companyId)->find($payload['lead_id']);
                if ($lead) {
                    try {
                        LeadActivity::create([
                            'company_id' => $companyId,
                            'lead_id' => $lead->id,
                            'user_id' => $sentBy ?? $lead->owner_id,
                            'action_by_name' => Auth::user()?->name ?? 'System Automation',
                            'activity_type' => 'email_sent',
                            'description' => "Email sent to {$toEmail}: {$subject}",
                        ]);
                    } catch (\Throwable) {
                        Log::warning('Email sent but lead activity could not be recorded.', ['email_log_id' => $log->id]);
                    }
                }
            }
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => self::safeFailureMessage($e),
            ]);
        }

        return $log->fresh();
    }

    private function redactLinks(string $html, array $links): string
    {
        foreach ($links as $link) {
            if (is_string($link) && $link !== '') {
                $html = str_replace([$link, e($link)], '#redacted', $html);
            }
        }

        return $html;
    }

    public static function safeFailureMessage(\Throwable $error): string
    {
        $message = strtolower($error->getMessage());
        return match (true) {
            $error instanceof RuntimeException && in_array($error->getMessage(), [
                'Company SMTP host is not configured.', 'Invalid SMTP encryption setting.',
                'Authenticated SMTP requires TLS or SSL.', 'Configure a delivering SMTP transport before sending email.',
            ], true) => $error->getMessage(),
            str_contains($message, 'tls'), str_contains($message, 'ssl'), str_contains($message, 'certificate') => 'SMTP encryption failed. Check TLS and the server certificate.',
            str_contains($message, 'auth'), str_contains($message, 'credentials') => 'SMTP authentication failed. Check the configured account.',
            default => 'Email could not be sent. Check the SMTP configuration and connection.',
        };
    }
}
