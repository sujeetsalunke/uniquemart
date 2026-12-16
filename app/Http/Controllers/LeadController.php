<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLeadRequest;
use App\Http\Requests\UpdateLeadRequest;
use App\Models\Lead;
use App\Services\LeadService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LeadController extends Controller
{
    public function __construct(
        protected LeadService $leadService,
        protected PermissionService $permissionService
    ) {}

    public function index(Request $request): Response
    {
        $this->ensurePermission('leads', 'view');

        $user = Auth::user();
        $companyId = $user->company_id;

        $leadsQuery = Lead::where('company_id', $companyId)->with(['owner', 'source', 'status', 'items']);
        $this->permissionService->applyOwnerScope($leadsQuery, $user, 'leads', 'view', 'owner_id');
        $leads = $leadsQuery->latest()->get();
        $statuses = DB::table('masters_lead_statuses')->where('company_id', $companyId)->orderBy('sort_order')->get();
        $sources = DB::table('masters_lead_sources')->where('company_id', $companyId)->where('is_active', true)->get();

        $industries = DB::table('masters_industries')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->pluck('name')
            ->toArray();

        if (empty($industries)) {
            $industries = [
                'School', 'Hospital', 'Factory', 'Hotel',
                'Corporate Office', 'Government Office',
                'Retail', 'Dealer', 'Security Agency', 'Others'
            ];
        }

        $productCategories = DB::table('product_categories')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->pluck('name')
            ->toArray();

        if (empty($productCategories)) {
            $productCategories = [
                'Corporate T-Shirts', 'Caps', 'Laptop Bags', 'Office Bags',
                'Diaries', 'Bottles', 'Gift Sets', 'Uniforms',
                'Safety Jackets', 'Promotional Products', 'Others'
            ];
        }

        $owners = \App\Models\User::where('company_id', $companyId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('Leads/Index', [
            'leads' => $leads,
            'columns' => $statuses,
            'sources' => $sources,
            'industries' => $industries,
            'productCategories' => $productCategories,
            'owners' => $owners,
        ]);
    }

    public function show(Lead $lead): Response
    {
        $this->ensureRecordScope('leads', 'view', $lead->owner_id, $lead->company_id);

        $lead->load(['owner', 'source', 'status', 'customer', 'followups', 'notes', 'activities', 'quotations', 'items', 'attachments.uploadedBy', 'emailLogs.sender', 'whatsappMessages', 'dripEnrollments.sequence']);

        $companyId = Auth::user()->company_id;
        $statuses = DB::table('masters_lead_statuses')->where('company_id', $companyId)->orderBy('sort_order')->get();
        $lostReasons = DB::table('masters_lost_reasons')->where('company_id', $companyId)->get();
        $otherLeadsQuery = Lead::where('company_id', $companyId)
            ->where('id', '!=', $lead->id)
            ->select('id', 'lead_code', 'contact_name', 'company_name');
        $this->permissionService->applyOwnerScope($otherLeadsQuery, Auth::user(), 'leads', 'view', 'owner_id');
        $otherLeads = $otherLeadsQuery->get();

        $whatsappTemplates = DB::table('masters_whatsapp_templates')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $industries = DB::table('masters_industries')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->pluck('name')
            ->toArray();

        if (empty($industries)) {
            $industries = [
                'School', 'Hospital', 'Factory', 'Hotel',
                'Corporate Office', 'Government Office',
                'Retail', 'Dealer', 'Security Agency', 'Others'
            ];
        }

        $productCategories = DB::table('product_categories')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->pluck('name')
            ->toArray();

        if (empty($productCategories)) {
            $productCategories = [
                'Corporate T-Shirts', 'Caps', 'Laptop Bags', 'Office Bags',
                'Diaries', 'Bottles', 'Gift Sets', 'Uniforms',
                'Safety Jackets', 'Promotional Products', 'Others'
            ];
        }

        $teamUsers = \App\Models\User::where('company_id', $companyId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        $emailTemplates = \App\Models\EmailTemplate::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $waConfigured = app(\App\Services\WhatsappCloudService::class)->isConfigured((int) $companyId);
        $dripSequences = \App\Models\DripSequence::where('company_id', $companyId)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'trigger_type']);

        return Inertia::render('Leads/Show', [
            'lead' => $lead,
            'statuses' => $statuses,
            'lostReasons' => $lostReasons,
            'otherLeads' => $otherLeads,
            'whatsappTemplates' => $whatsappTemplates,
            'emailTemplates' => $emailTemplates,
            'waConfigured' => $waConfigured,
            'dripSequences' => $dripSequences,
            'industries' => $industries,
            'productCategories' => $productCategories,
            'teamUsers' => $teamUsers,
        ]);
    }

    public function updateStatus(Request $request, Lead $lead)
    {
        $this->ensureRecordScope('leads', 'update', $lead->owner_id, $lead->company_id);

        $companyId = Auth::user()->company_id;

        $validated = $request->validate([
            'status_id' => ['required', 'integer', Rule::exists('masters_lead_statuses', 'id')->where('company_id', $companyId)],
            'lost_reason_id' => ['nullable', 'integer', Rule::exists('masters_lost_reasons', 'id')->where('company_id', $companyId)],
        ]);

        $this->leadService->updateStatus($lead, $validated['status_id'], $validated['lost_reason_id'] ?? null);

        return back()->with('success', 'Lead status updated successfully!');
    }

    public function storeFollowup(Request $request, Lead $lead)
    {
        $this->ensureRecordScope('leads', 'update', $lead->owner_id, $lead->company_id);

        $validated = $request->validate([
            'scheduled_at' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $this->leadService->logFollowup($lead, $validated);

        return back()->with('success', 'Follow-up scheduled successfully!');
    }

    public function storeNote(Request $request, Lead $lead)
    {
        $this->ensureRecordScope('leads', 'update', $lead->owner_id, $lead->company_id);

        $validated = $request->validate([
            'note' => 'required|string|max:1000',
        ]);

        $this->leadService->addNote($lead, $validated['note']);

        return back()->with('success', 'Call note logged successfully!');
    }

    public function merge(Request $request, Lead $lead)
    {
        $this->ensureRecordScope('leads', 'update', $lead->owner_id, $lead->company_id);

        $companyId = Auth::user()->company_id;

        $validated = $request->validate([
            'secondary_lead_id' => [
                'required',
                'integer',
                Rule::notIn([$lead->id]),
                Rule::exists('leads', 'id')->where('company_id', $companyId),
            ],
        ]);

        $secondaryLead = Lead::where('company_id', $companyId)->findOrFail($validated['secondary_lead_id']);

        $this->leadService->mergeLeads($lead, $secondaryLead);

        return back()->with('success', "Duplicate lead {$secondaryLead->lead_code} merged successfully!");
    }

    public function convertToCustomer(Request $request, Lead $lead)
    {
        $this->ensureRecordScope('leads', 'update', $lead->owner_id, $lead->company_id);

        $customer = $this->leadService->convertToCustomer($lead);

        return redirect()->route('customers.index')->with('success', "Lead converted to Customer {$customer->customer_code}!");
    }

    public function store(StoreLeadRequest $request)
    {
        $this->ensurePermission('leads', 'create');

        $validated = $request->validated();

        $this->leadService->createLead($validated);

        return back()->with('success', 'Lead created successfully!');
    }

    public function update(UpdateLeadRequest $request, Lead $lead)
    {
        $this->ensureRecordScope('leads', 'update', $lead->owner_id, $lead->company_id);

        $validated = $request->validated();

        $priorityMap = [
            'hot' => 'urgent',
            'warm' => 'medium',
            'cold' => 'low',
        ];
        if (isset($validated['lead_priority'])) {
            $validated['priority'] = $priorityMap[$validated['lead_priority']] ?? 'medium';
        }

        $items = $validated['items'] ?? null;
        unset($validated['items']);

        // Auto-summarize product_category_inquiry & moq if items provided
        if (is_array($items) && !empty($items)) {
            $itemNames = array_filter(array_column($items, 'item_name'));
            if (!empty($itemNames)) {
                $summary = implode(', ', array_slice($itemNames, 0, 2));
                if (count($itemNames) > 2) {
                    $summary .= ' (+' . (count($itemNames) - 2) . ' more)';
                }
                $validated['product_category_inquiry'] = mb_substr($summary, 0, 128);
                $totalQty = array_sum(array_column($items, 'quantity'));
                if ($totalQty > 0) {
                    $validated['moq'] = $totalQty;
                }
            }
        }

        if (array_key_exists('source_id', $validated) && $validated['source_id'] === null) {
            unset($validated['source_id']);
        }
        $newStatusId = $validated['status_id'] ?? null;
        unset($validated['status_id']);

        DB::transaction(function () use ($lead, $validated, $items, $newStatusId) {
            $lead->update($validated);

            if ($newStatusId && (int) $newStatusId !== (int) $lead->status_id) {
                $this->leadService->updateStatus($lead, (int) $newStatusId);
            }

            if (is_array($items)) {
                \App\Models\LeadItem::where('company_id', $lead->company_id)->where('lead_id', $lead->id)->delete();
                foreach ($items as $it) {
                    if (!empty($it['item_name'])) {
                        \App\Models\LeadItem::create([
                            'company_id' => $lead->company_id,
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
        });

        \App\Models\LeadActivity::create([
            'company_id' => $lead->company_id,
            'lead_id' => $lead->id,
            'user_id' => Auth::id(),
            'action_by_name' => Auth::user()?->name ?? 'System',
            'activity_type' => 'lead_updated',
            'description' => "Lead profile updated for {$lead->contact_name} ({$lead->lead_code})",
        ]);

        return back()->with('success', 'Lead details updated successfully!');
    }

    public function destroy(Lead $lead)
    {
        $this->ensureRecordScope('leads', 'delete', $lead->owner_id, $lead->company_id);

        $hasActiveOrder = \App\Models\Order::where('company_id', $lead->company_id)
            ->where('lead_id', $lead->id)
            ->where('status', '!=', 'cancelled')
            ->exists();

        if ($hasActiveOrder) {
            return back()->withErrors(['error' => 'Cannot delete this lead because it is linked to an active confirmed order.']);
        }

        \App\Models\LeadActivity::create([
            'company_id' => $lead->company_id,
            'lead_id' => $lead->id,
            'user_id' => Auth::id(),
            'action_by_name' => Auth::user()?->name ?? 'System',
            'activity_type' => 'lead_deleted',
            'description' => "Lead {$lead->lead_code} ({$lead->contact_name}) archived.",
        ]);

        $leadCode = $lead->lead_code;
        $lead->delete();

        return redirect()->route('leads.index')->with('success', "Lead {$leadCode} archived successfully.");
    }

    public function export(Request $request)
    {
        $this->ensurePermission('leads', 'export');

        $user = Auth::user();
        $companyId = $user->company_id;
        $leadsQuery = Lead::where('company_id', $companyId)
            ->with(['owner:id,name', 'source:id,name', 'status:id,name'])
            ->when($request->filled('source_id'), fn ($q) => $q->where('source_id', (int) $request->input('source_id')))
            ->when($request->filled('owner_id'), fn ($q) => $q->where('owner_id', (int) $request->input('owner_id')))
            ->when($request->filled('status_id'), fn ($q) => $q->where('status_id', (int) $request->input('status_id')))
            ->when($request->filled('priority'), fn ($q) => $q->where('lead_priority', $request->input('priority')))
            ->when($request->filled('industry'), fn ($q) => $q->where('industry', $request->input('industry')))
            ->when($request->filled('city'), fn ($q) => $q->where('city', 'like', '%'.$request->input('city').'%'));

        $this->permissionService->applyOwnerScope($leadsQuery, $user, 'leads', 'export', 'owner_id');
        $leads = $leadsQuery->latest()->get();

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['Lead Code', 'Contact Name', 'Company Name', 'Phone', 'Email', 'City', 'Industry', 'Source', 'Stage', 'Priority', 'Executive', 'Est. Value', 'Created At']);
        foreach ($leads as $l) {
            fputcsv($handle, [
                $l->lead_code,
                $l->contact_name,
                $l->company_name ?? '',
                $l->phone,
                $l->email ?? '',
                $l->city ?? '',
                $l->industry ?? '',
                $l->source?->name ?? '',
                $l->status?->name ?? '',
                $l->lead_priority ?? 'warm',
                $l->owner?->name ?? '',
                $l->estimated_value ?? 0,
                $l->created_at?->toDateString() ?? '',
            ]);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv ?: '', 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="leads_export_'.now()->format('Y-m-d').'.csv"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function transfer(Request $request, Lead $lead)
    {
        $this->ensureRecordScope('leads', 'update', $lead->owner_id, $lead->company_id);

        $companyId = Auth::user()->company_id;
        $validated = $request->validate([
            'new_owner_id' => ['required', 'integer', Rule::exists('users', 'id')->where('company_id', $companyId)],
            'transfer_reason' => ['required', 'string', 'max:255'],
        ]);

        $previousOwnerId = $lead->owner_id;
        $newOwner = \App\Models\User::where('company_id', $companyId)->findOrFail($validated['new_owner_id']);

        $lead->update([
            'transferred_from_user_id' => $previousOwnerId,
            'owner_id' => $newOwner->id,
            'transfer_reason' => $validated['transfer_reason'],
        ]);

        app(\App\Services\NotificationService::class)->notify(
            (int) $companyId,
            (int) $newOwner->id,
            'lead_assigned',
            "Lead Assigned: {$lead->lead_code}",
            "{$lead->company_name} was transferred to you ({$validated['transfer_reason']}).",
            "/leads/{$lead->id}"
        );

        \App\Models\LeadActivity::create([
            'company_id' => $companyId,
            'lead_id' => $lead->id,
            'user_id' => Auth::id(),
            'action_by_name' => Auth::user()?->name ?? 'System',
            'activity_type' => 'lead_transferred',
            'description' => "Lead assigned/transferred to {$newOwner->name}: {$validated['transfer_reason']}",
        ]);

        return back()->with('success', "Lead assigned to {$newOwner->name} successfully!");
    }

    public function storeAttachment(Request $request, Lead $lead)
    {
        $this->ensureRecordScope('leads', 'update', $lead->owner_id, $lead->company_id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,csv', 'max:10240'],
        ]);

        $file = $request->file('file');
        $path = $file->store("leads/{$lead->id}/attachments", 'public');

        $attachment = \App\Models\LeadAttachment::create([
            'company_id' => $lead->company_id,
            'lead_id' => $lead->id,
            'uploaded_by_id' => Auth::id(),
            'title' => $validated['title'],
            'file_path' => $path,
            'file_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'file_type' => mb_substr((string) $file->getClientOriginalExtension(), 0, 32),
            'file_size' => $file->getSize(),
        ]);

        \App\Models\LeadActivity::create([
            'company_id' => $lead->company_id,
            'lead_id' => $lead->id,
            'user_id' => Auth::id(),
            'action_by_name' => Auth::user()?->name ?? 'System',
            'activity_type' => 'attachment_added',
            'description' => "Uploaded attachment: {$attachment->title} ({$attachment->file_name})",
        ]);

        return back()->with('success', 'Attachment uploaded successfully!');
    }

    public function destroyAttachment(Lead $lead, \App\Models\LeadAttachment $attachment)
    {
        $this->ensureRecordScope('leads', 'update', $lead->owner_id, $lead->company_id);
        if ($attachment->lead_id !== $lead->id) {
            abort(403, 'Unauthorized access.');
        }

        \Illuminate\Support\Facades\Storage::disk('public')->delete($attachment->file_path);
        $attachment->delete();

        return back()->with('success', 'Attachment removed.');
    }

    public function recalculateScore(Lead $lead, \App\Services\LeadScoringService $scoringService)
    {
        $this->ensureRecordScope('leads', 'update', $lead->owner_id, $lead->company_id);

        $updated = $scoringService->scoreLead($lead);

        return back()->with('success', "Lead score updated: {$updated->lead_score}/100 ({$updated->lead_grade}).");
    }
}
