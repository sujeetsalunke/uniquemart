<?php

namespace App\Services;

use App\Models\Company;
use App\Models\DripEnrollment;
use App\Models\DripSequence;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadFollowup;

class DripSequenceService
{
    public function __construct(
        protected EmailService $emailService,
        protected WhatsappCloudService $whatsappService,
        protected NotificationService $notificationService
    ) {}

    public function enrollLead(DripSequence $sequence, Lead $lead): DripEnrollment
    {
        $firstStep = $sequence->steps()->orderBy('step_order')->first();
        $nextRun = $firstStep
            ? now()->addDays((int) $firstStep->delay_days)
            : now();

        $existing = DripEnrollment::withoutGlobalScopes()
            ->where('sequence_id', $sequence->id)
            ->where('lead_id', $lead->id)
            ->first();

        if ($existing) {
            if ($existing->status !== 'active') {
                $existing->update([
                    'status' => 'active',
                    'current_step_order' => 0,
                    'next_run_at' => $nextRun,
                    'enrolled_at' => now(),
                    'completed_at' => null,
                ]);
            }
            return $existing->fresh();
        }

        return DripEnrollment::create([
            'company_id' => $lead->company_id,
            'sequence_id' => $sequence->id,
            'lead_id' => $lead->id,
            'current_step_order' => 0,
            'status' => 'active',
            'next_run_at' => $nextRun,
            'enrolled_at' => now(),
        ]);
    }

    public function autoEnrollOnNewLead(Lead $lead): void
    {
        $sequences = DripSequence::withoutGlobalScopes()
            ->where('company_id', $lead->company_id)
            ->where('is_active', true)
            ->where('trigger_type', 'new_lead')
            ->get();

        foreach ($sequences as $seq) {
            $this->enrollLead($seq, $lead);
        }
    }

    public function stopActiveEnrollmentsForLead(Lead $lead): void
    {
        DripEnrollment::withoutGlobalScopes()
            ->where('lead_id', $lead->id)
            ->where('status', 'active')
            ->update([
                'status' => 'stopped_converted',
                'next_run_at' => null,
                'completed_at' => now(),
            ]);
    }

    /**
     * Execute due drip sequence steps across active enrollments.
     */
    public function processDueEnrollments(?int $companyId = null): int
    {
        $enrollments = DripEnrollment::withoutGlobalScopes()
            ->with(['sequence.steps', 'lead.status'])
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->where('status', 'active')
            ->whereNotNull('next_run_at')
            ->where('next_run_at', '<=', now())
            ->get();

        $executed = 0;

        foreach ($enrollments as $enrollment) {
            $lead = $enrollment->lead;
            $sequence = $enrollment->sequence;

            if (! $lead || ! $sequence || ! $sequence->is_active) {
                continue;
            }

            if ($lead->won_at || $lead->lost_at || $lead->status?->is_won || $lead->status?->is_lost) {
                $this->stopActiveEnrollmentsForLead($lead);
                continue;
            }

            $steps = $sequence->steps->sortBy('step_order')->values();
            $nextStep = $steps->first(fn ($s) => (int) $s->step_order > (int) $enrollment->current_step_order);

            if (! $nextStep) {
                $enrollment->update([
                    'status' => 'completed',
                    'next_run_at' => null,
                    'completed_at' => now(),
                ]);
                continue;
            }

            $company = Company::find($lead->company_id);
            $vars = [
                'customer_name' => $lead->contact_name ?: $lead->company_name,
                'contact_name' => $lead->contact_name ?: $lead->company_name,
                'company_name' => $company?->name ?? 'Unique World',
                'step_name' => $sequence->name,
                'lead_code' => $lead->lead_code,
            ];

            $body = $this->emailService->renderTemplate($nextStep->message_body, $vars);
            $subject = $this->emailService->renderTemplate((string) ($nextStep->subject ?? $sequence->name), $vars);

            $skipped = false;
            if ($nextStep->channel === 'email' && $lead->email) {
                $body = $this->emailService->renderHtmlTemplate($nextStep->message_body, $vars);
                $marketing = app(EmailMarketingConsent::class)->prepare((int) $lead->company_id, $lead->email, $body);
                if ($marketing === null) {
                    $skipped = true;
                } else {
                    $this->emailService->sendEmail([
                        'company_id' => $lead->company_id, 'lead_id' => $lead->id,
                        'to_email' => $lead->email, 'subject' => $subject, ...$marketing,
                    ]);
                }
            } elseif ($nextStep->channel === 'email') {
                $skipped = true;
            } elseif ($nextStep->channel === 'whatsapp' && ($lead->whatsapp_number || $lead->phone)) {
                $waPhone = (string) ($lead->whatsapp_number ?: $lead->phone);
                $approvedFollowup = $this->whatsappService->resolveTemplateForCode((int) $lead->company_id, 'FOLLOWUP_REMINDER');
                if ($approvedFollowup) {
                    $params = $this->whatsappService->buildTemplateParameters($approvedFollowup, [
                        'contact_name' => $lead->contact_name ?: 'Customer',
                        'quote_code' => $lead->lead_code ?: 'INQ',
                        'company_name' => $lead->company_name ?: 'Unique World',
                    ]);
                    $this->whatsappService->sendTemplateMessage(
                        (int) $lead->company_id,
                        $waPhone,
                        (string) $approvedFollowup->meta_template_name,
                        (string) ($approvedFollowup->meta_language ?: 'en'),
                        $params,
                        ['lead_id' => $lead->id, 'body' => strip_tags($body)]
                    );
                } else {
                    $this->whatsappService->sendTextMessage(
                        (int) $lead->company_id,
                        $waPhone,
                        strip_tags($body),
                        ['lead_id' => $lead->id]
                    );
                }
            } elseif ($nextStep->channel === 'internal_task' && $lead->owner_id) {
                LeadFollowup::create([
                    'company_id' => $lead->company_id,
                    'lead_id' => $lead->id,
                    'user_id' => $lead->owner_id,
                    'scheduled_at' => now()->addHours(2),
                    'outcome' => 'pending',
                    'notes' => "[Drip: {$sequence->name}] " . strip_tags($body),
                ]);
                $this->notificationService->notify(
                    (int) $lead->company_id,
                    (int) $lead->owner_id,
                    'sla_escalation',
                    "Drip Task: {$lead->lead_code}",
                    strip_tags($body),
                    "/leads/{$lead->id}"
                );
            }

            LeadActivity::create([
                'company_id' => $lead->company_id,
                'lead_id' => $lead->id,
                'user_id' => $lead->owner_id,
                'action_by_name' => 'Drip Engine',
                'activity_type' => $skipped ? 'drip_step_skipped' : 'drip_step_sent',
                'description' => "Drip '{$sequence->name}' Step #{$nextStep->step_order} ({$nextStep->channel}) ".($skipped ? 'skipped for missing consent or unsubscribe configuration.' : 'executed.'),
            ]);

            $followingStep = $steps->first(fn ($s) => (int) $s->step_order > (int) $nextStep->step_order);

            if ($followingStep) {
                $deltaDays = max(1, (int) $followingStep->delay_days - (int) $nextStep->delay_days);
                $enrollment->update([
                    'current_step_order' => $nextStep->step_order,
                    'next_run_at' => now()->addDays($deltaDays),
                ]);
            } else {
                $enrollment->update([
                    'current_step_order' => $nextStep->step_order,
                    'status' => 'completed',
                    'next_run_at' => null,
                    'completed_at' => now(),
                ]);
            }

            if (! $skipped) {
                $executed++;
            }
        }

        return $executed;
    }
}
