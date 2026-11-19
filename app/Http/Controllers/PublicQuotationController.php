<?php

namespace App\Http\Controllers;

use App\Models\Quotation;
use App\Services\QuotationService;
use Illuminate\Http\Request;

class PublicQuotationController extends Controller
{
    /**
     * Display public client-facing quotation page.
     */
    public function show(string $token, QuotationService $quotationService)
    {
        $quotation = Quotation::withoutGlobalScopes()
            ->with([
                'company',
                'customer',
                'lead',
                'createdBy',
                'items.product',
                'items.variant',
                'items.customizationOption',
            ])
            ->where('acceptance_token', $token)
            ->firstOrFail();

        $quotationService->recordPublicView($quotation);

        return view('quotations.public', [
            'quotation' => $quotation,
        ]);
    }

    /**
     * Public acceptance by client with signatory confirmation.
     */
    public function accept(Request $request, string $token, QuotationService $quotationService)
    {
        $quotation = Quotation::withoutGlobalScopes()
            ->where('acceptance_token', $token)
            ->firstOrFail();

        $validated = $request->validate([
            'signatory_name' => 'required|string|max:191',
        ]);

        $quotationService->acceptQuotation($quotation, [
            'signatory_name' => $validated['signatory_name'],
            'channel' => 'web_portal',
        ]);

        return back()->with('success', 'Quotation accepted successfully! Our production team will contact you shortly.');
    }

    /**
     * Public rejection or revision request by client.
     */
    public function reject(Request $request, string $token, QuotationService $quotationService)
    {
        $quotation = Quotation::withoutGlobalScopes()
            ->where('acceptance_token', $token)
            ->firstOrFail();

        $validated = $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        $quotationService->rejectQuotation($quotation, $validated['reason']);

        return back()->with('success', 'Your feedback and revision request have been submitted to our sales team.');
    }

    /**
     * Download PDF directly from public link.
     */
    public function downloadPdf(string $token, QuotationService $quotationService)
    {
        $quotation = Quotation::withoutGlobalScopes()
            ->where('acceptance_token', $token)
            ->firstOrFail();

        $pdf = $quotationService->generatePdf($quotation);
        $safeName = str_replace('/', '_', $quotation->quotation_number).'_v'.$quotation->version_number.'.pdf';

        return $pdf->download($safeName);
    }
}
