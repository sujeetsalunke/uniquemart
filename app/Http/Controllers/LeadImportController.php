<?php

namespace App\Http\Controllers;

use App\Services\LeadImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use RuntimeException;

class LeadImportController extends Controller
{
    public function __construct(
        protected LeadImportService $leadImportService
    ) {}

    /**
     * Download sample CSV template with UTF-8 BOM and B2B example rows.
     */
    public function template(): Response
    {
        $this->ensurePermission('leads', 'create');
        $csv = $this->leadImportService->generateTemplateCsv();

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="leads_import_template.csv"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Dry-run preview of uploaded CSV file with validation and duplicate detection.
     */
    public function preview(Request $request): JsonResponse
    {
        $this->ensurePermission('leads', 'create');
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        try {
            $companyId = Auth::user()->company_id;
            $result = $this->leadImportService->preview($request->file('file'), $companyId);

            return response()->json($result);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Execute bulk CSV lead import for the authenticated user's company.
     */
    public function store(Request $request): JsonResponse
    {
        $this->ensurePermission('leads', 'create');
        $companyId = Auth::user()->company_id;

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'source_id' => ['required', 'integer', Rule::exists('masters_lead_sources', 'id')->where('company_id', $companyId)],
            'status_id' => ['required', 'integer', Rule::exists('masters_lead_statuses', 'id')->where('company_id', $companyId)],
            'duplicate_action' => ['required', Rule::in(['skip', 'update', 'create_anyway'])],
        ]);

        try {
            $summary = $this->leadImportService->import(
                $request->file('file'),
                $companyId,
                (int) $validated['source_id'],
                (int) $validated['status_id'],
                $validated['duplicate_action']
            );

            return response()->json([
                'message' => "Lead import completed: {$summary['imported']} imported, {$summary['updated']} updated, {$summary['skipped']} skipped.",
                'summary' => $summary,
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
