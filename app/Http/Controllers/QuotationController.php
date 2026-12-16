<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomizationOption;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\WhatsappMessage;
use App\Services\PermissionService;
use App\Services\QuotationService;
use App\Services\WhatsappCloudService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class QuotationController extends Controller
{
    public function __construct(protected PermissionService $permissionService) {}

    public function index(): Response
    {
        $this->ensurePermission('quotations', 'view');

        $user = Auth::user();
        $companyId = $user->company_id;
        $quotationsQuery = Quotation::where('company_id', $companyId)
            ->with(['lead', 'customer', 'createdBy'])
            ->orderBy('id', 'desc');

        $this->permissionService->applyOwnerScope($quotationsQuery, $user, 'quotations', 'view', 'created_by_id');
        $quotations = $quotationsQuery->get();

        return Inertia::render('Quotations/Index', [
            'quotations' => $quotations,
            'emailTemplates' => $this->permissionService->hasPermission($user, 'email', 'create')
                ? \App\Models\EmailTemplate::where('company_id', $companyId)
                    ->where('is_active', true)->orderBy('name')->get()
                : [],
        ]);
    }

    public function sendWhatsapp(Request $request, int $id, WhatsappCloudService $whatsapp)
    {
        $this->ensurePermission('quotations', 'view');
        $this->ensurePermission('whatsapp', 'create');
        $request->validate(['consent_confirmed' => ['accepted']]);

        $companyId = Auth::user()->company_id;
        $quotation = Quotation::where('company_id', $companyId)->with(['customer', 'lead'])->findOrFail($id);
        $this->ensureRecordScope('quotations', 'view', $quotation->created_by_id, $companyId);

        if (! $quotation->canBeSharedWithCustomer()) {
            return back()->withErrors(['whatsapp' => 'Approve the quotation and check its validity before sharing.']);
        }
        $phone = $quotation->customer?->phone ?: ($quotation->lead?->whatsapp_number ?: $quotation->lead?->phone);
        $digits = preg_replace('/[^0-9]/', '', (string) $phone);
        if (strlen($digits) < 10 || strlen($digits) > 15) {
            return back()->withErrors(['whatsapp' => 'A valid customer WhatsApp number is required.']);
        }

        // Meta must be able to retrieve the PDF from the configured public HTTPS origin.
        $origin = rtrim((string) config('app.url'), '/');
        $url = parse_url($origin);
        $host = strtolower($url['host'] ?? '');
        $ip = filter_var($host, FILTER_VALIDATE_IP);
        $publicIp = $ip && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        if (($url['scheme'] ?? '') !== 'https' || ! $host || isset($url['user']) || isset($url['pass'])
            || isset($url['query']) || isset($url['fragment']) || $host === 'localhost'
            || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || ($ip && ! $publicIp)) {
            return back()->withErrors(['whatsapp' => 'Set the CRM public HTTPS URL before sending quotation PDFs.']);
        }
        $pdfUrl = $origin.route('public.quotation.pdf', ['token' => $quotation->acceptance_token], false);
        $message = $whatsapp->sendQuotationTemplate($companyId, $digits, $quotation->quotation_number, $pdfUrl, [
            'lead_id' => $quotation->lead_id,
            'customer_id' => $quotation->customer_id,
            'user_id' => Auth::id(),
        ]);
        if ($message->status !== 'sent') {
            return back()->withErrors(['whatsapp' => $message->error_message ?: 'WhatsApp could not be sent. Check channel settings.']);
        }

        $quotation->update(['sent_at' => $quotation->sent_at ?: now()]);

        return back()->with('success', 'WhatsApp accepted the quotation. Delivery will appear after the webhook callback.');
    }

    public function create(Request $request): Response
    {
        $this->ensurePermission('quotations', 'create');

        $user = Auth::user();
        $companyId = $user->company_id;
        $leadsQuery = Lead::where('company_id', $companyId);
        $this->permissionService->applyOwnerScope($leadsQuery, $user, 'leads', 'view', 'owner_id');
        $leads = $leadsQuery->get();

        $customersQuery = Customer::where('company_id', $companyId);
        $this->permissionService->applyOwnerScope($customersQuery, $user, 'customers', 'view', 'account_owner_id');
        $customers = $customersQuery->get();
        $products = Product::where('company_id', $companyId)->where('is_active', true)->with(['variants'])->get();
        $customizationOptions = CustomizationOption::where('company_id', $companyId)->get();

        // 8 Pillars Master Data Integration
        $taxSlabs = DB::table('masters_tax_slabs')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->get();

        $termsPresets = DB::table('masters_terms_presets')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->get();

        $bankAccounts = DB::table('masters_bank_accounts')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('is_primary', 'desc')
            ->get();

        $paymentModes = DB::table('masters_payment_modes')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->get();

        $dispatchMethods = DB::table('masters_dispatch_methods')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->get();

        $printPositions = DB::table('masters_print_positions')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $selectedLead = null;
        if ($request->filled('lead_id')) {
            $selectedLead = Lead::where('company_id', $companyId)->with('items')->find($request->input('lead_id'));
        }

        $selectedCustomerId = $request->filled('customer_id') ? (int) $request->input('customer_id') : null;

        return Inertia::render('Quotations/Create', [
            'leads' => $leads,
            'customers' => $customers,
            'products' => $products,
            'customizationOptions' => $customizationOptions,
            'initialLead' => $selectedLead,
            'initialCustomerId' => $selectedCustomerId,
            'taxSlabs' => $taxSlabs,
            'termsPresets' => $termsPresets,
            'bankAccounts' => $bankAccounts,
            'paymentModes' => $paymentModes,
            'dispatchMethods' => $dispatchMethods,
            'printPositions' => $printPositions,
        ]);
    }

    public function store(Request $request, QuotationService $quotationService)
    {
        $this->ensurePermission('quotations', 'create');

        $companyId = Auth::user()->company_id;

        $validated = $request->validate([
            'customer_id' => ['required_without:lead_id', 'nullable', Rule::exists('customers', 'id')->where('company_id', $companyId)],
            'lead_id' => ['required_without:customer_id', 'nullable', Rule::exists('leads', 'id')->where('company_id', $companyId)],
            'bank_account_id' => ['nullable', Rule::exists('masters_bank_accounts', 'id')->where('company_id', $companyId)],
            'payment_mode_id' => ['nullable', Rule::exists('masters_payment_modes', 'id')->where('company_id', $companyId)],
            'dispatch_method_id' => ['nullable', Rule::exists('masters_dispatch_methods', 'id')->where('company_id', $companyId)],
            'valid_until' => 'required|date',
            'terms_and_conditions' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => ['required', Rule::exists('products', 'id')->where('company_id', $companyId)],
            'items.*.variant_id' => ['nullable', Rule::exists('product_variants', 'id')->where('company_id', $companyId)],
            'items.*.customization_option_id' => ['nullable', Rule::exists('customization_options', 'id')->where('company_id', $companyId)],
            'items.*.print_position_id' => ['nullable', Rule::exists('masters_print_positions', 'id')->where('company_id', $companyId)],
            'items.*.print_position_name' => 'nullable|string|max:128',
            'items.*.product_name_snapshot' => 'required|string|max:191',
            'items.*.sku_snapshot' => 'required|string|max:64',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.customization_setup_cost' => 'nullable|numeric|min:0',
            'items.*.customization_unit_cost' => 'nullable|numeric|min:0',
            'items.*.hsn_code' => 'required|string|max:16',
            'items.*.gst_rate' => 'required|numeric|min:0|max:100',
        ]);

        $quotation = $quotationService->createQuotation($validated, $validated['items']);

        return redirect()->route('quotations.show', $quotation->id)->with('success', 'Quotation generated successfully!');
    }

    public function show($id): Response
    {
        $companyId = Auth::user()->company_id;
        $quotation = Quotation::where('company_id', $companyId)
            ->with(['items.product', 'items.printPosition', 'lead', 'customer', 'company:id,name', 'createdBy', 'bankAccount', 'paymentMode', 'dispatchMethod', 'revisions', 'order'])
            ->findOrFail($id);

        $this->ensureRecordScope('quotations', 'view', $quotation->created_by_id, $quotation->company_id);

        $bankAccount = $quotation->bankAccount
            ?: DB::table('masters_bank_accounts')
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->orderBy('is_primary', 'desc')
                ->first();

        $whatsappTemplates = DB::table('masters_whatsapp_templates')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->get();

        $emailTemplates = \App\Models\EmailTemplate::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $emailLogs = \App\Models\EmailLog::with('sender:id,name')
            ->where('quotation_id', $quotation->id)
            ->latest()
            ->get();

        $whatsappLogs = collect();
        if ($this->permissionService->hasPermission(Auth::user(), 'whatsapp', 'view')
            && $quotation->acceptance_token && preg_match('/^[a-zA-Z0-9_-]+$/D', $quotation->acceptance_token)) {
            $pdfPath = '/q/'.$quotation->acceptance_token.'/pdf';
            $whatsappLogs = WhatsappMessage::where('company_id', $companyId)
                ->where('message_type', 'template')
                ->whereRaw('substr(media_url, -length(?)) = ?', [$pdfPath, $pdfPath])
                ->latest()->limit(50)
                ->get(['id', 'phone_number', 'status', 'error_message', 'sent_at', 'delivered_at', 'read_at']);
        }

        return Inertia::render('Quotations/Show', [
            'quotation' => $quotation,
            'bankAccount' => $bankAccount,
            'whatsappTemplates' => $whatsappTemplates,
            'emailTemplates' => $emailTemplates,
            'emailLogs' => $emailLogs,
            'whatsappLogs' => $whatsappLogs,
        ]);
    }

    public function revision($id, QuotationService $quotationService)
    {
        $companyId = Auth::user()->company_id;
        $existingQuotation = Quotation::where('company_id', $companyId)->findOrFail($id);

        $this->ensureRecordScope('quotations', 'update', $existingQuotation->created_by_id, $existingQuotation->company_id);

        $newRevision = $quotationService->createRevision($existingQuotation);

        return redirect()->route('quotations.show', $newRevision->id)->with('success', 'New Quotation Revision '.$newRevision->version_number.' created successfully!');
    }

    public function downloadPdf($id, QuotationService $quotationService)
    {
        $companyId = Auth::user()->company_id;
        $quotation = Quotation::where('company_id', $companyId)->findOrFail($id);

        $this->ensureRecordScope('quotations', 'export', $quotation->created_by_id, $quotation->company_id);

        $pdf = $quotationService->generatePdf($quotation);
        $safeName = str_replace('/', '_', $quotation->quotation_number).'_v'.$quotation->version_number.'.pdf';

        return $pdf->download($safeName);
    }

    public function streamPdf($id, QuotationService $quotationService)
    {
        $companyId = Auth::user()->company_id;
        $quotation = Quotation::where('company_id', $companyId)->findOrFail($id);

        $this->ensureRecordScope('quotations', 'export', $quotation->created_by_id, $quotation->company_id);

        $pdf = $quotationService->generatePdf($quotation);
        $safeName = str_replace('/', '_', $quotation->quotation_number).'_v'.$quotation->version_number.'.pdf';

        return $pdf->stream($safeName);
    }

    public function approveDiscount($id, QuotationService $quotationService)
    {
        $this->ensureRoles(['super_admin', 'admin', 'sales_manager'], 'Only a manager or admin can approve quotation discounts.');
        $companyId = Auth::user()->company_id;
        $quotation = Quotation::where('company_id', $companyId)->findOrFail($id);
        $this->ensureRecordScope('quotations', 'update', $quotation->created_by_id, $quotation->company_id);

        $quotationService->approveDiscount($quotation, Auth::user());

        return back()->with('success', 'Quotation discount approved successfully!');
    }

    public function rejectDiscount(Request $request, $id, QuotationService $quotationService)
    {
        $this->ensureRoles(['super_admin', 'admin', 'sales_manager'], 'Only a manager or admin can reject quotation discounts.');
        $validated = $request->validate([
            'reason' => 'nullable|string|max:255',
        ]);

        $companyId = Auth::user()->company_id;
        $quotation = Quotation::where('company_id', $companyId)->findOrFail($id);
        $this->ensureRecordScope('quotations', 'update', $quotation->created_by_id, $quotation->company_id);

        $quotationService->rejectDiscount($quotation, Auth::user(), $validated['reason'] ?? null);

        return back()->with('success', 'Quotation discount rejected.');
    }
}
