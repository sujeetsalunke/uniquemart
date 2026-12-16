<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Setting;
use App\Models\WhatsappMessage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class WhatsappCloudService
{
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
     * Send the configured approved template with a PDF document header.
     */
    public function sendQuotationTemplate(int $companyId, string $phone, string $number, string $pdfUrl, array $context = []): WhatsappMessage
    {
        $cfg = $this->getConfig($companyId);
        $msg = WhatsappMessage::create([
            'company_id' => $companyId,
            'lead_id' => $context['lead_id'] ?? null,
            'customer_id' => $context['customer_id'] ?? null,
            'user_id' => $context['user_id'] ?? Auth::id(),
            'direction' => 'outbound',
            'phone_number' => $this->normalizePhone($phone),
            'message_type' => 'template',
            'template_name' => $cfg['quote_template_name'],
            'body' => "Quotation {$number}",
            'media_url' => $pdfUrl,
            'status' => 'pending',
        ]);

        if (! $cfg['quote_template_name'] || ! $cfg['quote_template_language']) {
            $msg->update(['status' => 'failed', 'error_message' => 'Configure the approved quotation template and language in Company Settings.']);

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
                        'document' => ['link' => $pdfUrl, 'filename' => 'Quotation.pdf'],
                    ]]],
                    ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $number]]],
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
            $endpoint = "https://graph.facebook.com/v20.0/{$cfg['phone_number_id']}/messages";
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
                $msg->update([
                    'status' => 'failed',
                    'error_message' => mb_substr($response->json('error.message') ?? 'WhatsApp did not return a message ID.', 0, 500),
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
