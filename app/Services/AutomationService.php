<?php

namespace App\Services;

use App\Models\AutomationLog;
use App\Models\Company;
use App\Models\Customer;
use App\Models\EmailTemplate;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Order;
use App\Models\Quotation;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class AutomationService
{
    public function __construct(
        protected EmailService $emailService,
        protected NotificationService $notificationService
    ) {}

    /**
     * Run all enabled automation pipelines for a company (or all companies).
     */
    public function run(?int $companyId = null): array
    {
        $companyIds = $companyId
            ? [$companyId]
            : Company::pluck('id')->all();

        $summary = [
            'followup_escalations' => 0,
            'quotation_followups' => 0,
            'reorder_reminders' => 0,
        ];

        foreach ($companyIds as $cid) {
            $settings = Setting::where('company_id', $cid)->pluck('value', 'key');

            if (($settings['auto_followup_escalations'] ?? '1') === '1') {
                $summary['followup_escalations'] += $this->runFollowupEscalations((int) $cid);
            }

            if (($settings['auto_quotation_followups'] ?? '1') === '1') {
                $summary['quotation_followups'] += $this->runQuotationFollowups((int) $cid);
            }

            if (($settings['auto_90d_reorder_reminders'] ?? '1') === '1') {
                $summary['reorder_reminders'] += $this->run90DayReorderReminders((int) $cid);
            }
        }

        return $summary;
    }

    /**
     * Automated 1d, 3d, 7d, 15d no-action escalation reminders for open leads.
     */
    public function runFollowupEscalations(int $companyId): int
    {
        $milestones = [
            '1d' => 1,
            '3d' => 3,
            '7d' => 7,
            '15d' => 15,
        ];

        $leads = Lead::withoutGlobalScopes()
            ->with('status')
            ->where('company_id', $companyId)
            ->get()
            ->filter(fn ($lead) => ! ($lead->status?->is_won || $lead->status?->is_lost));

        $count = 0;

        foreach ($leads as $lead) {
            $lastTouch = $lead->last_contacted_at ?? $lead->created_at;
            if (! $lastTouch) {
                continue;
            }
            $daysUntouched = (int) $lastTouch->diffInDays(now());

            foreach ($milestones as $milestoneKey => $thresholdDays) {
                if ($daysUntouched < $thresholdDays) {
                    continue;
                }

                if ($this->alreadyExecuted($companyId, 'followup_escalation', 'lead', $lead->id, $milestoneKey)) {
                    continue;
                }

                $title = "Lead {$lead->lead_code} Untouched ({$thresholdDays}+ Days)";
                $msg = "{$lead->company_name} ({$lead->contact_name}) has had no activity for {$daysUntouched} day(s). Please follow up immediately.";

                if ($lead->owner_id) {
                    $this->notificationService->notify(
                        $companyId,
                        (int) $lead->owner_id,
                        'sla_escalation',
                        $title,
                        $msg,
                        "/leads/{$lead->id}"
                    );
                }

                if ($thresholdDays >= 3) {
                    $this->notificationService->notifyRoles(
                        $companyId,
                        ['admin', 'sales_manager'],
                        'sla_escalation',
                        "[Escalation] {$title}",
                        $msg,
                        "/leads/{$lead->id}"
                    );
                }

                LeadActivity::create([
                    'company_id' => $companyId,
                    'lead_id' => $lead->id,
                    'user_id' => $lead->owner_id,
                    'action_by_name' => 'Automation Engine',
                    'activity_type' => 'sla_escalation',
                    'description' => "Automated {$milestoneKey} follow-up escalation triggered ({$daysUntouched} days without activity).",
                ]);

                $this->recordExecution($companyId, 'followup_escalation', 'lead', $lead->id, $milestoneKey, 'notification', 'sent');
                $count++;
            }
        }

        return $count;
    }

    /**
     * Automated 3d, 7d, 15d follow-up reminders after quotation is sent/created and still pending.
     */
    public function runQuotationFollowups(int $companyId): int
    {
        $milestones = [
            '3d' => 3,
            '7d' => 7,
            '15d' => 15,
        ];

        $quotations = Quotation::withoutGlobalScopes()
            ->with(['lead', 'customer'])
            ->where('company_id', $companyId)
            ->where('customer_acceptance', 'pending')
            ->get();

        $company = Company::find($companyId);
        $count = 0;

        foreach ($quotations as $quote) {
            $referenceDate = $quote->sent_at ?? $quote->created_at;
            if (! $referenceDate) {
                continue;
            }
            $daysElapsed = (int) $referenceDate->diffInDays(now());

            foreach ($milestones as $milestoneKey => $thresholdDays) {
                if ($daysElapsed < $thresholdDays) {
                    continue;
                }

                if ($this->alreadyExecuted($companyId, 'quotation_followup', 'quotation', $quote->id, $milestoneKey)) {
                    continue;
                }

                $toEmail = $quote->customer?->email ?? $quote->lead?->email;
                $clientName = $quote->customer?->contact_person ?? $quote->lead?->contact_name ?? 'Valued Client';
                $channel = 'notification';

                if ($toEmail) {
                    $this->emailService->sendEmail([
                        'company_id' => $companyId,
                        'lead_id' => $quote->lead_id,
                        'customer_id' => $quote->customer_id,
                        'quotation_id' => $quote->id,
                        'to_email' => $toEmail,
                        'subject' => "Gentle Follow-up on Quotation {$quote->quotation_number} — " . ($company?->name ?? 'Unique World'),
                        'body_html' => "<p>Dear {$clientName},</p><p>We are checking in regarding our quotation <strong>{$quote->quotation_number}</strong> (INR " . number_format((float) $quote->grand_total, 2) . "). Please let us know if you need any revisions or samples.</p><p>Best Regards,<br>" . ($company?->name ?? 'Unique World') . '</p>',
                    ]);
                    $channel = 'email';
                }

                if ($quote->created_by_id) {
                    $this->notificationService->notify(
                        $companyId,
                        (int) $quote->created_by_id,
                        'quote_followup',
                        "Quote {$quote->quotation_number} Follow-up ({$thresholdDays}d)",
                        "Automated {$milestoneKey} follow-up triggered for {$clientName}.",
                        "/quotations/{$quote->id}"
                    );
                }

                $this->recordExecution($companyId, 'quotation_followup', 'quotation', $quote->id, $milestoneKey, $channel, 'sent');
                $count++;
            }
        }

        return $count;
    }

    /**
     * Automated 90-day customer reorder reminder after last delivered order.
     */
    public function run90DayReorderReminders(int $companyId): int
    {
        $cutoff = now()->subDays(90);

        $customers = Customer::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->get();

        $company = Company::find($companyId);
        $template = EmailTemplate::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('category', 'reorder_reminder')
            ->where('is_active', true)
            ->first();

        $count = 0;

        foreach ($customers as $customer) {
            $latestDelivered = Order::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('customer_id', $customer->id)
                ->where('status', 'delivered')
                ->whereNotNull('delivered_at')
                ->latest('delivered_at')
                ->first();

            if (! $latestDelivered || $latestDelivered->delivered_at->gt($cutoff)) {
                continue;
            }

            // Skip if customer already placed a newer order after that delivery
            $hasNewerOrder = Order::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('customer_id', $customer->id)
                ->where('id', '!=', $latestDelivered->id)
                ->where('created_at', '>', $latestDelivered->delivered_at)
                ->exists();

            if ($hasNewerOrder) {
                continue;
            }

            if ($this->alreadyExecuted($companyId, 'customer_reorder_90d', 'customer', $customer->id, '90d')) {
                continue;
            }

            $channel = 'notification';
            if ($customer->email) {
                $vars = [
                    'customer_name' => $customer->contact_person ?: $customer->company_name,
                    'company_name' => $company?->name ?? 'Unique World',
                ];
                $subject = $template
                    ? $this->emailService->renderTemplate($template->subject, $vars)
                    : "Time to restock? Reorder Check-in from " . ($company?->name ?? 'Unique World');
                $body = $template
                    ? $this->emailService->renderTemplate($template->body_html, $vars)
                    : "<p>Dear {$vars['customer_name']},</p><p>It has been 90 days since your last delivered order. Let us know if you would like to place a repeat order!</p>";

                $this->emailService->sendEmail([
                    'company_id' => $companyId,
                    'customer_id' => $customer->id,
                    'template_id' => $template?->id,
                    'to_email' => $customer->email,
                    'subject' => $subject,
                    'body_html' => $body,
                ]);
                $channel = 'email';
            }

            $targetUserId = $customer->account_owner_id ?: $latestDelivered->created_by;
            if ($targetUserId) {
                $this->notificationService->notify(
                    $companyId,
                    (int) $targetUserId,
                    'reorder_due',
                    "90-Day Reorder Due: {$customer->company_name}",
                    "Last order ({$latestDelivered->order_number}) was delivered 90+ days ago. Reach out for repeat business.",
                    "/customers/{$customer->id}"
                );
            }

            $this->recordExecution($companyId, 'customer_reorder_90d', 'customer', $customer->id, '90d', $channel, 'sent');
            $count++;
        }

        return $count;
    }

    protected function alreadyExecuted(int $companyId, string $ruleKey, string $entityType, int $entityId, string $milestoneKey): bool
    {
        return AutomationLog::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('rule_key', $ruleKey)
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->where('milestone_key', $milestoneKey)
            ->exists();
    }

    protected function recordExecution(
        int $companyId,
        string $ruleKey,
        string $entityType,
        int $entityId,
        string $milestoneKey,
        string $channel,
        string $status
    ): void {
        DB::table('automation_logs')->insertOrIgnore([
            'company_id' => $companyId,
            'rule_key' => $ruleKey,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'milestone_key' => $milestoneKey,
            'channel' => $channel,
            'status' => $status,
            'executed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
