<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\EmployeeTarget;
use App\Models\Lead;
use App\Models\LeadFollowup;
use App\Models\Order;
use App\Models\Quotation;
use App\Models\Setting;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(PermissionService $permissionService): Response
    {
        $this->ensurePermission('dashboard', 'view');

        $user = Auth::user();
        $companyId = $user->company_id;
        $roleName = $user->role?->name ?? 'admin';

        $isTelecaller = $roleName === 'telecaller';
        $sharedVisibility = Setting::where('company_id', $companyId)
            ->where('key', 'telecaller_shared_leads_visibility')
            ->value('value') === '1';
        $restrictToOwn = $isTelecaller && ! $sharedVisibility;

        $activeLeadsQuery = Lead::where('company_id', $companyId)
            ->whereNull('won_at')
            ->whereNull('lost_at');
        if ($restrictToOwn) {
            $activeLeadsQuery->where('owner_id', $user->id);
        } elseif (! $isTelecaller) {
            $permissionService->applyOwnerScope($activeLeadsQuery, $user, 'leads', 'view', 'owner_id');
        }
        $activeLeadsCount = $activeLeadsQuery->count();

        $slaBreachesQuery = Lead::where('company_id', $companyId)
            ->whereNotNull('sla_breached_at')
            ->whereNull('won_at')
            ->whereNull('lost_at');
        if ($restrictToOwn) {
            $slaBreachesQuery->where('owner_id', $user->id);
        } elseif (! $isTelecaller) {
            $permissionService->applyOwnerScope($slaBreachesQuery, $user, 'leads', 'view', 'owner_id');
        }
        $slaBreachesCount = $slaBreachesQuery->count();

        $pendingQuotesQuery = Quotation::where('company_id', $companyId)
            ->where(function ($q) {
                $q->whereIn('customer_acceptance', ['sent', 'viewed'])
                    ->orWhere('internal_approval_status', 'pending');
            });
        if ($restrictToOwn) {
            $pendingQuotesQuery->where('created_by_id', $user->id);
        } elseif (! $isTelecaller) {
            $permissionService->applyOwnerScope($pendingQuotesQuery, $user, 'quotations', 'view', 'created_by_id');
        }
        $pendingQuotesCount = $pendingQuotesQuery->count();

        $activeCustomersQuery = Customer::where('company_id', $companyId)->where('status', 'active');
        $permissionService->applyOwnerScope($activeCustomersQuery, $user, 'customers', 'view', 'account_owner_id');
        $activeCustomersCount = $activeCustomersQuery->count();

        $recentLeadsQuery = Lead::where('company_id', $companyId)
            ->with(['status', 'owner'])
            ->latest()
            ->take(5);
        if ($restrictToOwn) {
            $recentLeadsQuery->where('owner_id', $user->id);
        } elseif (! $isTelecaller) {
            $permissionService->applyOwnerScope($recentLeadsQuery, $user, 'leads', 'view', 'owner_id');
        }
        $recentLeads = $recentLeadsQuery->get();

        $urgentFollowupsQuery = LeadFollowup::where('company_id', $companyId)
            ->where('outcome', 'pending')
            ->whereHas('lead')
            ->with(['lead', 'user'])
            ->orderBy('scheduled_at', 'asc')
            ->take(8);
        if ($restrictToOwn) {
            $urgentFollowupsQuery->where('user_id', $user->id);
        } elseif (! $isTelecaller) {
            $permissionService->applyOwnerScope($urgentFollowupsQuery, $user, 'leads', 'view', 'user_id');
        }
        $urgentFollowups = $urgentFollowupsQuery->get();

        $untouchedSlaQuery = Lead::where('company_id', $companyId)
            ->whereNull('last_contacted_at')
            ->whereNull('won_at')
            ->whereNull('lost_at')
            ->with(['status', 'source'])
            ->orderByDesc('lead_score')
            ->orderBy('created_at', 'asc')
            ->take(6);
        if ($restrictToOwn) {
            $untouchedSlaQuery->where('owner_id', $user->id);
        } elseif (! $isTelecaller) {
            $permissionService->applyOwnerScope($untouchedSlaQuery, $user, 'leads', 'view', 'owner_id');
        }
        $untouchedSlaLeads = $untouchedSlaQuery->get();

        $overdueFollowupsQuery = LeadFollowup::where('company_id', $companyId)
            ->where('outcome', 'pending')
            ->where('scheduled_at', '<', now())
            ->whereHas('lead');
        if ($restrictToOwn) {
            $overdueFollowupsQuery->where('user_id', $user->id);
        } elseif (! $isTelecaller) {
            $permissionService->applyOwnerScope($overdueFollowupsQuery, $user, 'leads', 'view', 'user_id');
        }
        $overdueFollowupsCount = $overdueFollowupsQuery->count();

        $dueTodayFollowupsQuery = LeadFollowup::where('company_id', $companyId)
            ->where('outcome', 'pending')
            ->whereDate('scheduled_at', today())
            ->whereHas('lead');
        if ($restrictToOwn) {
            $dueTodayFollowupsQuery->where('user_id', $user->id);
        } elseif (! $isTelecaller) {
            $permissionService->applyOwnerScope($dueTodayFollowupsQuery, $user, 'leads', 'view', 'user_id');
        }
        $dueTodayFollowupsCount = $dueTodayFollowupsQuery->count();

        // Operations snapshot
        $opsConfirmedQuery = Order::where('company_id', $companyId)->where('status', 'confirmed');
        $opsProdQuery = Order::where('company_id', $companyId)->where('status', 'in_production');
        $opsDispQuery = Order::where('company_id', $companyId)->whereIn('status', ['ready_for_dispatch', 'partially_dispatched']);
        $permissionService->applyOwnerScope($opsConfirmedQuery, $user, 'orders', 'view', ['created_by_id', 'assigned_to_id']);
        $permissionService->applyOwnerScope($opsProdQuery, $user, 'orders', 'view', ['created_by_id', 'assigned_to_id']);
        $permissionService->applyOwnerScope($opsDispQuery, $user, 'orders', 'view', ['created_by_id', 'assigned_to_id']);

        $opsSnapshot = [
            'orders_confirmed' => $opsConfirmedQuery->count(),
            'production_pending' => $opsProdQuery->count(),
            'dispatch_pending' => $opsDispQuery->count(),
        ];

        // Personal Target Progress
        $target = EmployeeTarget::where('company_id', $companyId)->where('user_id', $user->id)->first();
        $callsToday = LeadFollowup::where('company_id', $companyId)
            ->where('user_id', $user->id)
            ->where('outcome', '!=', 'pending')
            ->whereDate('completed_at', today())
            ->count();
        $quotesThisMonth = Quotation::where('company_id', $companyId)
            ->where('created_by_id', $user->id)
            ->whereBetween('created_at', [now()->startOfMonth(), now()])
            ->count();
        $revenueThisMonth = (float) Order::where('company_id', $companyId)
            ->where('created_by_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [now()->startOfMonth(), now()])
            ->sum('total_amount');

        $targetProgress = [
            'daily_calls_done' => $callsToday,
            'daily_calls_target' => $target?->daily_calls_target ?? 20,
            'monthly_quotes_done' => $quotesThisMonth,
            'monthly_quotes_target' => $target?->monthly_quotations_target ?? 25,
            'monthly_revenue_done' => round($revenueThisMonth, 2),
            'monthly_revenue_target' => (float) ($target?->monthly_revenue_target ?? 500000),
        ];

        // Team Leaderboard (Top 5 this month)
        $teamUsers = User::where('company_id', $companyId)->where('status', 'active')->get(['id', 'name']);
        $monthStart = now()->startOfMonth();
        $leaderboard = $teamUsers->map(function ($rep) use ($companyId, $monthStart) {
            $won = Lead::where('company_id', $companyId)->where('owner_id', $rep->id)->where('won_at', '>=', $monthStart)->count();
            $calls = LeadFollowup::where('company_id', $companyId)->where('user_id', $rep->id)->where('outcome', '!=', 'pending')->where('completed_at', '>=', $monthStart)->count();
            $rev = (float) Order::where('company_id', $companyId)->where('created_by_id', $rep->id)->where('status', '!=', 'cancelled')->where('created_at', '>=', $monthStart)->sum('total_amount');

            return [
                'id' => $rep->id,
                'name' => $rep->name,
                'won_leads' => $won,
                'calls_done' => $calls,
                'revenue' => round($rev, 2),
            ];
        })->sortByDesc('revenue')->values()->take(5);

        return Inertia::render('Dashboard', [
            'roleName' => $roleName,
            'stats' => [
                'active_leads' => $activeLeadsCount,
                'sla_breaches' => $slaBreachesCount,
                'pending_quotes' => $pendingQuotesCount,
                'active_customers' => $activeCustomersCount,
            ],
            'opsSnapshot' => $opsSnapshot,
            'targetProgress' => $targetProgress,
            'leaderboard' => $leaderboard,
            'recent_leads' => $recentLeads,
            'urgent_followups' => $urgentFollowups,
            'untouched_sla_leads' => $untouchedSlaLeads,
            'telecaller_metrics' => [
                'overdue_followups' => $overdueFollowupsCount,
                'due_today_followups' => $dueTodayFollowupsCount,
                'untouched_count' => $untouchedSlaLeads->count(),
            ],
        ]);
    }
}
