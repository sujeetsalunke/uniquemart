<?php

namespace App\Http\Controllers;

use App\Models\Quotation;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Services\EmailCenterDispatchService;
use App\Services\EmailCenterTemplateService;
use App\Services\EmailCenterManualService;
use App\Services\EmailService;
use App\Services\EmailTemplateRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class EmailController extends Controller
{
    public function centerTemplates(Request $request, EmailCenterManualService $service)
    {
        $this->ensurePermission('email', 'create');
        $company = (int) Auth::user()->company_id;
        $refs = $request->validate([
            'lead_id' => ['nullable', 'integer', Rule::exists('leads', 'id')->where('company_id', $company)],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->where('company_id', $company)],
            'order_id' => ['nullable', 'integer', Rule::exists('orders', 'id')->where('company_id', $company)],
        ]);

        return response()->json(['templates' => $service->compose($company, (int) Auth::id(), $refs)]);
    }

    public function quotationTemplate(int $quotation, EmailCenterTemplateService $templates, EmailTemplateRegistry $registry)
    {
        $this->ensurePermission('email', 'create');
        $companyId = (int) Auth::user()->company_id;
        $quote = Quotation::where('company_id', $companyId)->findOrFail($quotation);
        $this->ensureRecordScope('quotations', 'view', $quote->created_by_id, $companyId);
        abort_unless($quote->canBeSharedWithCustomer(), 403);
        $version = $templates->published($companyId, 'quotation_pdf');
        if (! $version) {
            return response()->json(['template' => null]);
        }
        $customer = $quote->customer_id ? Customer::where('company_id', $companyId)->find($quote->customer_id) : null;
        $lead = $quote->lead_id ? Lead::where('company_id', $companyId)->find($quote->lead_id) : null;
        $company = Company::findOrFail($companyId);
        $rendered = $registry->render('quotation_pdf', $version->subject, $version->body_html, [
            'customer_name' => $lead?->contact_name ?: $customer?->contact_person ?: $customer?->company_name ?: 'Customer',
            'company_name' => $company->name,
            'quotation_number' => $quote->quotation_number,
            'amount' => '₹ '.number_format((float) $quote->total_amount, 2),
        ]);

        return response()->json(['template' => [
            'version_id' => $version->id, 'subject' => $rendered['subject'], 'body_html' => $rendered['body_html'],
        ]]);
    }

    public function send(Request $request, EmailService $emailService, EmailCenterDispatchService $dispatchService, EmailCenterManualService $manualService)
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
            'email_center_version_id' => ['nullable', 'integer', Rule::exists('email_center_versions', 'id')->where('company_id', $companyId)],
            'request_id' => ['nullable', 'required_with:email_center_version_id', 'uuid'],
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
            $body = html_entity_decode($validated['body_html'].' '.$validated['subject'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (str_contains($body, '{{public_quote_url}}') || preg_match('~/q/[a-zA-Z0-9_-]+~i', $body)) {
                return back()->withErrors(['quotation_id' => 'Remove the public quotation link. Send the quotation as a PDF attachment.']);
            }
            $validated['attach_quotation_pdf'] = true;
        } elseif (! empty($validated['attach_quotation_pdf'])) {
            return back()->withErrors(['quotation_id' => 'Select a quotation to attach its PDF.']);
        }

        if (! empty($validated['order_id'])) {
            $order = \App\Models\Order::where('company_id', $companyId)->findOrFail($validated['order_id']);
            $this->ensureRecordScope('orders', 'view', [$order->created_by_id, $order->assigned_to_id], $order->company_id);
        }

        if (! empty($validated['email_center_version_id'])) {
            if (strlen($validated['body_html']) > 20000) {
                return back()->withErrors(['send' => 'The published email message is too long.']);
            }
            try {
                $dispatch = (empty($validated['quotation_id'])
                    ? $manualService->enqueue((int) $companyId, (int) Auth::id(), (int) $validated['email_center_version_id'], $validated['request_id'], $validated)
                    : $dispatchService->enqueueQuotation((int) $companyId, (int) Auth::id(), (int) $validated['email_center_version_id'], $validated['request_id'], $validated))->fresh();
            } catch (InvalidArgumentException $e) {
                return back()->withErrors(['send' => $e->getMessage()]);
            }
            if (in_array($dispatch->state, ['failed', 'suppressed', 'ambiguous'], true) || $dispatch->error_code === 'queue_unavailable') {
                return back()->withErrors(['send' => "Dispatch #{$dispatch->id} needs review in Email Center history."]);
            }

            return back()->with('success', $dispatch->state === 'accepted'
                ? "Email accepted by SMTP (dispatch #{$dispatch->id})."
                : "Email queued (dispatch #{$dispatch->id}).");
        }

        $log = $emailService->sendEmail(array_merge($validated, [
            'company_id' => $companyId,
            'sent_by' => Auth::id(),
        ]));

        if ($log->status === 'failed') {
            return back()->withErrors(['send' => $log->error_message ?: 'Email failed to send. Check SMTP settings.']);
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
