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

class EmailService
{
    public function __construct(
        protected QuotationService $quotationService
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
        $fromAddress = $settings['smtp_from_address'] ?? $company?->email ?? config('mail.from.address', 'noreply@uniqueworld.com');
        $fromName = $settings['smtp_from_name'] ?? $company?->name ?? config('mail.from.name', 'Unique World CRM');

        if (($settings['smtp_enabled'] ?? '0') === '1' && ! empty($settings['smtp_host'])) {
            $password = null;
            if (! empty($settings['smtp_password'])) {
                try {
                    $password = Crypt::decryptString($settings['smtp_password']);
                } catch (\Throwable) {
                    $password = $settings['smtp_password'];
                }
            }

            $mailerKey = "company_{$companyId}_smtp";
            $encryption = $settings['smtp_encryption'] ?? 'tls';

            Config::set("mail.mailers.{$mailerKey}", [
                'transport' => 'smtp',
                'host' => $settings['smtp_host'],
                'port' => (int) ($settings['smtp_port'] ?? 587),
                'encryption' => $encryption === 'none' ? null : $encryption,
                'username' => $settings['smtp_username'] ?? null,
                'password' => $password,
                'timeout' => 15,
            ]);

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

        return [
            'mailer' => $defaultMailer,
            'from_address' => $fromAddress,
            'from_name' => $fromName,
        ];
    }

    /**
     * Replace {{merge_tags}} in subject or body.
     */
    public function renderTemplate(string $content, array $variables = []): string
    {
        foreach ($variables as $key => $value) {
            $content = str_replace('{{' . $key . '}}', (string) ($value ?? ''), $content);
        }

        return $content;
    }

    /**
     * Send a test email to verify company SMTP settings.
     */
    public function sendTestEmail(int $companyId, string $toEmail): void
    {
        $config = $this->resolveMailerName($companyId);

        Mail::mailer($config['mailer'])->send([], [], function ($message) use ($toEmail, $config) {
            $message->from($config['from_address'], $config['from_name'])
                ->to($toEmail)
                ->subject('Unique World CRM — SMTP Test Verification')
                ->html('<p>Hello,</p><p>This is a live SMTP verification email from <strong>' . e($config['from_name']) . '</strong>.</p><p>Your CRM Email channel is configured and working properly.</p>');
        });
    }

    /**
     * Send an email with optional Quotation PDF and/or Product Catalog PDF attachments and log it.
     */
    public function sendEmail(array $payload): EmailLog
    {
        $companyId = (int) ($payload['company_id'] ?? Auth::user()?->company_id);
        $sentBy = $payload['sent_by'] ?? Auth::id();
        $toEmail = trim($payload['to_email']);
        $ccEmail = ! empty($payload['cc_email']) ? trim($payload['cc_email']) : null;
        $subject = (string) $payload['subject'];
        $bodyHtml = (string) $payload['body_html'];

        $attachments = [];
        $attachmentNames = [];

        if (! empty($payload['attach_quotation_pdf']) && ! empty($payload['quotation_id'])) {
            $quotation = Quotation::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->find($payload['quotation_id']);

            if ($quotation) {
                $pdf = $this->quotationService->generatePdf($quotation);
                $safeNumber = str_replace(['/', '\\', ' '], '-', $quotation->quotation_number);
                $filename = "Quotation-{$safeNumber}.pdf";
                $attachments[] = ['data' => $pdf->output(), 'name' => $filename];
                $attachmentNames[] = $filename;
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
            'body_html' => $bodyHtml,
            'attachment_names' => $attachmentNames,
            'status' => 'queued',
        ]);

        try {
            $config = $this->resolveMailerName($companyId);

            Mail::mailer($config['mailer'])->send([], [], function ($message) use ($toEmail, $ccEmail, $subject, $bodyHtml, $config, $attachments) {
                $message->from($config['from_address'], $config['from_name'])
                    ->to($toEmail)
                    ->subject($subject)
                    ->html($bodyHtml);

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
                $lead = Lead::withoutGlobalScopes()->find($payload['lead_id']);
                if ($lead) {
                    LeadActivity::create([
                        'company_id' => $companyId,
                        'lead_id' => $lead->id,
                        'user_id' => $sentBy ?? $lead->owner_id,
                        'action_by_name' => Auth::user()?->name ?? 'System Automation',
                        'activity_type' => 'email_sent',
                        'description' => "Email sent to {$toEmail}: {$subject}",
                    ]);
                }
            }
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 500),
            ]);
        }

        return $log->fresh();
    }
}
