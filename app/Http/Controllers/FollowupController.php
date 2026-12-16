<?php

namespace App\Http\Controllers;

use App\Models\LeadFollowup;
use App\Services\LeadService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class FollowupController extends Controller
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
        $scope = $this->permissionService->getScope($user, 'leads', 'view');

        $followupsQuery = LeadFollowup::where('company_id', $companyId)
            ->whereHas('lead')
            ->with(['lead', 'user'])
            ->orderBy('scheduled_at', 'asc');

        if (in_array($scope, ['own', 'team'], true)) {
            $accessibleIds = $this->permissionService->getAccessibleUserIds($user, 'leads', 'view');
            $followupsQuery->where(function ($q) use ($accessibleIds) {
                $q->whereIn('user_id', $accessibleIds)
                    ->orWhereHas('lead', fn ($lq) => $lq->whereIn('owner_id', $accessibleIds));
            });
        }

        $followups = $followupsQuery->get();

        $whatsappTemplates = DB::table('masters_whatsapp_templates')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        return Inertia::render('Followups/Index', [
            'followups' => $followups,
            'whatsappTemplates' => $whatsappTemplates,
        ]);
    }

    public function complete(Request $request, LeadFollowup $followup)
    {
        $followup->loadMissing('lead:id,owner_id');
        $this->ensureRecordScope(
            'leads',
            'update',
            [$followup->user_id, $followup->lead?->owner_id],
            $followup->company_id
        );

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
