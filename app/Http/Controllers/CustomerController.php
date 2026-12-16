<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\CustomerService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function __construct(
        protected CustomerService $customerService,
        protected PermissionService $permissionService
    ) {}

    public function index(Request $request): Response
    {
        $this->ensurePermission('customers', 'view');

        $user = Auth::user();
        $companyId = $user->company_id;
        $customersQuery = Customer::where('company_id', $companyId)
            ->with(['contacts', 'accountOwner'])
            ->withCount(['quotations', 'leads']);

        $this->permissionService->applyOwnerScope($customersQuery, $user, 'customers', 'view', 'account_owner_id');
        $customers = $customersQuery->latest()->get();

        return Inertia::render('Customers/Index', ['customers' => $customers]);
    }

    public function store(Request $request)
    {
        $this->ensurePermission('customers', 'create');

        $validated = $request->validate([
            'company_name' => 'required|string|max:191',
            'contact_person' => 'required|string|max:191',
            'phone' => 'required|string|max:32',
            'email' => 'nullable|email|max:191',
            'gstin' => 'nullable|string|max:15',
            'pan_number' => 'nullable|string|max:10',
            'state_code' => 'nullable|string|max:2',
            'city' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:10',
            'billing_address' => 'nullable|string',
            'shipping_address' => 'nullable|string',
        ]);

        $customer = $this->customerService->createCustomer($validated);

        return back()->with('success', "Customer {$customer->customer_code} created successfully!");
    }

    public function merge(Request $request, Customer $customer)
    {
        $this->ensureRecordScope('customers', 'update', $customer->account_owner_id, $customer->company_id);

        $validated = $request->validate([
            'secondary_customer_id' => [
                'required',
                'integer',
                \Illuminate\Validation\Rule::notIn([$customer->id]),
                \Illuminate\Validation\Rule::exists('customers', 'id')->where('company_id', Auth::user()->company_id),
            ],
        ]);

        $secondaryCustomer = Customer::where('company_id', Auth::user()->company_id)->findOrFail($validated['secondary_customer_id']);

        $this->customerService->mergeCustomers($customer, $secondaryCustomer);

        return back()->with('success', "Customer account {$secondaryCustomer->customer_code} merged into {$customer->customer_code} successfully!");
    }

    public function show(Customer $customer): Response
    {
        $this->ensureRecordScope('customers', 'view', $customer->account_owner_id, $customer->company_id);

        $customer->load([
            'contacts',
            'accountOwner',
            'leads' => fn ($q) => $q->with('status')->latest(),
            'quotations' => fn ($q) => $q->latest(),
            'orders' => fn ($q) => $q->latest(),
            'documents.uploadedBy',
            'emailLogs.sender',
            'whatsappMessages',
        ]);

        $companyId = Auth::user()->company_id;

        return Inertia::render('Customers/Show', [
            'customer' => $customer,
            'emailTemplates' => \App\Models\EmailTemplate::where('company_id', $companyId)->where('is_active', true)->orderBy('name')->get(),
            'whatsappTemplates' => \Illuminate\Support\Facades\DB::table('masters_whatsapp_templates')->where('company_id', $companyId)->where('is_active', true)->orderBy('id')->get(),
            'waConfigured' => app(\App\Services\WhatsappCloudService::class)->isConfigured((int) $companyId),
        ]);
    }

    public function storeDocument(Request $request, Customer $customer)
    {
        $this->ensureRecordScope('customers', 'update', $customer->account_owner_id, $customer->company_id);

        $validated = $request->validate([
            'document_type' => ['required', 'string', 'max:64'],
            'title' => ['required', 'string', 'max:191'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:10240'],
        ]);

        $file = $request->file('file');
        $path = $file->store("customers/{$customer->id}/documents", 'public');

        \App\Models\CustomerDocument::create([
            'company_id' => $customer->company_id,
            'customer_id' => $customer->id,
            'uploaded_by_id' => Auth::id(),
            'document_type' => $validated['document_type'],
            'title' => $validated['title'],
            'file_path' => $path,
            'file_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'file_type' => mb_substr((string) $file->getClientOriginalExtension(), 0, 32),
            'file_size' => $file->getSize(),
        ]);

        return back()->with('success', 'Customer document uploaded successfully!');
    }

    public function destroyDocument(Customer $customer, \App\Models\CustomerDocument $document)
    {
        $this->ensureRecordScope('customers', 'update', $customer->account_owner_id, $customer->company_id);
        if ($document->customer_id !== $customer->id) {
            abort(403, 'Unauthorized access.');
        }

        \Illuminate\Support\Facades\Storage::disk('public')->delete($document->file_path);
        $document->delete();

        return back()->with('success', 'Document deleted.');
    }
}
