<?php

namespace App\Http\Controllers;

use App\Models\Quotation;
use App\Services\EmailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class EmailController extends Controller
{
    public function send(Request $request, EmailService $emailService)
    {
        $this->ensurePermission('email', 'create');

        $companyId = Auth::user()->company_id;
        $validated = $request->validate([
            'to_email' => ['required', 'email', 'max:191'],
            'cc_email' => ['nullable', 'email', 'max:191'],
            'subject' => ['required', 'string', 'max:255'],
            'body_html' => ['required', 'string'],
            'lead_id' => ['nullable', 'integer', Rule::exists('leads', 'id')->where('company_id', $companyId)],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->where('company_id', $companyId)],
            'quotation_id' => ['nullable', 'integer', Rule::exists('quotations', 'id')->where('company_id', $companyId)],
            'order_id' => ['nullable', 'integer', Rule::exists('orders', 'id')->where('company_id', $companyId)],
            'template_id' => ['nullable', 'integer', Rule::exists('masters_email_templates', 'id')->where('company_id', $companyId)],
            'attach_quotation_pdf' => ['sometimes', 'boolean'],
            'attach_catalog_pdf' => ['sometimes', 'boolean'],
        ]);

        if (! empty($validated['lead_id'])) {
            $lead = \App\Models\Lead::where('company_id', $companyId)->findOrFail($validated['lead_id']);
            $this->ensureRecordScope('leads', 'update', $lead->owner_id, $lead->company_id);
        }

        if (! empty($validated['customer_id'])) {
            $customer = \App\Models\Customer::where('company_id', $companyId)->findOrFail($validated['customer_id']);
            $this->ensureRecordScope('customers', 'update', $customer->account_owner_id, $customer->company_id);
        }

        if (! empty($validated['quotation_id'])) {
            $quotation = Quotation::where('company_id', $companyId)->findOrFail($validated['quotation_id']);
            $this->ensureRecordScope('quotations', 'view', $quotation->created_by_id, $quotation->company_id);
            if (! $quotation->canBeSharedWithCustomer()) {
                return back()->withErrors(['quotation_id' => 'Approve the quotation and check its validity before sharing.']);
            }
        }

        if (! empty($validated['order_id'])) {
            $order = \App\Models\Order::where('company_id', $companyId)->findOrFail($validated['order_id']);
            $this->ensureRecordScope('orders', 'view', [$order->created_by_id, $order->assigned_to_id], $order->company_id);
        }

        $log = $emailService->sendEmail(array_merge($validated, [
            'company_id' => $companyId,
            'sent_by' => Auth::id(),
        ]));

        if ($log->status === 'failed') {
            return back()->with('error', 'Email failed to send: ' . ($log->error_message ?: 'Check SMTP settings.'));
        }

        // Mark quotation sent_at timestamp if emailed
        if (! empty($validated['quotation_id'])) {
            Quotation::where('company_id', $companyId)
                ->where('id', $validated['quotation_id'])
                ->whereNull('sent_at')
                ->update(['sent_at' => now()]);
        }

        return back()->with('success', "Email sent to {$validated['to_email']} successfully!");
    }
}
