<?php

namespace App\Http\Controllers;

use App\Models\LeadActivity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $this->ensurePermission('audits', 'view', 'Audit Logs are restricted to authorized Administrators.');

        $companyId = Auth::user()->company_id;
        $filters = [
            'user_id' => $request->input('user_id', ''),
            'activity_type' => $request->input('activity_type', ''),
            'from' => $request->input('from', now()->subDays(30)->toDateString()),
            'to' => $request->input('to', now()->toDateString()),
        ];

        $logs = $this->buildQuery($companyId, $filters)
            ->limit(250)
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'created_at' => $a->created_at?->toIso8601String(),
                'action_by_name' => $a->action_by_name ?: ($a->user?->name ?? 'System'),
                'activity_type' => $a->activity_type,
                'description' => $a->description,
                'lead_code' => $a->lead?->lead_code,
                'lead_id' => $a->lead_id,
            ]);

        $users = User::where('company_id', $companyId)->orderBy('name')->get(['id', 'name']);
        $activityTypes = LeadActivity::where('company_id', $companyId)
            ->distinct()
            ->pluck('activity_type')
            ->filter()
            ->values();

        return Inertia::render('Admin/AuditLogs', [
            'logs' => $logs,
            'users' => $users,
            'activityTypes' => $activityTypes,
            'filters' => $filters,
        ]);
    }

    public function export(Request $request): HttpResponse
    {
        $this->ensurePermission('audits', 'export', 'Audit Logs export is restricted to authorized Administrators.');

        $companyId = Auth::user()->company_id;
        $filters = [
            'user_id' => $request->input('user_id', ''),
            'activity_type' => $request->input('activity_type', ''),
            'from' => $request->input('from', now()->subDays(30)->toDateString()),
            'to' => $request->input('to', now()->toDateString()),
        ];

        $rows = $this->buildQuery($companyId, $filters)->limit(1000)->get();

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['Timestamp', 'Actor', 'Event Type', 'Lead Code', 'Description']);
        foreach ($rows as $r) {
            fputcsv($handle, [
                $r->created_at?->format('Y-m-d H:i:s'),
                $r->action_by_name ?: ($r->user?->name ?? 'System'),
                $r->activity_type,
                $r->lead?->lead_code ?? '—',
                $r->description,
            ]);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        $filename = 'audit_logs_'.now()->format('Y-m-d').'.csv';

        return response($csv ?: '', 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    private function buildQuery(int $companyId, array $filters)
    {
        return LeadActivity::where('company_id', $companyId)
            ->with(['user:id,name', 'lead:id,lead_code'])
            ->when(! empty($filters['user_id']), fn ($q) => $q->where('user_id', (int) $filters['user_id']))
            ->when(! empty($filters['activity_type']), fn ($q) => $q->where('activity_type', $filters['activity_type']))
            ->when(! empty($filters['from']), fn ($q) => $q->whereDate('created_at', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn ($q) => $q->whereDate('created_at', '<=', $filters['to']))
            ->latest('created_at');
    }
}
