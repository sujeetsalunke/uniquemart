<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Quotation;
use App\Models\Setting;
use App\Models\WhatsappMessage;
use App\Models\WhatsappTemplate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class WhatsappCloudService
{
    private const GRAPH_VERSION = 'v25.0';

    public function getConfig(int $companyId): array
    {
        $settings = Setting::where('company_id', $companyId)
            ->where('group', 'whatsapp')
            ->pluck('value', 'key');

        $token = null;
        if (! empty($settings['wa_access_token'])) {
            try {
                $token = Crypt::decryptString($settings['wa_access_token']);
            } catch (\Throwable) {
                $token = $settings['wa_access_token'];
            }
        }

        $appSecret = null;
        if (! empty($settings['wa_app_secret'])) {
            try {
                $appSecret = Crypt::decryptString($settings['wa_app_secret']);
            } catch (\Throwable) {
                $appSecret = $settings['wa_app_secret'];
            }
        }

        return [
            'enabled' => ($settings['wa_enabled'] ?? '0') === '1',
            'phone_number_id' => $settings['wa_phone_number_id'] ?? null,
            'business_account_id' => $settings['wa_business_account_id'] ?? null,
            'access_token' => $token,
            'verify_token' => $settings['wa_webhook_verify_token'] ?? 'unique-world-crm-verify',
            'app_secret' => $appSecret,
            'quote_template_name' => $settings['wa_quote_template_name'] ?? null,
            'quote_template_language' => $settings['wa_quote_template_language'] ?? null,
        ];
    }

    public function isConfigured(int $companyId): bool
    {
        $cfg = $this->getConfig($companyId);

        return $cfg['enabled'] && ! empty($cfg['phone_number_id']) && ! empty($cfg['access_token']);
    }

    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';
        if (strlen($digits) === 10) {
            return '91' . $digits;
        }

        return $digits;
    }

    /**
     * Send a 2-way WhatsApp text message via Meta Cloud API (with graceful fallback when unconfigured).
     */
    public function sendTextMessage(int $companyId, string $toPhone, string $body, array $context = []): WhatsappMessage
    {
        $normalized = $this->normalizePhone($toPhone);
        $userId = $context['user_id'] ?? Auth::id();

        $msg = WhatsappMessage::create([
            'company_id' => $companyId,
            'lead_id' => $context['lead_id'] ?? null,
            'customer_id' => $context['customer_id'] ?? null,
            'user_id' => $userId,
            'direction' => 'outbound',
            'phone_number' => $normalized,
            'message_type' => 'text',
            'template_name' => $context['template_name'] ?? null,
            'body' => $body,
            'status' => 'pending',
        ]);

        return $this->dispatchMessage($msg, $this->getConfig($companyId), [
            'type' => 'text',
            'text' => ['preview_url' => true, 'body' => $body],
        ]);
    }

    /**
     * Resolve an active, Meta-approved template by its CRM template code.
     */
    public function resolveTemplateForCode(int $companyId, string $code): ?WhatsappTemplate
    {
        $template = WhatsappTemplate::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('code', $code)
            ->where('is_active', true)
            ->whereNotNull('meta_template_name')
            ->where('meta_template_name', '!=', '')
            ->where('meta_status', 'approved')
            ->first();

        return $template ?: null;
    }

    /**
     * Build ordered Meta {{1}}..{{N}} body parameter strings from template available_variables.
     */
    public function buildTemplateParameters(WhatsappTemplate $template, array $variables): array
    {
        $orderedKeys = is_array($template->available_variables) ? $template->available_variables : [];
        $params = [];

        foreach ($orderedKeys as $rawKey) {
            $cleanKey = trim((string) $rawKey, '{} ');
            $val = $variables[$rawKey] ?? $variables[$cleanKey] ?? null;
            $str = trim((string) $val);
            if ($str === '') {
                $str = str_contains($cleanKey, 'contact') ? 'Customer' : 'N/A';
            }
            $params[] = mb_substr($str, 0, 1024);
        }

        return $params;
    }

    /**
     * Send a Meta-approved WhatsApp template message with ordered {{1}}..{{N}} body parameters.
     */
    public function sendTemplateMessage(
        int $companyId,
        string $toPhone,
        string $templateName,
        string $languageCode = 'en',
        array $bodyParams = [],
        array $context = []
    ): WhatsappMessage {
        $normalized = $this->normalizePhone($toPhone);
        $userId = $context['user_id'] ?? Auth::id();
        $renderedBody = (string) ($context['body'] ?? ('[Template: ' . $templateName . ']'));

        $msg = WhatsappMessage::create([
            'company_id' => $companyId,
            'lead_id' => $context['lead_id'] ?? null,
            'customer_id' => $context['customer_id'] ?? null,
            'user_id' => $userId,
            'direction' => 'outbound',
            'phone_number' => $normalized,
            'message_type' => 'template',
            'template_name' => $templateName,
            'body' => $renderedBody,
            'status' => 'pending',
        ]);

        $templatePayload = [
            'name' => $templateName,
            'language' => ['code' => $languageCode ?: 'en'],
        ];

        $cleanParams = array_values(array_filter(
            array_map(fn ($v) => trim((string) $v), $bodyParams),
            fn ($v) => $v !== ''
        ));
        if (! empty($cleanParams)) {
            $templatePayload['components'] = [[
                'type' => 'body',
                'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => $v], $cleanParams),
            ]];
        }

        return $this->dispatchMessage($msg, $this->getConfig($companyId), [
            'type' => 'template',
            'template' => $templatePayload,
        ]);
    }

    /**
     * Upload the generated PDF and send the approved document template by media ID.
     */
    public function sendQuotationTemplate(Quotation $quotation, string $phone, string $pdf): WhatsappMessage
    {
        $companyId = (int) $quotation->company_id;
        $cfg = $this->getConfig($companyId);
        $msg = WhatsappMessage::create([
            'company_id' => $companyId,
            'lead_id' => $quotation->lead_id,
            'customer_id' => $quotation->customer_id,
            'user_id' => Auth::id(),
            'direction' => 'outbound',
            'phone_number' => $this->normalizePhone($phone),
            'message_type' => 'template',
            'template_name' => $cfg['quote_template_name'],
            'body' => $quotation->whatsappHistoryLabel(),
            'status' => 'pending',
        ]);

        if (! $cfg['quote_template_name'] || ! $cfg['quote_template_language']) {
            $msg->update(['status' => 'failed', 'error_message' => 'Configure the approved quotation template and language in Company Settings.']);

            return $msg->fresh();
        }

        if (! $cfg['enabled'] || empty($cfg['phone_number_id']) || empty($cfg['access_token'])) {
            $msg->update(['status' => 'failed', 'error_message' => 'Cloud API is not configured. Check Company Settings.']);

            return $msg->fresh();
        }
        if (! str_starts_with($pdf, '%PDF-')) {
            $msg->update(['status' => 'failed', 'error_message' => 'The generated quotation is not a valid PDF.']);

            return $msg->fresh();
        }

        $safeNumber = trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', $quotation->quotation_number), '-');
        $filename = 'Quotation-'.substr($safeNumber ?: (string) $quotation->id, 0, 80).'.pdf';
        try {
            $upload = Http::withToken($cfg['access_token'])
                ->timeout(30)
                ->attach('file', $pdf, $filename, ['Content-Type' => 'application/pdf'])
                ->post('https://graph.facebook.com/'.self::GRAPH_VERSION."/{$cfg['phone_number_id']}/media", [
                    'messaging_product' => 'whatsapp',
                    'type' => 'application/pdf',
                ]);
            $mediaId = $upload->json('id');
            if (! $upload->successful() || ! is_string($mediaId) || $mediaId === '') {
                $msg->update(['status' => 'failed', 'error_message' => 'WhatsApp could not upload the quotation PDF. Check the Cloud API settings.']);

                return $msg->fresh();
            }
        } catch (\Throwable) {
            $msg->update(['status' => 'failed', 'error_message' => 'WhatsApp could not upload the quotation PDF.']);

            return $msg->fresh();
        }

        return $this->dispatchMessage($msg, $cfg, [
            'type' => 'template',
            'template' => [
                'name' => $cfg['quote_template_name'],
                'language' => ['code' => $cfg['quote_template_language']],
                'components' => [
                    ['type' => 'header', 'parameters' => [[
                        'type' => 'document',
                        'document' => ['id' => $mediaId, 'filename' => $filename],
                    ]]],
                    ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $quotation->quotation_number]]],
                ],
            ],
        ]);
    }

    private function dispatchMessage(WhatsappMessage $msg, array $cfg, array $content): WhatsappMessage
    {

        if (! ($cfg['enabled'] && ! empty($cfg['phone_number_id']) && ! empty($cfg['access_token']))) {
            $msg->update([
                'status' => 'pending',
                'error_message' => 'Cloud API is not configured. Check Company Settings.',
            ]);
            return $msg->fresh();
        }

        try {
            $endpoint = 'https://graph.facebook.com/'.self::GRAPH_VERSION."/{$cfg['phone_number_id']}/messages";
            $response = Http::withToken($cfg['access_token'])
                ->timeout(15)
                ->post($endpoint, array_merge([
                    'messaging_product' => 'whatsapp',
                    'recipient_type' => 'individual',
                    'to' => $msg->phone_number,
                ], $content));

            if ($response->successful() && $response->json('messages.0.id')) {
                $waMessageId = $response->json('messages.0.id');
                $msg->update([
                    'wa_message_id' => $waMessageId,
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);
            } else {
                $errCode = $response->json('error.code');
                $rawErr = $response->json('error.message') ?? 'WhatsApp did not return a message ID.';
                if ((int) $errCode === 131047) {
                    $rawErr = '24h window expired: use an approved Meta Template (' . $rawErr . ')';
                }
                $msg->update([
                    'status' => 'failed',
                    'error_message' => mb_substr($rawErr, 0, 500),
                ]);
            }
        } catch (\Throwable $e) {
            $msg->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 500),
            ]);
        }

        if ($msg->status === 'sent') {
            $this->logLeadActivity((int) $msg->company_id, $msg->lead_id, $msg->user_id, $msg->body);
        }

        return $msg->fresh();
    }

    protected function logLeadActivity(int $companyId, ?int $leadId, ?int $userId, string $body): void
    {
        if (! $leadId) {
            return;
        }
        $lead = Lead::withoutGlobalScopes()->find($leadId);
        if (! $lead) {
            return;
        }

        LeadActivity::create([
            'company_id' => $companyId,
            'lead_id' => $lead->id,
            'user_id' => $userId ?? $lead->owner_id,
            'action_by_name' => Auth::user()?->name ?? 'System Automation',
            'activity_type' => 'whatsapp_sent',
            'description' => 'WhatsApp message: ' . mb_substr($body, 0, 120),
        ]);
    }
}
