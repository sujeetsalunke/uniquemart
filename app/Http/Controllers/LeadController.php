<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Services\LeadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class LeadController extends Controller
{
    public function __construct(protected LeadService $leadService) {}

    public function index(Request $request): Response
    {
        $companyId = Auth::user()->company_id;

        $leads = Lead::where('company_id', $companyId)->with(['owner', 'source', 'status'])->latest()->get();
        $statuses = DB::table('masters_lead_statuses')->where('company_id', $companyId)->orderBy('sort_order')->get();
        $sources = DB::table('masters_lead_sources')->where('company_id', $companyId)->where('is_active', true)->get();

        return Inertia::render('Leads/Index', [
            'leads' => $leads,
            'columns' => $statuses,
            'sources' => $sources,
        ]);
    }

    public function show(Lead $lead): Response
    {
        if ($lead->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized company access.');
        }

        $lead->load(['owner', 'source', 'status', 'customer', 'followups', 'notes', 'activities', 'quotations']);

        $companyId = Auth::user()->company_id;
        $statuses = DB::table('masters_lead_statuses')->where('company_id', $companyId)->orderBy('sort_order')->get();
        $lostReasons = DB::table('masters_lost_reasons')->where('company_id', $companyId)->get();
        $otherLeads = Lead::where('company_id', $companyId)
            ->where('id', '!=', $lead->id)
            ->select('id', 'lead_code', 'contact_name', 'company_name')
            ->get();

        return Inertia::render('Leads/Show', [
            'lead' => $lead,
            'statuses' => $statuses,
            'lostReasons' => $lostReasons,
            'otherLeads' => $otherLeads,
        ]);
    }

    public function updateStatus(Request $request, Lead $lead)
    {
        if ($lead->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized company access.');
        }

        $validated = $request->validate([
            'status_id' => 'required|integer',
            'lost_reason_id' => 'nullable|integer',
        ]);

        $this->leadService->updateStatus($lead, $validated['status_id'], $validated['lost_reason_id'] ?? null);

        return back()->with('success', 'Lead status updated successfully!');
    }

    public function storeFollowup(Request $request, Lead $lead)
    {
        if ($lead->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized company access.');
        }

        $validated = $request->validate([
            'scheduled_at' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $this->leadService->logFollowup($lead, $validated);

        return back()->with('success', 'Follow-up scheduled successfully!');
    }

    public function storeNote(Request $request, Lead $lead)
    {
        if ($lead->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized company access.');
        }

        $validated = $request->validate([
            'note' => 'required|string|max:1000',
        ]);

        $this->leadService->addNote($lead, $validated['note']);

        return back()->with('success', 'Call note logged successfully!');
    }

    public function merge(Request $request, Lead $lead)
    {
        if ($lead->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized company access.');
        }

        $validated = $request->validate([
            'secondary_lead_id' => 'required|integer|different:id',
        ]);

        $secondaryLead = Lead::where('company_id', Auth::user()->company_id)->findOrFail($validated['secondary_lead_id']);

        $this->leadService->mergeLeads($lead, $secondaryLead);

        return back()->with('success', "Duplicate lead {$secondaryLead->lead_code} merged successfully!");
    }

    public function convertToCustomer(Request $request, Lead $lead)
    {
        if ($lead->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized company access.');
        }

        $customer = $this->leadService->convertToCustomer($lead);

        return redirect()->route('customers.index')->with('success', "Lead converted to Customer {$customer->customer_code}!");
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'contact_name' => 'required|string|max:191',
            'company_name' => 'nullable|string|max:191',
            'phone' => 'required|string|max:32',
            'email' => 'nullable|email|max:191',
            'source_id' => 'required|integer',
            'status_id' => 'required|integer',
            'estimated_value' => 'nullable|numeric',
        ]);

        $this->leadService->createLead($validated);

        return back()->with('success', 'Lead created successfully!');
    }
}
