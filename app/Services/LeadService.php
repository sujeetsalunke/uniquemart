<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadFollowup;
use App\Models\LeadMerge;
use App\Models\LeadNote;
use App\Models\Quotation;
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
        return DB::transaction(function () use ($data) {
            $companyId = Auth::user()?->company_id ?? $data['company_id'];

            // Auto-generate Lead Code via concurrency-safe atomic sequence engine
            $code = $this->sequenceService->generate($companyId, 'LD');

            $defaultSourceId = $data['source_id'] ?? DB::table('masters_lead_sources')->where('company_id', $companyId)->where('is_active', true)->value('id');
            $defaultStatusId = $data['status_id'] ?? DB::table('masters_lead_statuses')->where('company_id', $companyId)->where('is_won', false)->where('is_lost', false)->orderBy('sort_order')->value('id');

            $lead = Lead::create(array_merge($data, [
                'company_id' => $companyId,
                'lead_code' => $code,
                'source_id' => $defaultSourceId,
                'status_id' => $defaultStatusId,
                'owner_id' => $data['owner_id'] ?? Auth::id(),
            ]));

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
                'state_code' => $lead->state_code ?? '27',
                'city' => $lead->city,
                'account_owner_id' => $lead->owner_id,
                'status' => 'active',
            ], $customData));

            // Create Primary Customer Contact
            CustomerContact::create([
                'company_id' => $lead->company_id,
                'customer_id' => $customer->id,
                'name' => $lead->contact_name,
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
            // Re-assign followups, notes, activities, and quotations to primary lead
            LeadFollowup::where('lead_id', $secondaryLead->id)->update(['lead_id' => $primaryLead->id]);
            LeadNote::where('lead_id', $secondaryLead->id)->update(['lead_id' => $primaryLead->id]);
            LeadActivity::where('lead_id', $secondaryLead->id)->update(['lead_id' => $primaryLead->id]);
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
