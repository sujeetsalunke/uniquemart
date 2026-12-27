<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\MarketingCampaign;
use App\Models\MarketingCampaignRecipient;
use Illuminate\Support\Collection;

class CampaignService
{
    public function __construct(
        protected EmailService $emailService,
        protected WhatsappCloudService $whatsappService
    ) {}

    /**
     * Filter Leads or Customers by dynamic segmentation criteria.
     */
    public function queryAudience(int $companyId, string $targetType, array $filters = []): Collection
    {
        if ($targetType === 'customers') {
            return Customer::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('status', 'active')
                ->when(! empty($filters['city']), fn ($q) => $q->where('city', 'like', '%' . trim($filters['city']) . '%'))
                ->orderBy('id')
                ->get();
        }

        return Lead::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->when(! empty($filters['industry']), fn ($q) => $q->where('industry', $filters['industry']))
            ->when(! empty($filters['city']), fn ($q) => $q->where('city', 'like', '%' . trim($filters['city']) . '%'))
            ->when(! empty($filters['status_id']), fn ($q) => $q->where('status_id', (int) $filters['status_id']))
            ->when(! empty($filters['lead_priority']), fn ($q) => $q->where('lead_priority', $filters['lead_priority']))
            ->when(! empty($filters['min_score']), fn ($q) => $q->where('lead_score', '>=', (int) $filters['min_score']))
            ->orderByDesc('lead_score')
            ->get();
    }

    /**
     * Live audience count + reachable destination preview.
     */
    public function previewAudience(int $companyId, string $targetType, string $channel, array $filters = []): array
    {
        $records = $this->queryAudience($companyId, $targetType, $filters);

        $reachable = $records->filter(function ($rec) use ($channel) {
            if ($channel === 'email') {
                return ! empty($rec->email) && app(EmailMarketingConsent::class)->allows((int) $rec->company_id, $rec->email);
            }
            return ! empty($rec->whatsapp_number ?? $rec->phone);
        })->values();

        return [
            'total_matched' => $records->count(),
            'reachable_count' => $reachable->count(),
            'sample' => $reachable->take(5)->map(fn ($r) => [
                'id' => $r->id,
                'name' => $r->company_name ?: ($r->contact_name ?? $r->contact_person),
                'destination' => $channel === 'email' ? $r->email : ($r->whatsapp_number ?? $r->phone),
            ])->values(),
        ];
    }

    /**
     * Execute bulk Email or WhatsApp campaign safely and track per-recipient analytics.
     */
    public function launchCampaign(MarketingCampaign $campaign): MarketingCampaign
    {
        $companyId = (int) $campaign->company_id;
        $company = Company::find($companyId);
        $records = $this->queryAudience($companyId, $campaign->target_type, $campaign->filters_json ?? []);

        $campaign->update([
            'status' => 'running',
            'started_at' => now(),
            'total_recipients' => $records->count(),
        ]);

        $sent = 0;
        $failed = 0;

        foreach ($records as $rec) {
            $recipientType = $campaign->target_type === 'customers' ? 'customer' : 'lead';
            $name = $rec->contact_name ?? $rec->contact_person ?? $rec->company_name ?? 'Valued Client';
            $destination = $campaign->channel === 'email'
                ? trim((string) ($rec->email ?? ''))
                : trim((string) ($rec->whatsapp_number ?? $rec->phone ?? ''));

            if ($destination === '') {
                MarketingCampaignRecipient::updateOrCreate(
                    [
                        'campaign_id' => $campaign->id,
                        'recipient_type' => $recipientType,
                        'recipient_id' => $rec->id,
                    ],
                    [
                        'company_id' => $companyId,
                        'recipient_name' => $name,
                        'destination' => '-',
                        'status' => 'skipped',
                        'error_message' => "Missing {$campaign->channel} address.",
                    ]
                );
                continue;
            }

            $vars = [
                'customer_name' => $name,
                'contact_name' => $name,
                'company_name' => $company?->name ?? 'Unique World',
                'campaign_name' => $campaign->name,
                'lead_code' => $rec->lead_code ?? ($rec->customer_code ?? ''),
            ];

            $renderedBody = $this->emailService->renderTemplate($campaign->message_body, $vars);
            $renderedSubject = $this->emailService->renderTemplate((string) ($campaign->subject ?? 'Update from {{company_name}}'), $vars);

            if ($campaign->channel === 'email') {
                $renderedBody = $this->emailService->renderHtmlTemplate($campaign->message_body, $vars);
                $marketing = app(EmailMarketingConsent::class)->prepare($companyId, $destination, $renderedBody);
                if ($marketing === null) {
                    MarketingCampaignRecipient::updateOrCreate([
                        'campaign_id' => $campaign->id, 'recipient_type' => $recipientType, 'recipient_id' => $rec->id,
                    ], [
                        'company_id' => $companyId, 'recipient_name' => $name, 'destination' => $destination,
                        'status' => 'skipped', 'error_message' => 'Verified marketing consent or HTTPS unsubscribe is unavailable.',
                    ]);
                    continue;
                }
                $log = $this->emailService->sendEmail([
                    'company_id' => $companyId,
                    'lead_id' => $recipientType === 'lead' ? $rec->id : null,
                    'customer_id' => $recipientType === 'customer' ? $rec->id : null,
                    'sent_by' => $campaign->created_by,
                    'template_id' => $campaign->email_template_id,
                    'to_email' => $destination,
                    'subject' => $renderedSubject,
                    ...$marketing,
                ]);
                $ok = $log->status === 'sent';
                $err = $log->error_message;
            } else {
                $campaignTpl = $campaign->whatsapp_template_id
                    ? \App\Models\WhatsappTemplate::withoutGlobalScopes()
                        ->where('company_id', $companyId)
                        ->where('id', $campaign->whatsapp_template_id)
                        ->where('is_active', true)
                        ->where('meta_status', 'approved')
                        ->whereNotNull('meta_template_name')
                        ->where('meta_template_name', '!=', '')
                        ->first()
                    : null;

                $ctx = [
                    'lead_id' => $recipientType === 'lead' ? $rec->id : null,
                    'customer_id' => $recipientType === 'customer' ? $rec->id : null,
                    'user_id' => $campaign->created_by,
                    'body' => strip_tags($renderedBody),
                ];

                if ($campaignTpl) {
                    $params = $this->whatsappService->buildTemplateParameters($campaignTpl, [
                        'contact_name' => $name,
                        'company_name' => $rec->company_name ?? 'Unique World',
                        'quote_code' => 'N/A',
                        'grand_total' => 'N/A',
                        'quote_link' => config('app.url'),
                        'order_code' => 'N/A',
                        'mockup_link' => config('app.url'),
                        'box_count' => '1',
                        'courier_name' => 'Courier',
                        'tracking_no' => 'N/A',
                    ]);
                    $wa = $this->whatsappService->sendTemplateMessage(
                        $companyId,
                        $destination,
                        (string) $campaignTpl->meta_template_name,
                        (string) ($campaignTpl->meta_language ?: 'en'),
                        $params,
                        $ctx
                    );
                } else {
                    $wa = $this->whatsappService->sendTextMessage($companyId, $destination, strip_tags($renderedBody), $ctx);
                }
                $ok = $wa->status !== 'failed';
                $err = $wa->status === 'failed' ? $wa->error_message : null;
            }

            MarketingCampaignRecipient::updateOrCreate(
                [
                    'campaign_id' => $campaign->id,
                    'recipient_type' => $recipientType,
                    'recipient_id' => $rec->id,
                ],
                [
                    'company_id' => $companyId,
                    'recipient_name' => $name,
                    'destination' => $destination,
                    'status' => $ok ? 'sent' : 'failed',
                    'error_message' => $err,
                    'sent_at' => $ok ? now() : null,
                ]
            );

            $ok ? $sent++ : $failed++;
        }

        $campaign->update([
            'status' => 'completed',
            'sent_count' => $sent,
            'failed_count' => $failed,
            'completed_at' => now(),
        ]);

        return $campaign->fresh();
    }

    public function processScheduledCampaigns(?int $companyId = null): int
    {
        $due = MarketingCampaign::withoutGlobalScopes()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->where('status', 'scheduled')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->get();

        foreach ($due as $campaign) {
            $this->launchCampaign($campaign);
        }

        return $due->count();
    }
}
