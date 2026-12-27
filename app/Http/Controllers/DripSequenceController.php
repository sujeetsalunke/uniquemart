<?php

namespace App\Http\Controllers;

use App\Models\DripEnrollment;
use App\Models\DripSequence;
use App\Models\DripSequenceStep;
use App\Models\Lead;
use App\Services\DripSequenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DripSequenceController extends Controller
{
    public function __construct(protected DripSequenceService $dripService) {}

    public function index(): Response
    {
        $this->ensurePermission('marketing', 'view', 'Drip Sequences access is restricted.');
        $companyId = Auth::user()->company_id;

        $sequences = DripSequence::with(['steps'])
            ->withCount([
                'enrollments as active_enrollments_count' => fn ($q) => $q->where('status', 'active'),
                'enrollments as completed_enrollments_count' => fn ($q) => $q->where('status', 'completed'),
            ])
            ->where('company_id', $companyId)
            ->latest()
            ->get();

        $leads = Lead::where('company_id', $companyId)
            ->whereNull('won_at')
            ->whereNull('lost_at')
            ->orderByDesc('lead_score')
            ->get(['id', 'lead_code', 'company_name', 'contact_name', 'lead_score']);
        $publishedStep = app(\App\Services\EmailCenterTemplateService::class)->published((int) $companyId, 'drip_step');

        return Inertia::render('Marketing/Sequences/Index', [
            'sequences' => $sequences,
            'leads' => $leads,
            'centerTemplate' => $publishedStep?->only(['subject', 'body_html']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensurePermission('marketing', 'create');
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string|max:500',
            'trigger_type' => 'required|in:manual,new_lead',
            'steps' => 'required|array|min:1',
            'steps.*.delay_days' => 'required|integer|min:0|max:365',
            'steps.*.channel' => 'required|in:email,whatsapp,internal_task',
            'steps.*.subject' => 'nullable|string|max:255',
            'steps.*.message_body' => 'required|string',
        ]);

        DB::transaction(function () use ($validated) {
            $seq = DripSequence::create([
                'company_id' => Auth::user()->company_id,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'trigger_type' => $validated['trigger_type'],
                'is_active' => true,
                'created_by' => Auth::id(),
            ]);

            foreach (array_values($validated['steps']) as $idx => $step) {
                DripSequenceStep::create([
                    'sequence_id' => $seq->id,
                    'step_order' => $idx + 1,
                    'delay_days' => (int) $step['delay_days'],
                    'channel' => $step['channel'],
                    'subject' => $step['subject'] ?? null,
                    'message_body' => $step['message_body'],
                ]);
            }
        });

        return back()->with('success', "Drip Sequence '{$validated['name']}' created successfully!");
    }

    public function toggleActive(DripSequence $sequence): RedirectResponse
    {
        $this->ensurePermission('marketing', 'update');
        if ($sequence->company_id !== Auth::user()->company_id) {
            abort(403);
        }

        $sequence->update(['is_active' => ! $sequence->is_active]);

        return back()->with('success', 'Drip sequence status updated.');
    }

    public function enrollLead(Request $request): RedirectResponse
    {
        $this->ensurePermission('marketing', 'update', 'Drip Sequences access is restricted.');
        $validated = $request->validate([
            'sequence_id' => 'required|integer',
            'lead_id' => 'required|integer',
        ]);

        $companyId = Auth::user()->company_id;
        $sequence = DripSequence::where('company_id', $companyId)->findOrFail($validated['sequence_id']);
        $lead = Lead::where('company_id', $companyId)->findOrFail($validated['lead_id']);

        $this->dripService->enrollLead($sequence, $lead);

        return back()->with('success', "{$lead->lead_code} enrolled in '{$sequence->name}'.");
    }

    public function stopEnrollment(DripEnrollment $enrollment): RedirectResponse
    {
        $this->ensurePermission('marketing', 'update', 'Drip Sequences access is restricted.');
        if ($enrollment->company_id !== Auth::user()->company_id) {
            abort(403);
        }

        $enrollment->update([
            'status' => 'paused',
            'next_run_at' => null,
        ]);

        return back()->with('success', 'Drip enrollment paused.');
    }
}
