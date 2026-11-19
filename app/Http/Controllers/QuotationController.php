<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomizationOption;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Quotation;
use App\Services\QuotationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class QuotationController extends Controller
{
    public function index(): Response
    {
        $companyId = Auth::user()->company_id;
        $quotations = Quotation::where('company_id', $companyId)
            ->with(['lead', 'customer', 'createdBy'])
            ->orderBy('id', 'desc')
            ->get();

        return Inertia::render('Quotations/Index', [
            'quotations' => $quotations,
        ]);
    }

    public function create(): Response
    {
        $companyId = Auth::user()->company_id;
        $leads = Lead::where('company_id', $companyId)->get();
        $customers = Customer::where('company_id', $companyId)->get();
        $products = Product::where('company_id', $companyId)->with(['variants'])->get();
        $customizationOptions = CustomizationOption::where('company_id', $companyId)->get();

        return Inertia::render('Quotations/Create', [
            'leads' => $leads,
            'customers' => $customers,
            'products' => $products,
            'customizationOptions' => $customizationOptions,
        ]);
    }

    public function store(Request $request, QuotationService $quotationService)
    {
        $validated = $request->validate([
            'customer_id' => 'required_without:lead_id|nullable|exists:customers,id',
            'lead_id' => 'required_without:customer_id|nullable|exists:leads,id',
            'valid_until' => 'required|date',
            'terms_and_conditions' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.variant_id' => 'nullable|exists:product_variants,id',
            'items.*.customization_option_id' => 'nullable|exists:customization_options,id',
            'items.*.product_name_snapshot' => 'required|string',
            'items.*.sku_snapshot' => 'required|string',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.customization_setup_cost' => 'nullable|numeric|min:0',
            'items.*.customization_unit_cost' => 'nullable|numeric|min:0',
            'items.*.hsn_code' => 'required|string',
            'items.*.gst_rate' => 'required|numeric',
        ]);

        $quotation = $quotationService->createQuotation($validated, $validated['items']);

        return redirect()->route('quotations.show', $quotation->id)->with('success', 'Quotation generated successfully!');
    }

    public function show($id): Response
    {
        $companyId = Auth::user()->company_id;
        $quotation = Quotation::where('company_id', $companyId)
            ->with(['items.product', 'lead', 'customer', 'createdBy', 'revisions'])
            ->findOrFail($id);

        return Inertia::render('Quotations/Show', [
            'quotation' => $quotation,
        ]);
    }

    public function revision($id, QuotationService $quotationService)
    {
        $companyId = Auth::user()->company_id;
        $existingQuotation = Quotation::where('company_id', $companyId)->findOrFail($id);

        $newRevision = $quotationService->createRevision($existingQuotation);

        return redirect()->route('quotations.show', $newRevision->id)->with('success', 'New Quotation Revision '.$newRevision->version_number.' created successfully!');
    }

    public function downloadPdf($id, QuotationService $quotationService)
    {
        $companyId = Auth::user()->company_id;
        $quotation = Quotation::where('company_id', $companyId)->findOrFail($id);

        $pdf = $quotationService->generatePdf($quotation);
        $safeName = str_replace('/', '_', $quotation->quotation_number).'_v'.$quotation->version_number.'.pdf';

        return $pdf->download($safeName);
    }

    public function streamPdf($id, QuotationService $quotationService)
    {
        $companyId = Auth::user()->company_id;
        $quotation = Quotation::where('company_id', $companyId)->findOrFail($id);

        $pdf = $quotationService->generatePdf($quotation);
        $safeName = str_replace('/', '_', $quotation->quotation_number).'_v'.$quotation->version_number.'.pdf';

        return $pdf->stream($safeName);
    }

    public function approveDiscount($id, QuotationService $quotationService)
    {
        $companyId = Auth::user()->company_id;
        $quotation = Quotation::where('company_id', $companyId)->findOrFail($id);

        $quotationService->approveDiscount($quotation, Auth::user());

        return back()->with('success', 'Quotation discount approved successfully!');
    }

    public function rejectDiscount(Request $request, $id, QuotationService $quotationService)
    {
        $companyId = Auth::user()->company_id;
        $quotation = Quotation::where('company_id', $companyId)->findOrFail($id);

        $quotationService->rejectDiscount($quotation, Auth::user(), $request->input('reason'));

        return back()->with('success', 'Quotation discount rejected.');
    }
}
