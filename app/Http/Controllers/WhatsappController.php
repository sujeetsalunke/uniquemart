<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Setting;
use App\Models\WhatsappMessage;
use App\Services\NotificationService;
use App\Services\WhatsappCloudService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;

class WhatsappController extends Controller
{
    public function send(Request $request, WhatsappCloudService $waService): RedirectResponse
    {
        $this->ensurePermission('whatsapp', 'create');

        $companyId = Auth::user()->company_id;
        $validated = $request->validate([
            'phone_number' => ['required', 'string', 'max:32'],
            'body' => ['required', 'string', 'max:2000'],
            'lead_id' => ['nullable', 'integer', Rule::exists('leads', 'id')->where('company_id', $companyId)],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->where('company_id', $companyId)],
            'template_name' => ['nullable', 'string', 'max:128'],
            'template_code' => ['nullable', 'string', 'max:64'],
            'template_params' => ['nullable', 'array'],
            'template_params.*' => ['nullable', 'string', 'max:1024'],
        ]);

        if (! empty($validated['lead_id'])) {
            $lead = Lead::where('company_id', $companyId)->findOrFail($validated['lead_id']);
            $this->ensureRecordScope('leads', 'update', $lead->owner_id, $lead->company_id);
        }

        if (! empty($validated['customer_id'])) {
            $customer = Customer::where('company_id', $companyId)->findOrFail($validated['customer_id']);
            $this->ensureRecordScope('customers', 'update', $customer->account_owner_id, $customer->company_id);
        }

        $context = [
            'lead_id' => $validated['lead_id'] ?? null,
            'customer_id' => $validated['customer_id'] ?? null,
            'template_name' => $validated['template_name'] ?? null,
            'user_id' => Auth::id(),
            'body' => $validated['body'],
        ];

        $approvedTpl = ! empty($validated['template_code'])
            ? $waService->resolveTemplateForCode((int) $companyId, (string) $validated['template_code'])
            : null;

        if ($approvedTpl) {
            $msg = $waService->sendTemplateMessage(
                (int) $companyId,
                $validated['phone_number'],
                (string) $approvedTpl->meta_template_name,
                (string) ($approvedTpl->meta_language ?: 'en'),
                $validated['template_params'] ?? [],
                $context
            );
        } else {
            $msg = $waService->sendTextMessage(
                (int) $companyId,
                $validated['phone_number'],
                $validated['body'],
                $context
            );
        }

        if ($msg->status === 'failed') {
            return back()->with('error', 'WhatsApp API error: ' . ($msg->error_message ?: 'Delivery failed.'));
        }

        if ($msg->status === 'pending') {
            return back()->with('success', 'WhatsApp message logged (Click-to-Chat mode — enable Meta Cloud API in Settings for direct dispatch).');
        }

        return back()->with('success', 'WhatsApp message sent via Cloud API!');
    }

    /**
     * Meta WhatsApp Webhook Verification (GET /webhooks/whatsapp).
     */
    public function verifyWebhook(Request $request): Response
    {
        $mode = $request->query('hub_mode') ?? $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?? $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?? $request->query('hub.challenge');

        if ($mode === 'subscribe' && is_string($token) && $token !== '' && is_string($challenge)) {
            $matched = Setting::withoutGlobalScopes()->where('group', 'whatsapp')
                ->where('key', 'wa_webhook_verify_token')->pluck('value')
                ->contains(fn ($value) => is_string($value) && hash_equals($value, (string) $token));

            if ($matched) {
                return response((string) $challenge, 200);
            }
        }

        return response('Forbidden', 403);
    }

    /**
     * Meta WhatsApp Webhook Receiver (POST /webhooks/whatsapp) — Delivery Status & 2-Way Inbound Replies.
     */
    public function handleWebhook(Request $request, NotificationService $notificationService): JsonResponse
    {
        $payload = $request->all();
        if (! is_array($payload['entry'] ?? null)) {
            return response()->json(['error' => 'Invalid webhook'], 403);
        }
        $verifiedChanges = [];
        foreach ($payload['entry'] as $entry) {
            if (! is_array($entry) || ! is_array($entry['changes'] ?? null)) {
                return response()->json(['error' => 'Invalid webhook'], 403);
            }
            foreach ($entry['changes'] as $change) {
                $value = is_array($change) ? ($change['value'] ?? null) : null;
                if (! is_array($value) || ! is_array($value['metadata'] ?? null)) {
                    return response()->json(['error' => 'Invalid webhook'], 403);
                }
                $phoneNumberId = $value['metadata']['phone_number_id'] ?? null;
                if (! is_string($phoneNumberId) || $phoneNumberId === '') {
                    return response()->json(['error' => 'Invalid webhook'], 403);
                }

                $companies = Setting::withoutGlobalScopes()->where('group', 'whatsapp')
                    ->where('key', 'wa_phone_number_id')->where('value', $phoneNumberId)
                    ->pluck('company_id')->unique();
                if ($companies->count() !== 1) {
                    return response()->json(['error' => 'Invalid webhook'], 403);
                }
                $companyId = (int) $companies->first();
                $encryptedSecret = Setting::withoutGlobalScopes()->where('company_id', $companyId)
                    ->where('group', 'whatsapp')->where('key', 'wa_app_secret')->value('value');
                try {
                    $secret = $encryptedSecret ? Crypt::decryptString($encryptedSecret) : null;
                } catch (\Throwable) {
                    $secret = null;
                }
                $signature = (string) $request->header('X-Hub-Signature-256', '');
                if (! $secret || ! hash_equals('sha256='.hash_hmac('sha256', $request->getContent(), $secret), $signature)) {
                    return response()->json(['error' => 'Invalid signature'], 403);
                }
                $verifiedChanges[] = [$companyId, $value];
            }
        }
        if (! $verifiedChanges) {
            return response()->json(['error' => 'Invalid webhook'], 403);
        }

        foreach ($verifiedChanges as [$companyId, $value]) {

            // 1. Process Delivery/Read Status Updates
            foreach (($value['statuses'] ?? []) as $st) {
                $wamid = $st['id'] ?? null;
                $status = $st['status'] ?? null;
                if (! $wamid || ! in_array($status, ['sent', 'delivered', 'read', 'failed'], true)) {
                    continue;
                }

                $msg = WhatsappMessage::withoutGlobalScopes()->where('company_id', $companyId)
                    ->where('direction', 'outbound')->where('wa_message_id', $wamid)->first();
                if ($msg) {
                    $rank = ['pending' => 0, 'sent' => 1, 'failed' => 2, 'delivered' => 3, 'read' => 4];
                    if (($rank[$status] ?? 0) <= ($rank[$msg->status] ?? 0)) {
                        continue;
                    }
                    $updates = ['status' => $status];
                    if ($status === 'delivered' && ! $msg->delivered_at) {
                        $updates['delivered_at'] = now();
                    }
                    if ($status === 'read' && ! $msg->read_at) {
                        $updates['read_at'] = now();
                        if (! $msg->delivered_at) {
                            $updates['delivered_at'] = now();
                        }
                    }
                    if ($status === 'failed') {
                        $updates['error_message'] = $st['errors'][0]['title'] ?? 'Delivery failed';
                    }
                    $msg->update($updates);
                }
            }

            // 2. Process 2-Way Inbound Customer Messages
            foreach (($value['messages'] ?? []) as $inbound) {
                $from = preg_replace('/[^0-9]/', '', (string) ($inbound['from'] ?? ''));
                $last10 = strlen($from) >= 10 ? substr($from, -10) : $from;
                $textBody = $inbound['text']['body']
                    ?? ($inbound['button']['text'] ?? '[' . ($inbound['type'] ?? 'media') . ' message]');
                $wamid = $inbound['id'] ?? null;

                if (! $last10) {
                    continue;
                }

                $leadQuery = Lead::withoutGlobalScopes()->where('company_id', $companyId)
                    ->where(function ($q) use ($last10) {
                        $q->where('whatsapp_number', 'like', "%{$last10}")
                            ->orWhere('phone', 'like', "%{$last10}");
                    })
                    ->latest('id');

                $lead = $leadQuery->first();

                $customer = Customer::withoutGlobalScopes()->where('company_id', $companyId)
                    ->where('phone', 'like', "%{$last10}")
                    ->latest('id')
                    ->first();

                $resolvedCompanyId = $companyId;
                if (! $wamid || WhatsappMessage::withoutGlobalScopes()
                    ->where('company_id', $companyId)->where('wa_message_id', $wamid)->exists()) {
                    continue;
                }

                WhatsappMessage::create([
                    'company_id' => $resolvedCompanyId,
                    'lead_id' => $lead?->id,
                    'customer_id' => $customer?->id,
                    'direction' => 'inbound',
                    'phone_number' => $from,
                    'message_type' => $inbound['type'] ?? 'text',
                    'body' => $textBody,
                    'wa_message_id' => $wamid,
                    'status' => 'delivered',
                    'delivered_at' => now(),
                ]);

                if ($lead) {
                    $lead->update(['last_contacted_at' => now()]);
                    LeadActivity::create([
                        'company_id' => $resolvedCompanyId,
                        'lead_id' => $lead->id,
                        'user_id' => $lead->owner_id,
                        'action_by_name' => $lead->contact_name ?: 'Client (WhatsApp)',
                        'activity_type' => 'whatsapp_received',
                        'description' => 'Inbound WhatsApp reply: ' . mb_substr($textBody, 0, 120),
                    ]);

                    if ($lead->owner_id) {
                        $notificationService->notify(
                            (int) $resolvedCompanyId,
                            (int) $lead->owner_id,
                            'whatsapp_inbound',
                            "WhatsApp Reply from {$lead->contact_name}",
                            mb_substr($textBody, 0, 120),
                            "/leads/{$lead->id}"
                        );
                    }

                    try {
                        app(\App\Services\LeadScoringService::class)->scoreLead($lead->fresh());
                    } catch (\Throwable) {
                    }
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }
}
