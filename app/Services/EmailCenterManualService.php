<?php

namespace App\Services;

use App\Jobs\SendEmailCenterDispatch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\EmailCenterTemplate;
use App\Models\EmailCenterVersion;
use App\Models\EmailDispatch;
use App\Models\EmailRecipientPreference;
use App\Models\EmailTemplate;
use App\Models\Lead;
use App\Models\Order;
use App\Models\User;
use App\Support\EmailHtmlSanitizer;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class EmailCenterManualService
{
    public const FLOWS = ['manual_email', 'catalog_pdf', 'quotation_pdf', 'order_confirmation', 'lead_followup', 'marketing_campaign', 'drip_step'];

    public function __construct(
        private PermissionService $permissions,
        private EmailCenterTemplateService $templates,
        private EmailTemplateRegistry $registry,
        private EmailService $email,
    ) {}

    private function context(int $company, int $userId, array $refs): ?array
    {
        $user = User::withoutGlobalScopes()->where('company_id', $company)->where('status', 'active')->find($userId);
        if (! $user || ! $this->permissions->hasPermission($user, 'email', 'create')) return null;
        $records = [];
        foreach ([
            'lead_id' => [Lead::class, 'leads', 'update', ['owner_id']],
            'customer_id' => [Customer::class, 'customers', 'update', ['account_owner_id']],
            'order_id' => [Order::class, 'orders', 'view', ['created_by_id', 'assigned_to_id']],
        ] as $field => [$model, $module, $action, $owners]) {
            if (empty($refs[$field])) continue;
            $record = $model::withoutGlobalScope('company_id')->where('company_id', $company)->find($refs[$field]);
            if (! $record || ! $this->permissions->canAccessOwner($user, $module, $action, array_map(fn ($owner) => $record->{$owner}, $owners))) return null;
            $records[$field] = $record;
        }
        if (! $records) return null;
        if (! empty($refs['template_id']) && ! EmailTemplate::withoutGlobalScope('company_id')->where('company_id', $company)->whereKey($refs['template_id'])->exists()) return null;
        $companyRecord = Company::find($company);
        if (! $companyRecord) return null;
        $order = $records['order_id'] ?? null;
        $customer = $records['customer_id'] ?? ($order?->customer_id
            ? Customer::withoutGlobalScope('company_id')->where('company_id', $company)->find($order->customer_id) : null);
        $lead = $records['lead_id'] ?? null;
        return [
            'company_name' => $companyRecord->name,
            'customer_name' => $customer?->contact_person ?: $lead?->contact_name ?: $customer?->company_name ?: $lead?->company_name,
            'order_number' => $order?->order_number,
            'lead_code' => $lead?->lead_code,
            'amount' => $order ? '₹ '.number_format((float) $order->total_amount, 2) : null,
            'order_confirmed' => $order && $order->confirmed_at && $order->status !== 'cancelled',
        ];
    }

    public function compose(int $company, int $userId, array $refs): array
    {
        $values = $this->context($company, $userId, $refs);
        if (! $values || ! $values['customer_name']) return [];
        $result = [];
        foreach (['manual_email', 'catalog_pdf', 'order_confirmation', 'lead_followup'] as $key) {
            if ($key === 'order_confirmation' && ! $values['order_confirmed']) continue;
            if ($key === 'lead_followup' && ! $values['lead_code']) continue;
            $version = $this->templates->published($company, $key);
            if (! $version) continue;
            $rendered = $this->registry->render($key, $version->subject, $version->body_html, $values);
            $result[] = ['key' => $key, 'version_id' => $version->id, ...$rendered];
        }
        return $result;
    }

    public function enqueue(int $company, int $userId, int $versionId, string $requestId, array $payload): EmailDispatch
    {
        $version = EmailCenterVersion::withoutGlobalScope('company_id')->where('company_id', $company)->findOrFail($versionId);
        $template = EmailCenterTemplate::withoutGlobalScope('company_id')->where('company_id', $company)->findOrFail($version->template_id);
        $key = $template->template_key;
        $context = $this->context($company, $userId, $payload);
        if (! in_array($key, ['manual_email', 'catalog_pdf', 'order_confirmation', 'lead_followup'], true)
            || $version->state !== 'published' || (int) $template->published_version_id !== $versionId
            || ! $context || ($key === 'order_confirmation' && ! $context['order_confirmed'])
            || ($key === 'lead_followup' && ! $context['lead_code'])) {
            throw new InvalidArgumentException('The template or record is no longer available.');
        }
        $refs = array_intersect_key($payload, array_flip(['lead_id', 'customer_id', 'order_id', 'template_id', 'cc_email', 'attach_catalog_pdf']));
        if ($key === 'catalog_pdf') $refs['attach_catalog_pdf'] = true;
        $refs['mode'] = 'manual';
        $body = EmailHtmlSanitizer::clean($payload['body_html']);
        if (str_contains($body.' '.$payload['subject'], '{{')) throw new InvalidArgumentException('Resolve all template variables before sending.');
        $type = ! empty($refs['order_id']) ? 'order' : (! empty($refs['customer_id']) ? 'customer' : 'lead');
        $entityId = $refs[$type.'_id'];
        $attributes = [
            'company_id' => $company, 'idempotency_key' => 'manual:'.$requestId, 'event_key' => $key,
            'entity_type' => $type, 'entity_id' => $entityId, 'template_version_id' => $versionId,
            'recipient' => trim($payload['to_email']), 'subject' => str_replace(["\r", "\n"], ' ', $payload['subject']),
            'body_html' => $body, 'attachment_refs' => $refs, 'created_by' => $userId,
        ];
        return DB::transaction(function () use ($attributes, $company) {
            $row = EmailDispatch::withoutGlobalScope('company_id')->firstOrCreate([
                'company_id' => $company, 'idempotency_key' => $attributes['idempotency_key'],
            ], $attributes);
            if (! $row->wasRecentlyCreated) {
                foreach ($attributes as $key => $value) {
                    if ($row->{$key} != $value) throw new InvalidArgumentException('This request ID was already used for a different email.');
                }
            } else {
                DB::afterCommit(function () use ($row, $company) {
                    try {
                        Bus::dispatch(new SendEmailCenterDispatch($row->id, $company));
                    } catch (Throwable) {
                        $row->update(['error_code' => 'queue_unavailable']);
                    }
                });
            }
            return $row;
        }, 3);
    }

    public function process(int $company, int $id): void
    {
        $row = DB::transaction(function () use ($company, $id) {
            $row = EmailDispatch::withoutGlobalScope('company_id')->where('company_id', $company)->lockForUpdate()->find($id);
            if (! $row || $row->state !== 'queued' || $row->attempts >= 3 || $row->next_attempt_at?->isFuture()) return null;
            $row->update(['state' => 'sending', 'attempts' => $row->attempts + 1]);
            return $row;
        }, 3);
        if (! $row) return;
        try {
            $refs = $row->attachment_refs ?? [];
            $context = $this->context($company, (int) $row->created_by, $refs);
            if (! $context || ($row->event_key === 'order_confirmation' && ! $context['order_confirmed'])
                || ($row->event_key === 'lead_followup' && ! $context['lead_code'])) {
                $row->update(['state' => 'suppressed', 'error_code' => 'authorization_or_preference']);
                return;
            }
            foreach (array_filter([$row->recipient, $refs['cc_email'] ?? null]) as $email) {
                if (EmailRecipientPreference::withoutGlobalScope('company_id')->where('company_id', $company)
                    ->where('recipient_hash', EmailRecipientPreference::hashAddress($email))->where('channel', 'email')
                    ->where('purpose', 'transactional')->where('state', 'suppressed')->exists()) {
                    $row->update(['state' => 'suppressed', 'error_code' => 'recipient_preference']);
                    return;
                }
            }
            EmailCenterEventService::preflight($this->email, $company);
        } catch (Throwable $e) {
            EmailCenterEventService::preflightFailed($row, $e);
            return;
        }
        unset($refs['mode']);
        try {
            $log = $this->email->sendEmail($refs + [
                'company_id' => $company, 'sent_by' => $row->created_by, 'to_email' => $row->recipient,
                'subject' => $row->subject, 'body_html' => $row->body_html,
            ]);
            $row->update($log->status === 'sent' ? ['state' => 'accepted', 'accepted_at' => now()]
                : ['state' => 'ambiguous', 'error_code' => 'transport_uncertain']);
        } catch (Throwable) {
            $row->update(['state' => 'ambiguous', 'error_code' => 'transport_uncertain']);
        }
    }
}
