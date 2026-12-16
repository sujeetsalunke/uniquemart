<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    private const ALLOWED_ROLES = ['super_admin', 'admin', 'sales_manager', 'accountant'];

    public function __construct(
        protected ReportService $reportService
    ) {}

    /**
     * Reports Directory Hub showing all 6 Business Suites and 16 dedicated reports.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $this->ensurePermission('reports', 'view', 'Reports & Analytics access is restricted.');

        if ($request->filled('report')) {
            $key = $this->reportService->resolveKeyBySlug((string) $request->input('report'));
            if ($key) {
                return redirect()->route('reports.show', [
                    'slug' => $this->reportService->getSlugByKey($key),
                    'from' => $request->input('from'),
                    'to' => $request->input('to'),
                    'owner_id' => $request->input('owner_id'),
                ]);
            }
        }

        return Inertia::render('Reports/Index', [
            'suites' => ReportService::SUITES,
        ]);
    }

    /**
     * Dedicated distraction-free page for a single report (/reports/{slug}).
     */
    public function show(Request $request, string $slug): Response
    {
        $this->ensurePermission('reports', 'view', 'Reports & Analytics access is restricted.');

        $reportKey = $this->reportService->resolveKeyBySlug($slug);
        if (! $reportKey) {
            abort(404, 'Report not found.');
        }

        $companyId = Auth::user()->company_id;
        $filters = $this->extractFilters($request);
        $report = $this->reportService->getReport($companyId, $reportKey, $filters);

        $owners = User::where('company_id', $companyId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('Reports/Show', [
            'suites' => ReportService::SUITES,
            'activeSlug' => $this->reportService->getSlugByKey($reportKey),
            'activeReportKey' => $report['key'],
            'report' => $report,
            'filters' => $filters,
            'owners' => $owners,
        ]);
    }

    public function export(Request $request): HttpResponse
    {
        $this->ensurePermission('reports', 'export', 'Reports & Analytics export is restricted.');

        $companyId = Auth::user()->company_id;
        $filters = $this->extractFilters($request);
        $rawKey = (string) $request->input('report', 'executive_overview');
        $reportKey = $this->reportService->resolveKeyBySlug($rawKey) ?? 'executive_overview';

        $report = $this->reportService->getReport($companyId, $reportKey, $filters);
        $csv = $this->reportService->generateCsv($report);
        $filename = 'report_'.$report['key'].'_'.now()->format('Y-m-d').'.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    private function extractFilters(Request $request): array
    {
        $defaultFrom = now()->startOfMonth()->toDateString();
        $defaultTo = now()->toDateString();

        return [
            'from' => $request->input('from', $defaultFrom),
            'to' => $request->input('to', $defaultTo),
            'owner_id' => $request->input('owner_id', ''),
        ];
    }
}
