<?php

namespace App\Services;

use App\Jobs\SendEmailCenterDispatch;
use App\Models\EmailAutomationRule;
use App\Models\EmailCenterTemplate;
use App\Models\EmailCenterVersion;
use App\Models\EmailDispatch;
use App\Models\EmailRecipientPreference;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Throwable;

class EmailCenterEventService
{
    public function __construct(
        private EmailCenterEventResolver $resolver,
        private EmailCenterTemplateService $templates,
        private EmailTemplateRegistry $registry,
        private EmailService $email,
        private EmailMarketingConsent $consent,
    ) {}

    public function automatic(int $companyId, string $key): bool
    {
        return isset(EmailCenterEventResolver::TYPES[$key])
            && EmailAutomationRule::withoutGlobalScope('company_id')->where('company_id', $companyId)
                ->where('event_key', $key)->where('mode', 'automatic')->exists()
            && $this->templates->published($companyId, $key) !== null;
    }

    public function hasRule(int $companyId, string $key): bool
    {
        return EmailAutomationRule::withoutGlobalScope('company_id')->where('company_id', $companyId)
            ->where('event_key', $key)->exists();
    }

    public function canPreview(int $companyId, string $key, int $id, string $context): bool
    {
        $resolved = $this->resolver->resolve($companyId, $key, $id, $context);
        $version = $this->templates->published($companyId, $key);
        if (! $resolved || ! $version) return false;
        if (EmailRecipientPreference::withoutGlobalScope('company_id')->where('company_id', $companyId)
            ->where('recipient_hash', EmailRecipientPreference::hashAddress($resolved['recipient']))
            ->where('channel', 'email')->where('purpose', 'transactional')->where('state', 'suppressed')->exists()) return false;
        if ($resolved['marketing'] && $this->consent->prepare($companyId, $resolved['recipient'], '<p>Preview</p>') === null) return false;
        $this->registry->render($key, $version->subject, $version->body_html, $resolved['values']);
        return true;
    }

    public static function transientPreflight(Throwable $error): bool
    {
        $message = strtolower($error->getMessage());
        return $error instanceof TransportExceptionInterface
            && (bool) preg_match('/connection|timed out|refused|getaddrinfo|network/', $message)
            && ! preg_match('/tls|ssl|certificate|auth|credential/', $message);
    }

    public static function preflight(EmailService $email, int $companyId): void
    {
        $config = $email->resolveMailerName($companyId);
        if (isset($config['mailer']) && Mail::mailer($config['mailer'])->getSymfonyTransport() instanceof EsmtpTransport) {
            $email->checkSmtpConnection($companyId);
        }
    }

    public static function preflightFailed(EmailDispatch $dispatch, Throwable $error): void
    {
        if (self::transientPreflight($error) && $dispatch->attempts < 3) {
            $dispatch->update(['state' => 'queued', 'error_code' => 'preflight_retry',
                'next_attempt_at' => now()->addMinutes($dispatch->attempts === 1 ? 1 : 5)]);
        } else {
            $dispatch->update(['state' => 'failed', 'error_code' => 'preflight_failed']);
        }
    }

    /** Register only after the business transaction commits; failures never undo the business action. */
    public function trigger(int $companyId, string $key, int $id, string $context = ''): void
    {
        DB::afterCommit(function () use ($companyId, $key, $id, $context) {
            try {
                $this->emit($companyId, $key, $id, $context);
            } catch (Throwable) {
                Log::warning('Email Center event could not be recorded.', ['event_key' => $key, 'entity_id' => $id, 'company_id' => $companyId]);
            }
        });
    }

    private function emit(int $companyId, string $key, int $id, string $context): void
    {
        if (! $this->automatic($companyId, $key)) return;
        $resolved = $this->resolver->resolve($companyId, $key, $id, $context);
        if (! $resolved) return;
        $version = $this->templates->published($companyId, $key);
        if (! $version) return;
        $rendered = $this->registry->render($key, $version->subject, $version->body_html, $resolved['values']);
        $dedupe = 'event:'.hash('sha256', implode(':', [$key, $resolved['entity_type'], $id, $context]));
        DB::transaction(function () use ($companyId, $key, $id, $context, $resolved, $version, $rendered, $dedupe) {
            $rule = EmailAutomationRule::withoutGlobalScope('company_id')->where('company_id', $companyId)
                ->where('event_key', $key)->lockForUpdate()->first();
            if (! $rule || $rule->mode !== 'automatic') return;
            $due = $this->nextAllowed($rule, now()->addMinutes($rule->delay_minutes));
            $dispatch = EmailDispatch::withoutGlobalScope('company_id')->firstOrCreate([
                'company_id' => $companyId, 'idempotency_key' => $dedupe,
            ], [
                'event_key' => $key, 'entity_type' => $resolved['entity_type'], 'entity_id' => $id,
                'template_version_id' => $version->id, 'recipient' => $resolved['recipient'],
                'subject' => $rendered['subject'], 'body_html' => $rendered['body_html'],
                'attachment_refs' => ['context' => $context], 'state' => 'queued', 'next_attempt_at' => $due,
            ]);
            if ($dispatch->wasRecentlyCreated && $due->lte(now())) {
                DB::afterCommit(fn () => $this->enqueueJob($companyId, $dispatch->id));
            }
        }, 3);
    }

    private function enqueueJob(int $companyId, int $id): void
    {
        try {
            Bus::dispatch(new SendEmailCenterDispatch($id, $companyId));
        } catch (Throwable) {
            EmailDispatch::withoutGlobalScope('company_id')->where('company_id', $companyId)->whereKey($id)
                ->where('state', 'queued')->update(['error_code' => 'queue_unavailable']);
        }
    }

    private function nextAllowed(EmailAutomationRule $rule, Carbon $time): Carbon
    {
        $local = $time->copy()->setTimezone($rule->timezone);
        $start = $rule->quiet_start ? substr($rule->quiet_start, 0, 5) : null;
        $end = $rule->quiet_end ? substr($rule->quiet_end, 0, 5) : null;
        $clock = $local->format('H:i');
        if ($start && $end && $start !== $end) {
            $overnight = $start > $end;
            $quiet = $overnight ? ($clock >= $start || $clock < $end) : ($clock >= $start && $clock < $end);
            if ($quiet) {
                if ($overnight && $clock >= $start) $local->addDay();
                [$hour, $minute] = array_map('intval', explode(':', $end));
                $local->setTime($hour, $minute);
            }
        }

        return $local->utc();
    }

    public function process(int $companyId, int $id): void
    {
        $initial = EmailDispatch::withoutGlobalScope('company_id')->where('company_id', $companyId)->find($id);
        if (! $initial || ! isset(EmailCenterEventResolver::TYPES[$initial->event_key])) return;
        $dispatch = DB::transaction(function () use ($companyId, $id, $initial) {
            $rule = EmailAutomationRule::withoutGlobalScope('company_id')->where('company_id', $companyId)
                ->where('event_key', $initial->event_key)->lockForUpdate()->first();
            $row = EmailDispatch::withoutGlobalScope('company_id')->where('company_id', $companyId)->lockForUpdate()->find($id);
            if (! $row || $row->state !== 'queued' || $row->attempts >= 3 || $row->next_attempt_at?->isFuture()) return null;
            if (! $rule || $rule->mode !== 'automatic') {
                $row->update(['state' => 'suppressed', 'error_code' => 'rule_disabled']);
                return null;
            }
            $due = $this->nextAllowed($rule, now());
            if ($rule->daily_limit) {
                $start = now()->setTimezone($rule->timezone)->startOfDay()->utc();
                $count = EmailDispatch::withoutGlobalScope('company_id')->where('company_id', $companyId)
                    ->where('event_key', $row->event_key)->where(function ($q) use ($start) {
                        $q->where(fn ($s) => $s->where('state', 'accepted')->where('accepted_at', '>=', $start))
                            ->orWhere(fn ($s) => $s->where('state', 'sending')->where('updated_at', '>=', $start));
                    })->count();
                if ($count >= $rule->daily_limit) {
                    $due = $this->nextAllowed($rule, now()->setTimezone($rule->timezone)->addDay()->startOfDay()->utc());
                }
            }
            if ($due->isFuture()) {
                $row->update(['next_attempt_at' => $due]);
                return null;
            }
            $row->update(['state' => 'sending', 'attempts' => $row->attempts + 1, 'error_code' => null]);
            return $row;
        }, 3);
        if (! $dispatch) return;
        try {
            $context = $dispatch->attachment_refs['context'] ?? '';
            $resolved = $this->resolver->resolve($companyId, $dispatch->event_key, (int) $dispatch->entity_id, $context);
            $version = EmailCenterVersion::withoutGlobalScope('company_id')->where('company_id', $companyId)->find($dispatch->template_version_id);
            $templateMatches = $version && EmailCenterTemplate::withoutGlobalScope('company_id')->where('company_id', $companyId)
                ->whereKey($version->template_id)->where('template_key', $dispatch->event_key)->exists();
            if (! $resolved || ! $templateMatches || strcasecmp($resolved['recipient'], $dispatch->recipient) !== 0) {
                $dispatch->update(['state' => 'suppressed', 'error_code' => 'entity_changed']);
                return;
            }
            $rendered = $this->registry->render($dispatch->event_key, $version->subject, $version->body_html, $resolved['values']);
            if ($rendered['subject'] !== $dispatch->subject || $rendered['body_html'] !== $dispatch->body_html) {
                $dispatch->update(['state' => 'suppressed', 'error_code' => 'entity_changed']);
                return;
            }
            $blocked = EmailRecipientPreference::withoutGlobalScope('company_id')->where('company_id', $companyId)
                ->where('recipient_hash', EmailRecipientPreference::hashAddress($dispatch->recipient))
                ->where('channel', 'email')->where('purpose', 'transactional')->where('state', 'suppressed')->exists();
            $body = $dispatch->body_html;
            $links = [];
            if ($resolved['marketing']) {
                $marketing = $this->consent->prepare($companyId, $dispatch->recipient, $body);
                if (! $marketing) $blocked = true;
                else {
                    $body = $marketing['body_html'];
                    $links = $marketing['sensitive_links'];
                }
            }
            if ($blocked) {
                $dispatch->update(['state' => 'suppressed', 'error_code' => 'recipient_preference']);
                return;
            }
            self::preflight($this->email, $companyId);
        } catch (Throwable $e) {
            self::preflightFailed($dispatch, $e);
            return;
        }
        try {
            $log = $this->email->sendEmail($resolved['refs'] + [
                'company_id' => $companyId, 'sent_by' => null, 'to_email' => $dispatch->recipient,
                'subject' => $dispatch->subject, 'body_html' => $body, 'sensitive_links' => $links,
            ]);
            $dispatch->update($log->status === 'sent'
                ? ['state' => 'accepted', 'accepted_at' => now()]
                : ['state' => 'ambiguous', 'error_code' => 'transport_uncertain']);
        } catch (Throwable) {
            $dispatch->update(['state' => 'ambiguous', 'error_code' => 'transport_uncertain']);
        }
    }

    /** Queue due work, including items left queued by an unavailable queue. */
    public function dispatchDue(): int
    {
        $count = 0;
        EmailDispatch::withoutGlobalScope('company_id')->where('state', 'queued')
            ->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
            ->chunkById(100, function ($rows) use (&$count) {
                foreach ($rows as $row) {
                    $this->enqueueJob((int) $row->company_id, $row->id);
                    $count++;
                }
            });
        return $count;
    }

    /** Scan only explicitly activated rules. Never send a backlog from before activation. */
    public function scanDue(?int $companyId = null, ?string $key = null): void
    {
        $rules = EmailAutomationRule::withoutGlobalScope('company_id')->where('mode', 'automatic')
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($key, fn ($q) => $q->where('event_key', $key))
            ->whereIn('event_key', ['lead_followup', 'lead_escalation', 'quotation_followup', 'quotation_rejected_expiring', 'reorder_reminder'])->get();
        foreach ($rules as $rule) {
            $company = (int) $rule->company_id;
            $since = $rule->updated_at;
            if (! $this->automatic($company, $rule->event_key)) continue;
            if (in_array($rule->event_key, ['lead_followup', 'lead_escalation'], true)) {
                \App\Models\Lead::withoutGlobalScope('company_id')->where('company_id', $company)
                    ->whereNull('won_at')->whereNull('lost_at')->chunkById(100, function ($leads) use ($rule, $company, $since) {
                        foreach ($leads as $lead) {
                            if ($rule->event_key === 'lead_followup') {
                                $due = $lead->next_followup_at;
                                if ($due && $due->gte($since) && $due->lte(now())) {
                                    $this->trigger($company, 'lead_followup', $lead->id, $due->format('YmdHi'));
                                }
                            } else {
                                $last = $lead->last_contacted_at ?? $lead->created_at;
                                $days = $this->milestone($last, [1, 3, 7, 15]);
                                if ($days && $last->copy()->addDays($days)->gte($since)) {
                                    $this->trigger($company, 'lead_escalation', $lead->id, $days.'d');
                                }
                            }
                        }
                    });
            } elseif (in_array($rule->event_key, ['quotation_followup', 'quotation_rejected_expiring'], true)) {
                \App\Models\Quotation::withoutGlobalScope('company_id')->where('company_id', $company)
                    ->whereIn('customer_acceptance', ['sent', 'viewed'])->chunkById(100, function ($quotes) use ($rule, $company, $since) {
                        foreach ($quotes as $quote) {
                            if ($rule->event_key === 'quotation_followup') {
                                $days = $this->milestone($quote->sent_at, [3, 7, 15]);
                                if ($days && $quote->sent_at->copy()->addDays($days)->gte($since)) {
                                    $this->trigger($company, 'quotation_followup', $quote->id, $days.'d');
                                }
                            } elseif ($quote->valid_until && $quote->valid_until->copy()->subDays(3)->gte($since)
                                && $quote->valid_until->lte(today()->addDays(3)) && $quote->valid_until->gte(today())) {
                                $this->trigger($company, 'quotation_rejected_expiring', $quote->id, 'expiring');
                            }
                        }
                    });
            } else {
                \App\Models\Customer::withoutGlobalScope('company_id')->where('company_id', $company)
                    ->chunkById(100, function ($customers) use ($company, $since) {
                        foreach ($customers as $customer) {
                            $last = \App\Models\Order::withoutGlobalScope('company_id')->where('company_id', $company)
                                ->where('customer_id', $customer->id)->where('status', 'delivered')
                                ->whereNotNull('delivered_at')->latest('delivered_at')->first();
                            if ($last && $last->delivered_at->copy()->addDays(90)->lte(now())
                                && $last->delivered_at->copy()->addDays(90)->gte($since)) {
                                $this->trigger($company, 'reorder_reminder', $customer->id, (string) $last->id);
                            }
                        }
                    });
            }
        }
    }

    private function milestone(?Carbon $date, array $days): ?int
    {
        if (! $date) return null;
        $due = null;
        foreach ($days as $day) {
            if ($date->copy()->addDays($day)->lte(now())) $due = $day;
        }
        return $due;
    }
}
