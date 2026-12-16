<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'company_id' => $request->user()->company_id,
                    'company' => $request->user()->company ? [
                        'id' => $request->user()->company->id,
                        'name' => $request->user()->company->name,
                        'state_code' => $request->user()->company->state_code,
                    ] : null,
                    'role' => $request->user()->role ? [
                        'id' => $request->user()->role->id,
                        'name' => $request->user()->role->name,
                        'display_name' => $request->user()->role->display_name,
                    ] : null,
                ] : null,
                'permissions' => fn () => $request->user()
                    ? app(\App\Services\PermissionService::class)->getPermissionsMap($request->user())
                    : [],
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
            ],
            'theme' => function () use ($request) {
                $user = $request->user();
                if (!$user) {
                    return [
                        'primary' => '#0284C7',
                        'accent' => '#DC2626',
                        'success' => '#16A34A',
                        'warning' => '#F59E0B',
                        'preset' => 'unique_royal_blue',
                    ];
                }
                $companyId = $user->company_id;
                $themeSettings = \App\Models\Setting::where('company_id', $companyId)
                    ->where('key', 'like', 'theme_%')
                    ->pluck('value', 'key');

                return [
                    'primary' => $themeSettings['theme_primary_color'] ?? '#0284C7',
                    'accent' => $themeSettings['theme_accent_color'] ?? '#DC2626',
                    'success' => $themeSettings['theme_success_color'] ?? '#16A34A',
                    'warning' => $themeSettings['theme_warning_color'] ?? '#F59E0B',
                    'preset' => $themeSettings['theme_preset'] ?? 'unique_royal_blue',
                ];
            },
            'notifications' => function () use ($request) {
                $user = $request->user();
                if (! $user) {
                    return ['overdue_followups' => 0, 'pending_discount_approvals' => 0, 'overdue_dispatches' => 0, 'total' => 0];
                }
                $companyId = $user->company_id;
                $overdueFollowups = \App\Models\LeadFollowup::where('company_id', $companyId)
                    ->where('outcome', 'pending')
                    ->where('scheduled_at', '<', now())
                    ->whereHas('lead')
                    ->count();
                $pendingDiscounts = \App\Models\Quotation::where('company_id', $companyId)
                    ->where('internal_approval_status', 'pending')
                    ->count();
                $overdueDispatches = \App\Models\Order::where('company_id', $companyId)
                    ->whereNotIn('status', ['delivered', 'cancelled'])
                    ->whereNotNull('target_dispatch_date')
                    ->whereDate('target_dispatch_date', '<', today())
                    ->count();

                $recentAlerts = \App\Models\UserNotification::where('company_id', $companyId)
                    ->where('user_id', $user->id)
                    ->latest()
                    ->limit(8)
                    ->get();

                $unreadCount = \App\Models\UserNotification::where('company_id', $companyId)
                    ->where('user_id', $user->id)
                    ->whereNull('read_at')
                    ->count();

                return [
                    'overdue_followups' => $overdueFollowups,
                    'pending_discount_approvals' => $pendingDiscounts,
                    'overdue_dispatches' => $overdueDispatches,
                    'unread_alerts_count' => $unreadCount,
                    'recent_alerts' => $recentAlerts,
                    'total' => $overdueFollowups + $pendingDiscounts + $overdueDispatches + $unreadCount,
                ];
            },
        ]);
    }
}
