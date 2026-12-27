<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\EmailTemplate;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadFollowup;
use App\Models\LeadMerge;
use App\Models\LeadNote;
use App\Models\Quotation;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LeadService
{
    public function __construct(
        protected SequenceService $sequenceService
    ) {}

    /**
     * Create a new Lead with auto-generated code and activity log.
     */
    public function createLead(array $data): Lead
    {
        $lead = DB::transaction(function () use ($data) {
            $companyId = Auth::user()?->company_id ?? $data['company_id'];

            // Auto-generate Lead Code via concurrency-safe atomic sequence engine
            $code = $this->sequenceService->generate($companyId, 'LD');

            $defaultSourceId = $data['source_id'] ?? DB::table('masters_lead_sources')->where('company_id', $companyId)->where('is_active', true)->value('id');
            $defaultStatusId = $data['status_id'] ?? DB::table('masters_lead_statuses')->where('company_id', $companyId)->where('is_won', false)->where('is_lost', false)->orderBy('sort_order')->value('id');

            // Default WhatsApp number to primary phone if not provided
            if (empty($data['whatsapp_number']) && !empty($data['phone'])) {
                $data['whatsapp_number'] = $data['phone'];
            }

            // Sync lead_priority with enum priority
            $leadPriority = $data['lead_priority'] ?? 'warm';
            $priorityMap = [
                'hot' => 'urgent',
                'warm' => 'medium',
                'cold' => 'low',
            ];
            $priority = $data['priority'] ?? ($priorityMap[$leadPriority] ?? 'medium');

            $items = $data['items'] ?? [];
            unset($data['items']);

            // Auto-summarize product_category_inquiry and MOQ from items if provided
            if (!empty($items)) {
                if (empty($data['product_category_inquiry'])) {
                    $itemNames = array_column($items, 'item_name');
                    $summary = implode(', ', array_slice($itemNames, 0, 2));
                    if (count($itemNames) > 2) {
                        $summary .= ' (+' . (count($itemNames) - 2) . ' more)';
                    }
                    $data['product_category_inquiry'] = mb_substr($summary, 0, 128);
                }
                if (empty($data['moq']) || $data['moq'] == 1) {
                    $totalQty = array_sum(array_column($items, 'quantity'));
                    if ($totalQty > 0) {
                        $data['moq'] = $totalQty;
                    }
                }
            }

            // Round-Robin Auto Assignment if owner_id is not explicitly specified
            $ownerId = $data['owner_id'] ?? null;
            if (empty($ownerId)) {
                $roundRobinEnabled = Setting::where('company_id', $companyId)
                    ->where('key', 'auto_assign_leads_round_robin')
                    ->value('value') === '1';

                if ($roundRobinEnabled) {
                    $ownerId = $this->pickNextRoundRobinOwnerId($companyId);
                }
            }
            $ownerId = $ownerId ?? Auth::id();
            if (empty($ownerId)) {
                $ownerId = \App\Models\User::where('company_id', $companyId)
                    ->where('status', 'active')
                    ->orderBy('id')
                    ->value('id');
            }

            $data['estimated_value'] = is_numeric($data['estimated_value'] ?? null)
                ? (float) $data['estimated_value']
                : 0;

            $lead = Lead::create(array_merge($data, [
                'company_id' => $companyId,
                'lead_code' => $code,
                'source_id' => $defaultSourceId,
                'status_id' => $defaultStatusId,
                'owner_id' => $ownerId,
                'priority' => $priority,
                'lead_priority' => $leadPriority,
            ]));

            if (!empty($items)) {
                foreach ($items as $it) {
                    if (!empty($it['item_name'])) {
                        \App\Models\LeadItem::create([
                            'company_id' => $companyId,
                            'lead_id' => $lead->id,
                            'category_id' => $it['category_id'] ?? null,
                            'item_name' => $it['item_name'],
                            'quantity' => $it['quantity'] ?? 50,
                            'target_budget' => $it['target_budget'] ?? null,
                            'specifications' => $it['specifications'] ?? null,
                        ]);
                    }
                }
            }

            // Log Initial Activity
            LeadActivity::create([
                'company_id' => $companyId,
                'lead_id' => $lead->id,
                'user_id' => Auth::id() ?? $lead->owner_id,
                'action_by_name' => Auth::user()?->name ?? 'System',
                'activity_type' => 'lead_created',
                'description' => "Lead created: {$lead->lead_code} ({$lead->contact_name})",
            ]);

            return $lead;
        });

        $this->dispatchPostCreateAutomations($lead);

        try {
            app(LeadScoringService::class)->scoreLead($lead);
            app(DripSequenceService::class)->autoEnrollOnNewLead($lead);
        } catch (\Throwable) {
            // Non-blocking
        }

        return $lead->fresh();
    }

    protected function pickNextRoundRobinOwnerId(int $companyId): ?int
    {
        $candidates = User::where('company_id', $companyId)
            ->where('status', 'active')
            ->whereHas('role', fn ($q) => $q->whereIn('name', ['telecaller', 'sales_executive']))
            ->orderBy('id')
            ->pluck('id')
            ->values();

        if ($candidates->isEmpty()) {
            $candidates = User::where('company_id', $companyId)
                ->where('status', 'active')
                ->orderBy('id')
                ->pluck('id')
                ->values();
        }

        if ($candidates->isEmpty()) {
            return null;
        }

        $lastId = (int) Setting::where('company_id', $companyId)
            ->where('key', 'last_auto_assigned_user_id')
            ->value('value');

        $nextId = $candidates->first(fn ($id) => (int) $id > $lastId) ?? $candidates->first();

        Setting::updateOrCreate(
            ['company_id' => $companyId, 'key' => 'last_auto_assigned_user_id'],
            ['group' => 'general', 'value' => (string) $nextId]
        );

        return (int) $nextId;
    }

    protected function dispatchPostCreateAutomations(Lead $lead): void
    {
        try {
            $events = app(EmailCenterEventService::class);
            $website = app(EmailCenterEventResolver::class)->websiteLead($lead);
            if ($website) {
                $events->trigger((int) $lead->company_id, 'website_staff_alert', $lead->id);
            }
            $welcomeKey = $website && $events->hasRule((int) $lead->company_id, 'website_acknowledgement')
                ? 'website_acknowledgement' : 'lead_welcome';
            $centerWelcome = $events->automatic((int) $lead->company_id, $welcomeKey);
            $centerOwnsWelcome = $events->hasRule((int) $lead->company_id, $welcomeKey);
            if ($centerWelcome) {
                $events->trigger((int) $lead->company_id, $welcomeKey, $lead->id);
            }
            if ($lead->owner_id) {
                app(NotificationService::class)->notify(
                    (int) $lead->company_id,
                    (int) $lead->owner_id,
                    'lead_assigned',
                    "New Lead Assigned: {$lead->lead_code}",
                    "{$lead->company_name} ({$lead->contact_name}) has been assigned to you.",
                    "/leads/{$lead->id}"
                );
            }

            $welcomeEnabled = Setting::where('company_id', $lead->company_id)
                ->where('key', 'auto_send_lead_welcome')
                ->value('value') === '1';

            if (! $welcomeEnabled) {
                return;
            }

            $company = Company::find($lead->company_id);
            $emailService = app(EmailService::class);

            if ($lead->email && ! $centerOwnsWelcome) {
                $template = EmailTemplate::withoutGlobalScopes()
                    ->where('company_id', $lead->company_id)
                    ->where('category', 'lead_welcome')
                    ->where('is_active', true)
                    ->first();

                $vars = [
                    'customer_name' => $lead->contact_name ?: $lead->company_name,
                    'lead_code' => $lead->lead_code,
                    'company_name' => $company?->name ?? 'Unique World',
                ];

                $subject = $template
                    ? $emailService->renderTemplate($template->subject, $vars)
                    : "Thank you for contacting " . ($company?->name ?? 'Unique World') . " ({$lead->lead_code})";
                $body = $template
                    ? $emailService->renderHtmlTemplate($template->body_html, $vars)
                    : $emailService->renderHtmlTemplate('<p>Dear {{customer_name}},</p><p>Thank you for your inquiry ({{lead_code}}). Our team will contact you shortly.</p>', $vars);

                $emailService->sendEmail([
                    'company_id' => $lead->company_id,
                    'lead_id' => $lead->id,
                    'template_id' => $template?->id,
                    'to_email' => $lead->email,
                    'subject' => $subject,
                    'body_html' => $body,
                ]);
            }

            $waPhone = $lead->whatsapp_number ?: $lead->phone;
            $waService = app(WhatsappCloudService::class);
            if ($waPhone && $waService->isConfigured((int) $lead->company_id)) {
                $welcomeBody = "Hello {$lead->contact_name}, thank you for contacting " . ($company?->name ?? 'Unique World') . "! Your inquiry ref is {$lead->lead_code}. Our team will connect shortly.";
                $approvedWelcome = $waService->resolveTemplateForCode((int) $lead->company_id, 'LEAD_WELCOME');
                if ($approvedWelcome) {
                    $params = $waService->buildTemplateParameters($approvedWelcome, [
                        'contact_name' => $lead->contact_name ?: 'Customer',
                        'company_name' => $lead->company_name ?: ($company?->name ?? 'Unique World'),
                    ]);
                    $waService->sendTemplateMessage(
                        (int) $lead->company_id,
                        $waPhone,
                        (string) $approvedWelcome->meta_template_name,
                        (string) ($approvedWelcome->meta_language ?: 'en'),
                        $params,
                        ['lead_id' => $lead->id, 'body' => $welcomeBody]
                    );
                } else {
                    $waService->sendTextMessage(
                        (int) $lead->company_id,
                        $waPhone,
                        $welcomeBody,
                        ['lead_id' => $lead->id, 'template_name' => 'LEAD_WELCOME']
                    );
                }
            }

            DB::table('automation_logs')->insertOrIgnore([
                'company_id' => $lead->company_id,
                'rule_key' => 'lead_welcome',
                'entity_type' => 'lead',
                'entity_id' => $lead->id,
                'milestone_key' => 'welcome',
                'channel' => $lead->email ? 'email' : 'whatsapp',
                'status' => 'sent',
                'executed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable) {
            // Never fail lead creation due to downstream email/WhatsApp channel issues
        }
    }

    /**
     * Transition Lead Status Stage. Auto-converts to Customer if stage is 'Won'.
     */
    public function updateStatus(Lead $lead, int $newStatusId, ?int $lostReasonId = null): Lead
    {
        return DB::transaction(function () use ($lead, $newStatusId, $lostReasonId) {
            $oldStatusId = $lead->status_id;

            $updatePayload = ['status_id' => $newStatusId];

            // Check if status is marked as 'Won' or 'Lost'
            $status = DB::table('masters_lead_statuses')->where('id', $newStatusId)->first();

            if ($status && $status->is_lost) {
                $updatePayload['lost_at'] = now();
                if ($lostReasonId) {
                    $updatePayload['lost_reason_id'] = $lostReasonId;
                }
            }

            $lead->update($updatePayload);

            if ($status && $status->is_won && ! $lead->customer_id) {
                $this->convertToCustomer($lead);
            }

            if ($status && ($status->is_won || $status->is_lost)) {
                try {
                    app(DripSequenceService::class)->stopActiveEnrollmentsForLead($lead);
                } catch (\Throwable) {
                }
            }

            // Log Activity
            LeadActivity::create([
                'company_id' => $lead->company_id,
                'lead_id' => $lead->id,
                'user_id' => Auth::id() ?? $lead->owner_id,
                'action_by_name' => Auth::user()?->name ?? 'System',
                'activity_type' => 'status_changed',
                'description' => "Lead stage changed from Status #{$oldStatusId} to Status #{$newStatusId}",
            ]);

            return $lead->fresh();
        });
    }

    /**
     * Convert Lead into an Active Customer record with primary contact and quote re-linking.
     */
    public function convertToCustomer(Lead $lead, array $customData = []): Customer
    {
        return DB::transaction(function () use ($lead, $customData) {
            if ($lead->customer_id) {
                return Customer::findOrFail($lead->customer_id);
            }

            $custCode = $this->sequenceService->generate($lead->company_id, 'CUST');

            $customer = Customer::create(array_merge([
                'company_id' => $lead->company_id,
                'customer_code' => $custCode,
                'company_name' => $lead->company_name ?: $lead->contact_name,
                'contact_person' => $lead->contact_name,
                'phone' => $lead->phone,
                'email' => $lead->email,
                'gstin' => $lead->gst_number,
                'billing_address' => $lead->address,
                'shipping_address' => $lead->address,
                'pincode' => $lead->pincode,
                'state_code' => $lead->state_code ?? '27',
                'city' => $lead->city,
                'account_owner_id' => $lead->owner_id ?? Auth::id(),
                'status' => 'active',
            ], $customData));

            // Create Primary Customer Contact
            CustomerContact::create([
                'company_id' => $lead->company_id,
                'customer_id' => $customer->id,
                'name' => $lead->contact_name,
                'designation' => $lead->designation,
                'phone' => $lead->phone,
                'email' => $lead->email,
                'is_primary' => true,
            ]);

            // Re-link any existing quotations generated under this lead to the newly created customer
            Quotation::where('lead_id', $lead->id)
                ->whereNull('customer_id')
                ->update(['customer_id' => $customer->id]);

            $lead->update([
                'customer_id' => $customer->id,
                'won_at' => $lead->won_at ?: now(),
            ]);

            LeadActivity::create([
                'company_id' => $lead->company_id,
                'lead_id' => $lead->id,
                'user_id' => Auth::id() ?? $lead->owner_id,
                'action_by_name' => Auth::user()?->name ?? 'System',
                'activity_type' => 'converted_to_customer',
                'description' => "Lead successfully converted to Customer account {$customer->customer_code} ({$customer->company_name})",
            ]);

            return $customer;
        });
    }

    /**
     * Merge Duplicate Lead into Primary Lead.
     */
    public function mergeLeads(Lead $primaryLead, Lead $secondaryLead): void
    {
        DB::transaction(function () use ($primaryLead, $secondaryLead) {
            // Re-assign followups, notes, activities, inquiry items, and quotations to primary lead
            LeadFollowup::where('lead_id', $secondaryLead->id)->update(['lead_id' => $primaryLead->id]);
            LeadNote::where('lead_id', $secondaryLead->id)->update(['lead_id' => $primaryLead->id]);
            LeadActivity::where('lead_id', $secondaryLead->id)->update(['lead_id' => $primaryLead->id]);
            \App\Models\LeadItem::where('lead_id', $secondaryLead->id)->update(['lead_id' => $primaryLead->id]);
            Quotation::where('lead_id', $secondaryLead->id)->update(['lead_id' => $primaryLead->id]);

            // Audit merge entry
            LeadMerge::create([
                'company_id' => $primaryLead->company_id,
                'primary_lead_id' => $primaryLead->id,
                'merged_lead_id' => $secondaryLead->id,
                'merged_by_user_id' => Auth::id() ?? $primaryLead->owner_id,
                'merged_by_name' => Auth::user()?->name ?? 'System',
            ]);

            LeadActivity::create([
                'company_id' => $primaryLead->company_id,
                'lead_id' => $primaryLead->id,
                'user_id' => Auth::id() ?? $primaryLead->owner_id,
                'action_by_name' => Auth::user()?->name ?? 'System',
                'activity_type' => 'lead_merged',
                'description' => "Merged duplicate lead {$secondaryLead->lead_code} into this lead.",
            ]);

            // Soft-delete secondary duplicate lead
            $secondaryLead->delete();
        });
    }

    /**
     * Schedule a new Follow-up for a lead.
     */
    public function logFollowup(Lead $lead, array $data): LeadFollowup
    {
        return DB::transaction(function () use ($lead, $data) {
            $companyId = $lead->company_id;
            $userId = Auth::id() ?? $lead->owner_id;
            $userName = Auth::user()?->name ?? 'System';

            $followup = LeadFollowup::create([
                'company_id' => $companyId,
                'lead_id' => $lead->id,
                'user_id' => $userId,
                'action_by_name' => $userName,
                'scheduled_at' => $data['scheduled_at'],
                'outcome' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);

            $lead->update([
                'next_followup_at' => $data['scheduled_at'],
            ]);

            LeadActivity::create([
                'company_id' => $companyId,
                'lead_id' => $lead->id,
                'user_id' => $userId,
                'action_by_name' => $userName,
                'activity_type' => 'followup_scheduled',
                'description' => "Follow-up scheduled for {$data['scheduled_at']}".(! empty($data['notes']) ? ": {$data['notes']}" : ''),
            ]);

            return $followup;
        });
    }

    /**
     * Complete an existing Follow-up with call outcome and optional next follow-up.
     */
    public function completeFollowup(LeadFollowup $followup, string $outcome, ?string $notes = null, ?string $nextFollowupAt = null): LeadFollowup
    {
        return DB::transaction(function () use ($followup, $outcome, $notes, $nextFollowupAt) {
            $userName = Auth::user()?->name ?? $followup->action_by_name;

            $followup->update([
                'outcome' => $outcome,
                'notes' => $notes ?: $followup->notes,
                'completed_at' => now(),
                'action_by_name' => $userName,
            ]);

            $lead = $followup->lead;
            if (! $lead) {
                return $followup;
            }

            $leadUpdatePayload = [
                'last_contacted_at' => now(),
            ];

            if ($nextFollowupAt) {
                $leadUpdatePayload['next_followup_at'] = $nextFollowupAt;

                // Auto-create next pending follow-up in telecaller desk
                LeadFollowup::create([
                    'company_id' => $lead->company_id,
                    'lead_id' => $lead->id,
                    'user_id' => Auth::id() ?? $lead->owner_id,
                    'action_by_name' => $userName,
                    'scheduled_at' => $nextFollowupAt,
                    'outcome' => 'pending',
                    'notes' => 'Next follow-up scheduled after call outcome: '.$outcome,
                ]);
            }

            $lead->update($leadUpdatePayload);

            LeadActivity::create([
                'company_id' => $lead->company_id,
                'lead_id' => $lead->id,
                'user_id' => Auth::id() ?? $lead->owner_id,
                'action_by_name' => $userName,
                'activity_type' => 'followup_completed',
                'description' => "Follow-up logged with outcome [{$outcome}]".($notes ? ": {$notes}" : ''),
            ]);

            try {
                app(LeadScoringService::class)->scoreLead($lead->fresh());
            } catch (\Throwable) {
            }

            return $followup;
        });
    }

    /**
     * Add a quick Note to a Lead.
     */
    public function addNote(Lead $lead, string $noteText): LeadNote
    {
        return DB::transaction(function () use ($lead, $noteText) {
            $userName = Auth::user()?->name ?? 'System';
            $userId = Auth::id() ?? $lead->owner_id;

            $note = LeadNote::create([
                'company_id' => $lead->company_id,
                'lead_id' => $lead->id,
                'user_id' => $userId,
                'action_by_name' => $userName,
                'note' => $noteText,
            ]);

            LeadActivity::create([
                'company_id' => $lead->company_id,
                'lead_id' => $lead->id,
                'user_id' => $userId,
                'action_by_name' => $userName,
                'activity_type' => 'note_added',
                'description' => "Note logged: {$noteText}",
            ]);

            try {
                app(LeadScoringService::class)->scoreLead($lead->fresh());
            } catch (\Throwable) {
            }

            return $note;
        });
    }

    /**
     * Find existing potential duplicates by phone or email.
     */
    public function findDuplicates(int $companyId, string $phone, ?string $email = null, ?int $excludeLeadId = null): Collection
    {
        return Lead::where('company_id', $companyId)
            ->when($excludeLeadId, fn ($q) => $q->where('id', '!=', $excludeLeadId))
            ->where(function ($query) use ($phone, $email) {
                $query->where('phone', $phone);
                if ($email) {
                    $query->orWhere('email', $email);
                }
            })
            ->get();
    }

    /**
     * Scan and mark SLA breaches (< 2 business hours from creation without contact).
     */
    public function checkSlaBreaches(?int $companyId = null): int
    {
        $query = Lead::whereNull('sla_breached_at')
            ->whereNull('last_contacted_at')
            ->where('created_at', '<=', now()->subHours(2));

        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        $leads = $query->get();
        $breachedCount = 0;

        foreach ($leads as $lead) {
            // Check status is not won or lost
            if ($lead->status && ($lead->status->is_won || $lead->status->is_lost)) {
                continue;
            }

            $lead->update(['sla_breached_at' => now()]);

            LeadActivity::create([
                'company_id' => $lead->company_id,
                'lead_id' => $lead->id,
                'user_id' => $lead->owner_id,
                'action_by_name' => 'System Monitor',
                'activity_type' => 'sla_breached',
                'description' => 'Response SLA (< 2 business hours) breached! Untouched since intake.',
            ]);

            $breachedCount++;
        }

        return $breachedCount;
    }
}
