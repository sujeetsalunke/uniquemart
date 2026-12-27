<?php

namespace App\Services;

use App\Jobs\SendEmailCenterDispatch;
use App\Models\Customer;
use App\Models\EmailCenterVersion;
use App\Models\EmailDispatch;
use App\Models\EmailRecipientPreference;
use App\Models\EmailTemplate;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use App\Support\EmailHtmlSanitizer;
use DomainException;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class EmailCenterDispatchService
{
    public function __construct(private EmailService $email, private PermissionService $permissions) {}

    /** Queue a user initiated quotation email with its published template and PDF. */
    public function enqueueQuotation(int $companyId, int $userId, int $versionId, string $requestId, array $payload): EmailDispatch
    {
        $version = EmailCenterVersion::where('company_id', $companyId)->findOrFail($versionId);
        if ($version->state !== 'published') {
            throw new InvalidArgumentException('The published quotation template changed. Reopen the email form.');
        }
        $template = \App\Models\EmailCenterTemplate::where('company_id', $companyId)->findOrFail($version->template_id);
        if ($template->template_key !== 'quotation_pdf' || (int) $template->published_version_id !== $versionId || empty($payload['quotation_id'])) {
            throw new InvalidArgumentException('The published quotation template changed. Reopen the email form.');
        }
        $refs = array_intersect_key($payload, array_flip([
            'lead_id', 'customer_id', 'quotation_id', 'order_id', 'template_id', 'cc_email',
            'attach_quotation_pdf', 'attach_catalog_pdf',
        ]));
        $quotation = Quotation::where('company_id', $companyId)->findOrFail($payload['quotation_id']);
        $refs['quotation_fingerprint'] = $this->quotationFingerprint($quotation);
        $subject = str_replace(["\r", "\n"], ' ', $payload['subject']);
        $body = EmailHtmlSanitizer::clean($payload['body_html']);
        $content = html_entity_decode($subject.' '.$body, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (str_contains($content, '{{') || preg_match('~/q/[a-zA-Z0-9_-]+~i', $content)) {
            throw new InvalidArgumentException('Remove unresolved variables and public quotation links.');
        }
        $attributes = [
            'company_id' => $companyId, 'idempotency_key' => 'manual:'.$requestId,
            'event_key' => 'quotation_pdf', 'entity_type' => 'quotation',
            'entity_id' => (int) $payload['quotation_id'], 'template_version_id' => $versionId,
            'recipient' => trim($payload['to_email']), 'subject' => $subject, 'body_html' => $body,
            'attachment_refs' => $refs, 'created_by' => $userId,
        ];

        return DB::transaction(function () use ($attributes, $companyId) {
            $dispatch = EmailDispatch::firstOrCreate(
                ['company_id' => $companyId, 'idempotency_key' => $attributes['idempotency_key']],
                $attributes
            );
            if (! $dispatch->wasRecentlyCreated) {
                foreach ($attributes as $key => $value) {
                    if ($dispatch->{$key} != $value) {
                        throw new InvalidArgumentException('This request ID was already used for a different email.');
                    }
                }
            } else {
                $this->schedule($companyId, $dispatch->id);
            }

            return $dispatch;
        }, 3);
    }

    private function quotationFingerprint(Quotation $quotation): string
    {
        $header = $quotation->only([
            'quotation_number', 'version_number', 'customer_id', 'lead_id', 'bank_account_id', 'payment_mode_id',
            'dispatch_method_id', 'is_igst', 'terms_and_conditions_snapshot', 'subtotal_amount', 'discount_amount',
            'round_off_amount', 'tax_amount', 'total_amount', 'valid_until', 'internal_approval_status',
        ]);
        $items = QuotationItem::withoutGlobalScopes()->where('company_id', $quotation->company_id)
            ->where('quotation_id', $quotation->id)->orderBy('id')->get()
            ->map(fn (QuotationItem $item) => $item->only(['id', ...$item->getFillable()]))->all();

        return hash('sha256', json_encode([$header, $items], JSON_THROW_ON_ERROR));
    }

    private function schedule(int $companyId, int $dispatchId): void
    {
        DB::afterCommit(function () use ($companyId, $dispatchId) {
            try {
                Bus::dispatch(new SendEmailCenterDispatch($dispatchId, $companyId));
            } catch (Throwable) {
                EmailDispatch::withoutGlobalScopes()->where('company_id', $companyId)->where('id', $dispatchId)
                    ->where('state', 'queued')->update(['error_code' => 'queue_unavailable']);
            }
        });
    }

    public function requeue(int $companyId, int $dispatchId): void
    {
        DB::transaction(function () use ($companyId, $dispatchId) {
            $dispatch = EmailDispatch::where('company_id', $companyId)->lockForUpdate()->findOrFail($dispatchId);
            if (! in_array($dispatch->state, ['queued', 'failed'], true) || $dispatch->attempts >= 3
                || ($dispatch->state === 'failed' && $dispatch->error_code !== 'preflight_failed')) {
                throw new InvalidArgumentException('Only queued or preflight failed emails with fewer than three attempts can be requeued.');
            }
            $dispatch->update(['state' => 'queued', 'error_code' => null, 'next_attempt_at' => null]);
            $this->schedule($companyId, $dispatchId);
        }, 3);
    }

    /** Validate the current actor, records and suppression before contacting SMTP. */
    private function checkQuotation(EmailDispatch $dispatch): array
    {
        $companyId = (int) $dispatch->company_id;
        $user = User::withoutGlobalScopes()->where('company_id', $companyId)->where('status', 'active')->find($dispatch->created_by);
        $refs = $dispatch->attachment_refs ?? [];
        $quotation = Quotation::withoutGlobalScopes()->where('company_id', $companyId)->whereNull('deleted_at')->find($dispatch->entity_id);
        if (! $user || ! $quotation || ! $quotation->canBeSharedWithCustomer()
            || ! $this->permissions->hasPermission($user, 'email', 'create')
            || ! $this->permissions->canAccessOwner($user, 'quotations', 'view', $quotation->created_by_id)) {
            throw new DomainException('Quotation or sender is no longer authorized.');
        }
        if ((int) ($refs['quotation_id'] ?? 0) !== (int) $quotation->id || empty($refs['attach_quotation_pdf'])) {
            throw new DomainException('Quotation attachment is required.');
        }
        if (! isset($refs['quotation_fingerprint']) || ! hash_equals($refs['quotation_fingerprint'], $this->quotationFingerprint($quotation))) {
            throw new DomainException('Quotation changed after the email was queued.');
        }
        $checks = [
            'lead_id' => [Lead::class, 'leads', 'update', ['owner_id']],
            'customer_id' => [Customer::class, 'customers', 'update', ['account_owner_id']],
            'order_id' => [Order::class, 'orders', 'view', ['created_by_id', 'assigned_to_id']],
        ];
        foreach ($checks as $key => [$model, $module, $action, $owners]) {
            if (empty($refs[$key])) {
                continue;
            }
            $record = $model::withoutGlobalScopes()->where('company_id', $companyId)->find($refs[$key]);
            if (! $record || (method_exists($record, 'trashed') && $record->trashed())
                || ! $this->permissions->canAccessOwner($user, $module, $action, array_map(fn ($owner) => $record->{$owner}, $owners))) {
                throw new DomainException('A related record is no longer authorized.');
            }
        }
        if (! empty($refs['template_id']) && ! EmailTemplate::withoutGlobalScopes()->where('company_id', $companyId)->whereKey($refs['template_id'])->exists()) {
            throw new DomainException('The related template is no longer authorized.');
        }
        $recipients = array_filter([$dispatch->recipient, $refs['cc_email'] ?? null]);
        $hashes = array_map([EmailRecipientPreference::class, 'hashAddress'], $recipients);
        $suppressed = EmailRecipientPreference::withoutGlobalScopes()->where('company_id', $companyId)
            ->whereIn('recipient_hash', $hashes)
            ->where('channel', 'email')->where('purpose', 'transactional')->where('state', 'suppressed')->exists();
        if ($suppressed) {
            throw new DomainException('Recipient is suppressed.');
        }

        return [$quotation, $refs];
    }

    public function process(int $companyId, int $dispatchId): void
    {
        $initial = EmailDispatch::withoutGlobalScope('company_id')->where('company_id', $companyId)->find($dispatchId);
        if (($initial?->attachment_refs['mode'] ?? null) === 'manual') {
            app(EmailCenterManualService::class)->process($companyId, $dispatchId);
            return;
        }
        $eventKey = $initial?->event_key;
        if ($eventKey && $eventKey !== 'quotation_pdf') {
            app(EmailCenterEventService::class)->process($companyId, $dispatchId);
            return;
        }
        $dispatch = DB::transaction(function () use ($companyId, $dispatchId) {
            $row = EmailDispatch::withoutGlobalScopes()->where('company_id', $companyId)->lockForUpdate()->find($dispatchId);
            if (! $row || $row->state !== 'queued' || $row->attempts >= 3 || $row->next_attempt_at?->isFuture()) {
                return null;
            }
            $row->update(['state' => 'sending', 'attempts' => $row->attempts + 1, 'error_code' => null]);

            return $row;
        }, 3);
        if (! $dispatch) {
            return;
        }
        try {
            [$quotation, $refs] = $this->checkQuotation($dispatch);
            EmailCenterEventService::preflight($this->email, $companyId);
        } catch (DomainException) {
            $dispatch->update(['state' => 'suppressed', 'error_code' => 'authorization_or_preference']);

            return;
        } catch (Throwable $e) {
            EmailCenterEventService::preflightFailed($dispatch, $e);

            return;
        }
        // Once transport starts, a failure may mean SMTP accepted the message.
        // Never retry that case automatically or from the ordinary retry button.
        try {
            $log = $this->email->sendEmail(array_merge($refs, [
                'company_id' => $companyId, 'sent_by' => $dispatch->created_by,
                'to_email' => $dispatch->recipient, 'subject' => $dispatch->subject, 'body_html' => $dispatch->body_html,
            ]));
            if ($log->status !== 'sent') {
                $dispatch->update(['state' => 'ambiguous', 'error_code' => 'transport_uncertain']);

                return;
            }
            $dispatch->update(['state' => 'accepted', 'accepted_at' => now()]);
        } catch (Throwable) {
            $dispatch->update(['state' => 'ambiguous', 'error_code' => 'transport_uncertain']);

            return;
        }
        try {
            Quotation::withoutGlobalScopes()->where('company_id', $companyId)->whereKey($quotation->id)
                ->whereNull('sent_at')->update(['sent_at' => now()]);
        } catch (Throwable) {
            Log::warning('Email accepted but quotation timestamp could not be updated.', ['dispatch_id' => $dispatchId]);
        }
    }
}
