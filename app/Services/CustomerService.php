<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Lead;
use App\Models\Quotation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CustomerService
{
    public function __construct(
        protected SequenceService $sequenceService
    ) {}

    /**
     * Create a new Customer account manually with primary contact creation.
     */
    public function createCustomer(array $data): Customer
    {
        return DB::transaction(function () use ($data) {
            $companyId = Auth::user()?->company_id ?? $data['company_id'];
            $code = $this->sequenceService->generate($companyId, 'CUST');

            $customer = Customer::create(array_merge($data, [
                'company_id' => $companyId,
                'customer_code' => $code,
                'account_owner_id' => $data['account_owner_id'] ?? Auth::id(),
            ]));

            if (! empty($data['contact_person']) || ! empty($data['phone'])) {
                CustomerContact::create([
                    'company_id' => $companyId,
                    'customer_id' => $customer->id,
                    'name' => $data['contact_person'] ?? $customer->company_name,
                    'phone' => $data['phone'] ?? '',
                    'email' => $data['email'] ?? null,
                    'is_primary' => true,
                ]);
            }

            return $customer;
        });
    }

    /**
     * Merge Duplicate Customer into Primary Customer (re-linking leads, contacts, and quotations).
     */
    public function mergeCustomers(Customer $primaryCustomer, Customer $secondaryCustomer): void
    {
        DB::transaction(function () use ($primaryCustomer, $secondaryCustomer) {
            // Re-link historical leads, contacts, quotations, and orders to primary customer
            Lead::where('customer_id', $secondaryCustomer->id)->update(['customer_id' => $primaryCustomer->id]);
            CustomerContact::where('customer_id', $secondaryCustomer->id)->update(['customer_id' => $primaryCustomer->id]);
            Quotation::where('customer_id', $secondaryCustomer->id)->update(['customer_id' => $primaryCustomer->id]);
            \App\Models\Order::where('customer_id', $secondaryCustomer->id)->update(['customer_id' => $primaryCustomer->id]);

            // Mark secondary customer as merged into primary
            $secondaryCustomer->update([
                'status' => 'merged',
                'merged_into_customer_id' => $primaryCustomer->id,
            ]);
        });
    }
}
