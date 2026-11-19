<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function __construct(protected CustomerService $customerService) {}

    public function index(Request $request): Response
    {
        $companyId = Auth::user()->company_id;
        $customers = Customer::where('company_id', $companyId)
            ->with(['contacts', 'accountOwner'])
            ->withCount(['quotations', 'leads'])
            ->latest()
            ->get();

        return Inertia::render('Customers/Index', ['customers' => $customers]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:191',
            'contact_person' => 'required|string|max:191',
            'phone' => 'required|string|max:32',
            'email' => 'nullable|email|max:191',
            'gstin' => 'nullable|string|max:15',
            'pan_number' => 'nullable|string|max:10',
            'state_code' => 'nullable|string|max:4',
            'city' => 'nullable|string|max:128',
            'pincode' => 'nullable|string|max:10',
            'billing_address' => 'nullable|string',
            'shipping_address' => 'nullable|string',
        ]);

        $customer = $this->customerService->createCustomer($validated);

        return back()->with('success', "Customer {$customer->customer_code} created successfully!");
    }

    public function merge(Request $request, Customer $customer)
    {
        if ($customer->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized company access.');
        }

        $validated = $request->validate([
            'secondary_customer_id' => 'required|integer|different:id',
        ]);

        $secondaryCustomer = Customer::where('company_id', Auth::user()->company_id)->findOrFail($validated['secondary_customer_id']);

        $this->customerService->mergeCustomers($customer, $secondaryCustomer);

        return back()->with('success', "Customer account {$secondaryCustomer->customer_code} merged into {$customer->customer_code} successfully!");
    }
}
