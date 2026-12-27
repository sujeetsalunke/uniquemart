<?php

namespace App\Http\Controllers;

use App\Models\EmailLog;
use App\Models\EmailAutomationRule;
use App\Models\EmailDispatch;
use App\Models\EmailRecipientPreference;
use App\Models\EmailTemplate;
use App\Models\Setting;
use App\Services\EmailMessageRenderer;
use App\Services\EmailCenterDispatchService;
use App\Services\EmailCenterEventResolver;
use App\Services\EmailCenterEventService;
use App\Services\EmailCenterManualService;
use App\Services\EmailCenterTemplateService;
use App\Services\EmailService;
use App\Services\EmailTemplateRegistry;
use App\Services\PermissionService;
use App\Support\EmailBranding;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use RuntimeException;

class EmailCenterController extends Controller
{
    private function authorizeCenter(string $action = 'view', string $module = 'email_center'): int
    {
        $user = Auth::user();
        $permissions = app(PermissionService::class);
        if (! $user?->company_id || $permissions->getScope($user, 'settings', 'view') !== 'company'
            || $permissions->getScope($user, 'settings', $action) !== 'company'
            || $permissions->getScope($user, 'email', 'view') !== 'company'
            || $permissions->getScope($user, 'email_center', 'view') !== 'company'
            || $permissions->getScope($user, $module, $action) !== 'company') {
            abort(403);
        }

        return (int) $user->company_id;
    }

    public function index(Request $request, EmailTemplateRegistry $registry): Response
    {
        $companyId = $this->authorizeCenter();
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['queued', 'sent', 'failed'])],
            'tab' => ['nullable', Rule::in(['templates', 'branding', 'automation', 'history', 'smtp'])],
            'dispatch_state' => ['nullable', Rule::in(['queued', 'sending', 'accepted', 'suppressed', 'failed', 'ambiguous'])],
            'dispatch_event' => ['nullable', Rule::in(array_keys($registry->all()))],
            'dispatch_from' => ['nullable', 'date_format:Y-m-d'],
            'dispatch_to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('dispatch_from'), 'after_or_equal:dispatch_from')],
            'dispatch_entity_type' => ['nullable', Rule::in(['lead', 'quotation', 'order', 'customer']), 'required_with:dispatch_entity_id'],
            'dispatch_entity_id' => ['nullable', 'integer', 'min:1', 'required_with:dispatch_entity_type'],
        ]);
        $settings = Setting::where('company_id', $companyId)
            ->whereIn('group', ['email', 'email_brand', 'general'])
            ->whereIn('key', [
                'primary_color', 'logo_url', 'signature', 'footer', 'smtp_enabled', 'smtp_host',
                'smtp_port', 'smtp_encryption', 'auto_send_lead_welcome', 'auto_followup_escalations',
                'auto_quotation_followups', 'auto_90d_reorder_reminders',
            ])->get(['group', 'key', 'value'])->groupBy('group')->map(fn ($rows) => $rows->pluck('value', 'key'));
        $brand = $settings->get('email_brand', collect());
        $smtp = $settings->get('email', collect());
        $rules = $settings->get('general', collect());
        $hasSmtpPassword = Setting::where('company_id', $companyId)->where('group', 'email')
            ->where('key', 'smtp_password')->whereNotNull('value')->where('value', '!=', '')->exists();
        $existing = EmailTemplate::where('company_id', $companyId)
            ->whereIn('code', ['LEAD_WELCOME', 'QUOTATION_SEND', 'CATALOG_SHARE', 'ORDER_CONFIRMATION', 'REORDER_90D'])
            ->get(['code', 'name', 'is_active'])->keyBy('code');
        $legacyCodes = [
            'lead_welcome' => 'LEAD_WELCOME', 'quotation_pdf' => 'QUOTATION_SEND',
            'catalog_pdf' => 'CATALOG_SHARE', 'order_confirmation' => 'ORDER_CONFIRMATION',
            'reorder_reminder' => 'REORDER_90D',
        ];
        $templates = collect($registry->all())->map(function (array $template) use ($existing, $legacyCodes) {
            $record = $existing->get($legacyCodes[$template['key']] ?? '');

            return $template + ['existing' => $record ? ['name' => $record->name, 'active' => $record->is_active] : null];
        })->values();

        $logs = EmailLog::where('company_id', $companyId)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('id')->paginate(25, ['id', 'to_email', 'subject', 'status', 'error_message', 'sent_at', 'created_at'])
            ->withQueryString()
            ->through(function (EmailLog $log): array {
                $parts = explode('@', $log->to_email, 2);
                $recipient = count($parts) === 2 ? mb_substr($parts[0], 0, 1).'***@'.$parts[1] : 'Hidden';

                return [
                    'id' => $log->id, 'recipient' => $recipient, 'subject' => $log->subject,
                    'status' => $log->status, 'created_at' => $log->created_at?->format('d-m-Y H:i'),
                    'error' => $log->status === 'failed' ? EmailService::safeFailureMessage(new RuntimeException($log->error_message ?? '')) : null,
                ];
            });
        $permissions = app(PermissionService::class);
        $storedRules = EmailAutomationRule::where('company_id', $companyId)->get()->keyBy('event_key');
        $dispatchPage = EmailDispatch::where('company_id', $companyId)
            ->when($filters['dispatch_state'] ?? null, fn ($q, $state) => $q->where('state', $state))
            ->when($filters['dispatch_event'] ?? null, fn ($q, $event) => $q->where('event_key', $event))
            ->when($filters['dispatch_from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['dispatch_to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->when($filters['dispatch_entity_type'] ?? null, fn ($q, $type) => $q->where('entity_type', $type))
            ->when($filters['dispatch_entity_id'] ?? null, fn ($q, $id) => $q->where('entity_id', $id))
            ->latest('id')->paginate(25, ['id', 'event_key', 'entity_type', 'entity_id', 'recipient', 'state', 'attempts', 'error_code', 'created_at'], 'dispatch_page')
            ->withQueryString()->through(function (EmailDispatch $dispatch) use ($permissions): array {
                $parts = explode('@', $dispatch->recipient, 2);
                $module = match ($dispatch->entity_type) {
                    'lead' => 'leads', 'quotation' => 'quotations', 'order' => 'orders', 'customer' => 'customers', default => null,
                };
                $url = $module && $dispatch->entity_id && $permissions->getScope(Auth::user(), $module, 'view') === 'company'
                    ? '/'.$module.'/'.$dispatch->entity_id : null;

                return [
                    'id' => $dispatch->id, 'event_key' => $dispatch->event_key,
                    'recipient' => count($parts) === 2 ? mb_substr($parts[0], 0, 1).'***@'.$parts[1] : 'Hidden',
                    'state' => $dispatch->state, 'attempts' => $dispatch->attempts,
                    'entity_url' => $url,
                    'error_code' => $dispatch->error_code, 'created_at' => $dispatch->created_at?->format('d-m-Y H:i'),
                ];
            });

        $canUpdateSettings = $permissions->getScope(Auth::user(), 'settings', 'update') === 'company';

        return Inertia::render('EmailCenter/Index', [
            'templates' => $templates,
            'initialTab' => $filters['tab'] ?? 'templates',
            'statusFilter' => $filters['status'] ?? '',
            'logs' => $logs,
            'dispatchPage' => $dispatchPage,
            'dispatchFilters' => [
                'state' => $filters['dispatch_state'] ?? '', 'event' => $filters['dispatch_event'] ?? '',
                'from' => $filters['dispatch_from'] ?? '', 'to' => $filters['dispatch_to'] ?? '',
                'entity_type' => $filters['dispatch_entity_type'] ?? '', 'entity_id' => $filters['dispatch_entity_id'] ?? '',
            ],
            'storedRules' => $storedRules->map(fn ($rule) => $rule->only([
                'event_key', 'mode', 'delay_minutes', 'timezone', 'quiet_start', 'quiet_end', 'daily_limit',
            ])),
            'supportedEvents' => array_keys(EmailCenterEventResolver::TYPES),
            'manualEvents' => EmailCenterManualService::FLOWS,
            'brand' => [
                'primary_color' => $brand['primary_color'] ?? '#12335a',
                'logo_url' => $brand['logo_url'] ?? '',
                'signature' => $brand['signature'] ?? '',
                'footer' => $brand['footer'] ?? '',
            ],
            'smtp' => [
                'enabled' => ($smtp['smtp_enabled'] ?? '0') === '1',
                'configured' => ! empty($smtp['smtp_host']),
                'port' => $smtp['smtp_port'] ?? null,
                'encryption' => $smtp['smtp_encryption'] ?? null,
                'has_password' => $hasSmtpPassword,
            ],
            'automation' => [
                ['name' => 'Lead welcome', 'enabled' => ($rules['auto_send_lead_welcome'] ?? '0') === '1'],
                ['name' => 'Follow-up escalations', 'enabled' => ($rules['auto_followup_escalations'] ?? '1') === '1'],
                ['name' => 'Quotation follow-ups', 'enabled' => ($rules['auto_quotation_followups'] ?? '1') === '1'],
                ['name' => 'Legacy 90 day reorder reminders', 'enabled' => ($rules['auto_90d_reorder_reminders'] ?? '1') === '1'],
            ],
            'canManage' => $permissions->getScope(Auth::user(), 'settings', 'update') === 'company'
                && $permissions->getScope(Auth::user(), 'email_center', 'update') === 'company',
            'canPublish' => $canUpdateSettings && $permissions->getScope(Auth::user(), 'email_publish', 'update') === 'company',
            'canAutomate' => $canUpdateSettings && $permissions->getScope(Auth::user(), 'email_automation', 'update') === 'company',
            'canRetry' => $canUpdateSettings && $permissions->getScope(Auth::user(), 'email_dispatch', 'update') === 'company',
            'canTest' => $canUpdateSettings && $permissions->getScope(Auth::user(), 'email_smtp', 'update') === 'company'
                && $permissions->getScope(Auth::user(), 'email', 'create') !== 'none',
            'canEditMasters' => $permissions->getScope(Auth::user(), 'masters', 'view') !== 'none',
        ]);
    }

    public function preview(Request $request, EmailTemplateRegistry $registry, EmailMessageRenderer $renderer): JsonResponse
    {
        $companyId = $this->authorizeCenter();
        $data = $request->validate([
            'key' => ['required', Rule::in(array_keys($registry->all()))],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:20000'],
        ]);
        try {
            $preview = $registry->preview($data['key'], $data['subject'] ?? null, $data['body'] ?? null);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['body' => $e->getMessage()]);
        }
        $rendered = $renderer->render($companyId, $preview['body_html']);

        return response()->json(['subject' => $preview['subject'], ...$rendered]);
    }

    public function sendPreviewTest(Request $request, EmailTemplateRegistry $registry, EmailService $email): JsonResponse
    {
        $companyId = $this->authorizeCenter('update', 'email_smtp');
        $this->ensurePermission('email', 'create');
        $data = $request->validate([
            'key' => ['required', Rule::in(array_keys($registry->all()))],
            'recipient' => ['required', 'email', 'max:191'],
            'confirmed' => ['required', 'accepted'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:20000'],
        ]);
        try {
            $preview = $registry->preview($data['key'], $data['subject'] ?? null, $data['body'] ?? null);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['body' => $e->getMessage()]);
        }
        $log = $email->sendEmail([
            'company_id' => $companyId, 'to_email' => $data['recipient'], 'sent_by' => Auth::id(),
            'subject' => mb_substr('TEST: '.$preview['subject'], 0, 255),
            'body_html' => '<p><strong>TEST PREVIEW: sample data only. No documents are attached.</strong></p>'.$preview['body_html'],
        ]);
        if ($log->status !== 'sent') {
            throw ValidationException::withMessages(['recipient' => 'Test email was not accepted. Check SMTP settings.']);
        }

        return response()->json(['message' => 'Test email accepted by the mail transport.']);
    }

    public function versions(string $key, EmailCenterTemplateService $service): JsonResponse
    {
        $companyId = $this->authorizeCenter();
        try {
            return response()->json(['versions' => $service->versions($companyId, $key)]);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['key' => $e->getMessage()]);
        }
    }

    public function saveDraft(Request $request, string $key, EmailCenterTemplateService $service): JsonResponse
    {
        $companyId = $this->authorizeCenter('update');
        $data = $request->validate(['subject' => ['required', 'string', 'max:255'], 'body' => ['required', 'string', 'max:20000']]);
        try {
            $version = $service->saveDraft($companyId, $key, $data['subject'], $data['body'], (int) Auth::id());
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['body' => $e->getMessage()]);
        }

        return response()->json(['version_id' => $version->id], 201);
    }

    public function publish(Request $request, string $key, EmailCenterTemplateService $service): JsonResponse
    {
        $companyId = $this->authorizeCenter('update', 'email_publish');
        $data = $request->validate(['version_id' => ['required', 'integer', 'min:1']]);
        try {
            $version = $service->publish($companyId, $key, $data['version_id'], (int) Auth::id());
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['version_id' => $e->getMessage()]);
        }

        return response()->json(['version_id' => $version->id]);
    }

    public function restore(Request $request, string $key, EmailCenterTemplateService $service): JsonResponse
    {
        $companyId = $this->authorizeCenter('update', 'email_publish');
        $data = $request->validate(['version_id' => ['required', 'integer', 'min:1']]);
        try {
            $version = $service->restoreDraft($companyId, $key, $data['version_id'], (int) Auth::id());
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['version_id' => $e->getMessage()]);
        }

        return response()->json(['version_id' => $version->id], 201);
    }

    public function saveRule(Request $request, string $key, EmailTemplateRegistry $registry): JsonResponse
    {
        $companyId = $this->authorizeCenter('update', 'email_automation');
        try {
            $definition = $registry->definition($key);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['key' => $e->getMessage()]);
        }
        if ($definition['mode'] === 'system') {
            throw ValidationException::withMessages(['key' => 'System email rules cannot be edited here.']);
        }
        $data = $request->validate([
            'mode' => ['required', Rule::in(['off', 'manual', 'automatic'])],
            'delay_minutes' => ['required', 'integer', 'between:0,10080'],
            'timezone' => ['required', 'timezone'],
            'quiet_start' => ['nullable', 'date_format:H:i', 'required_with:quiet_end'],
            'quiet_end' => ['nullable', 'date_format:H:i', 'required_with:quiet_start'],
            'daily_limit' => ['nullable', 'integer', 'between:1,10000', 'required_if:mode,automatic'],
            'dry_run_token' => ['nullable', 'string', 'required_if:mode,automatic'],
            'activation_confirmed' => ['nullable', 'boolean'],
        ]);
        if ($data['mode'] === 'manual' && ! in_array($key, EmailCenterManualService::FLOWS, true)) {
            throw ValidationException::withMessages(['mode' => 'This email type has no manual sending flow.']);
        }
        if ($data['mode'] === 'automatic') {
            if (! $request->boolean('activation_confirmed')) {
                throw ValidationException::withMessages(['mode' => 'Confirm activation after a successful dry run.']);
            }
            try {
                $token = json_decode(Crypt::decryptString($data['dry_run_token']), true, flags: JSON_THROW_ON_ERROR);
                $valid = ($token['company'] ?? null) === $companyId && ($token['user'] ?? null) === (int) Auth::id()
                    && ($token['key'] ?? null) === $key && ($token['expires'] ?? 0) >= now()->timestamp
                    && app(EmailCenterEventService::class)->canPreview($companyId, $key, (int) $token['id'], $token['context']);
                $this->authorizeEventRecord($key);
            } catch (\Throwable) {
                $valid = false;
            }
            if (! $valid) {
                throw ValidationException::withMessages(['mode' => 'Run a new eligible dry run before activation.']);
            }
        }
        unset($data['dry_run_token'], $data['activation_confirmed']);
        $rule = EmailAutomationRule::updateOrCreate(
            ['company_id' => $companyId, 'event_key' => $key],
            $data + ['updated_by' => Auth::id()]
        );

        return response()->json(['rule' => $rule->only(['event_key', 'mode', 'delay_minutes', 'timezone', 'quiet_start', 'quiet_end', 'daily_limit'])]);
    }

    private function authorizeEventRecord(string $key): void
    {
        $type = EmailCenterEventResolver::TYPES[$key] ?? null;
        $module = match ($type) {
            'lead' => 'leads', 'quotation' => 'quotations', 'customer' => 'customers',
            'order', 'production_stage', 'artwork', 'dispatch', 'payment' => 'orders', default => null,
        };
        if (! $module || app(PermissionService::class)->getScope(Auth::user(), $module, 'view') !== 'company') {
            abort(403);
        }
    }

    public function dryRun(Request $request, string $key, EmailCenterEventService $events): JsonResponse
    {
        $companyId = $this->authorizeCenter('update', 'email_automation');
        $this->authorizeEventRecord($key);
        $data = $request->validate(['entity_id' => ['required', 'integer', 'min:1'], 'context' => ['nullable', 'string', 'max:40', 'regex:/^[a-z0-9_]*$/']]);
        $context = $data['context'] ?? '';
        try {
            $eligible = $events->canPreview($companyId, $key, $data['entity_id'], $context);
        } catch (InvalidArgumentException) {
            $eligible = false;
        }
        $token = $eligible ? Crypt::encryptString(json_encode([
            'company' => $companyId, 'user' => (int) Auth::id(), 'key' => $key, 'id' => (int) $data['entity_id'],
            'context' => $context, 'expires' => now()->addMinutes(15)->timestamp,
        ], JSON_THROW_ON_ERROR)) : null;

        return response()->json(['eligible' => $eligible, 'dry_run_token' => $token]);
    }

    public function preference(Request $request): JsonResponse
    {
        $companyId = $this->authorizeCenter('update', 'email_automation');
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'purpose' => ['required', Rule::in(['transactional', 'marketing'])],
            'state' => ['required', Rule::in(['unknown', 'consented', 'suppressed'])],
            'source' => ['required', 'string', 'max:128'],
        ]);
        if ($data['purpose'] === 'marketing' && $data['state'] === 'consented') {
            throw ValidationException::withMessages(['state' => 'Marketing consent must be confirmed by the recipient through the website.']);
        }
        EmailRecipientPreference::updateOrCreate([
            'company_id' => $companyId, 'recipient_hash' => EmailRecipientPreference::hashAddress($data['email']),
            'channel' => 'email', 'purpose' => $data['purpose'],
        ], [
            'state' => $data['state'], 'source' => $data['source'],
            'recorded_at' => now(), 'recorded_by' => Auth::id(),
        ]);

        return response()->json(['message' => 'Recipient preference saved.']);
    }

    public function lookupPreference(Request $request): JsonResponse
    {
        $companyId = $this->authorizeCenter('update', 'email_automation');
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'purpose' => ['required', Rule::in(['transactional', 'marketing'])],
        ]);
        $record = EmailRecipientPreference::where('company_id', $companyId)
            ->where('recipient_hash', EmailRecipientPreference::hashAddress($data['email']))
            ->where('channel', 'email')->where('purpose', $data['purpose'])->first();

        return response()->json(['state' => $record?->state ?? 'unknown', 'source' => $record?->source,
            'recorded_at' => $record?->recorded_at?->toIso8601String()])->header('Cache-Control', 'no-store');
    }

    public function retry(int $id, EmailCenterDispatchService $service): JsonResponse
    {
        $companyId = $this->authorizeCenter('update', 'email_dispatch');
        try {
            $service->requeue($companyId, $id);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['dispatch' => $e->getMessage()]);
        }

        return response()->json(['message' => 'Dispatch queued for another attempt.']);
    }

    public function updateBrand(Request $request): RedirectResponse
    {
        $companyId = $this->authorizeCenter('update');
        $data = $request->validate([
            'primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo_url' => ['nullable', 'string', 'max:500'],
            'signature' => ['nullable', 'string', 'max:500'],
            'footer' => ['nullable', 'string', 'max:500'],
        ]);
        if (! empty($data['logo_url']) && ! EmailBranding::logoUrl($data['logo_url'])) {
            throw ValidationException::withMessages(['logo_url' => 'Use an HTTPS image URL on the application domain under /images/ or /storage/.']);
        }
        foreach (['primary_color', 'logo_url', 'signature', 'footer'] as $key) {
            Setting::updateOrCreate(
                ['company_id' => $companyId, 'group' => 'email_brand', 'key' => $key],
                ['value' => $data[$key] ?? '']
            );
        }

        return back()->with('success', 'Email branding saved.');
    }
}
