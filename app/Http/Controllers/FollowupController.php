<?php

namespace App\Http\Controllers;

use App\Models\LeadFollowup;
use App\Services\LeadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class FollowupController extends Controller
{
    public function __construct(protected LeadService $leadService) {}

    public function index(Request $request): Response
    {
        $companyId = Auth::user()->company_id;
        $followups = LeadFollowup::where('company_id', $companyId)
            ->with(['lead', 'user'])
            ->orderBy('scheduled_at', 'asc')
            ->get();

        return Inertia::render('Followups/Index', ['followups' => $followups]);
    }

    public function complete(Request $request, LeadFollowup $followup)
    {
        if ($followup->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized company access.');
        }

        $validated = $request->validate([
            'outcome' => 'required|in:called_connected,called_no_answer,meeting_scheduled,quote_requested,postponed,cancelled',
            'notes' => 'nullable|string',
            'next_followup_at' => 'nullable|date',
        ]);

        $this->leadService->completeFollowup(
            $followup,
            $validated['outcome'],
            $validated['notes'] ?? null,
            $validated['next_followup_at'] ?? null
        );

        return back()->with('success', 'Follow-up outcome recorded successfully!');
    }
}
