<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MasterDataController extends Controller
{
    public function index(): Response
    {
        $companyId = Auth::user()->company_id;

        $leadSources = DB::table('masters_lead_sources')->where('company_id', $companyId)->orderBy('id')->get();
        $leadStatuses = DB::table('masters_lead_statuses')->where('company_id', $companyId)->orderBy('sort_order')->get();
        $lostReasons = DB::table('masters_lost_reasons')->where('company_id', $companyId)->orderBy('id')->get();
        $paymentModes = DB::table('masters_payment_modes')->where('company_id', $companyId)->orderBy('id')->get();
        $dispatchMethods = DB::table('masters_dispatch_methods')->where('company_id', $companyId)->orderBy('id')->get();
        $documentTypes = DB::table('masters_document_types')->where('company_id', $companyId)->orderBy('id')->get();

        return Inertia::render('Masters/Index', [
            'leadSources' => $leadSources,
            'leadStatuses' => $leadStatuses,
            'lostReasons' => $lostReasons,
            'paymentModes' => $paymentModes,
            'dispatchMethods' => $dispatchMethods,
            'documentTypes' => $documentTypes,
        ]);
    }

    // 1. Lead Sources
    public function storeSource(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:128',
            'is_active' => 'boolean',
        ]);

        DB::table('masters_lead_sources')->insert([
            'company_id' => Auth::user()->company_id,
            'name' => $validated['name'],
            'is_active' => $request->boolean('is_active', true),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Lead source created successfully!');
    }

    public function updateSource(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:128',
            'is_active' => 'boolean',
        ]);

        DB::table('masters_lead_sources')
            ->where('id', $id)
            ->where('company_id', Auth::user()->company_id)
            ->update([
                'name' => $validated['name'],
                'is_active' => $request->boolean('is_active', true),
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Lead source updated successfully!');
    }

    public function deleteSource($id)
    {
        $companyId = Auth::user()->company_id;
        $inUse = DB::table('leads')->where('company_id', $companyId)->where('source_id', $id)->exists();
        if ($inUse) {
            return back()->withErrors(['error' => 'Cannot delete this lead source because it is referenced by existing pipeline leads. You can deactivate it instead.']);
        }

        DB::table('masters_lead_sources')->where('id', $id)->where('company_id', $companyId)->delete();
        return back()->with('success', 'Lead source deleted successfully.');
    }

    // 2. Lead Statuses
    public function storeStatus(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:128',
            'sort_order' => 'required|integer|min:0',
            'is_won' => 'boolean',
            'is_lost' => 'boolean',
        ]);

        DB::table('masters_lead_statuses')->insert([
            'company_id' => Auth::user()->company_id,
            'name' => $validated['name'],
            'sort_order' => $validated['sort_order'],
            'is_won' => $request->boolean('is_won', false),
            'is_lost' => $request->boolean('is_lost', false),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Pipeline stage status created successfully!');
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:128',
            'sort_order' => 'required|integer|min:0',
            'is_won' => 'boolean',
            'is_lost' => 'boolean',
        ]);

        DB::table('masters_lead_statuses')
            ->where('id', $id)
            ->where('company_id', Auth::user()->company_id)
            ->update([
                'name' => $validated['name'],
                'sort_order' => $validated['sort_order'],
                'is_won' => $request->boolean('is_won', false),
                'is_lost' => $request->boolean('is_lost', false),
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Pipeline stage status updated successfully!');
    }

    public function deleteStatus($id)
    {
        $companyId = Auth::user()->company_id;
        $inUse = DB::table('leads')->where('company_id', $companyId)->where('status_id', $id)->exists();
        if ($inUse) {
            return back()->withErrors(['error' => 'Cannot delete this pipeline status stage because leads are currently assigned to it.']);
        }

        DB::table('masters_lead_statuses')->where('id', $id)->where('company_id', $companyId)->delete();
        return back()->with('success', 'Pipeline status deleted successfully.');
    }

    // 3. Lost Reasons
    public function storeLostReason(Request $request)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:191',
            'is_active' => 'boolean',
        ]);

        DB::table('masters_lost_reasons')->insert([
            'company_id' => Auth::user()->company_id,
            'reason' => $validated['reason'],
            'is_active' => $request->boolean('is_active', true),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Lost reason added successfully!');
    }

    public function updateLostReason(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:191',
            'is_active' => 'boolean',
        ]);

        DB::table('masters_lost_reasons')
            ->where('id', $id)
            ->where('company_id', Auth::user()->company_id)
            ->update([
                'reason' => $validated['reason'],
                'is_active' => $request->boolean('is_active', true),
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Lost reason updated successfully!');
    }

    public function deleteLostReason($id)
    {
        $companyId = Auth::user()->company_id;
        $inUse = DB::table('leads')->where('company_id', $companyId)->where('lost_reason_id', $id)->exists();
        if ($inUse) {
            return back()->withErrors(['error' => 'Cannot delete this lost reason because it is referenced by lost leads. Deactivate it instead.']);
        }

        DB::table('masters_lost_reasons')->where('id', $id)->where('company_id', $companyId)->delete();
        return back()->with('success', 'Lost reason deleted successfully.');
    }

    // 4. Payment Modes
    public function storePaymentMode(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:128',
            'is_active' => 'boolean',
        ]);

        DB::table('masters_payment_modes')->insert([
            'company_id' => Auth::user()->company_id,
            'name' => $validated['name'],
            'is_active' => $request->boolean('is_active', true),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Payment mode created successfully!');
    }

    public function updatePaymentMode(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:128',
            'is_active' => 'boolean',
        ]);

        DB::table('masters_payment_modes')
            ->where('id', $id)
            ->where('company_id', Auth::user()->company_id)
            ->update([
                'name' => $validated['name'],
                'is_active' => $request->boolean('is_active', true),
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Payment mode updated successfully!');
    }

    public function deletePaymentMode($id)
    {
        $companyId = Auth::user()->company_id;
        DB::table('masters_payment_modes')->where('id', $id)->where('company_id', $companyId)->delete();
        return back()->with('success', 'Payment mode deleted successfully.');
    }

    // 5. Dispatch Methods
    public function storeDispatchMethod(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:128',
            'is_active' => 'boolean',
        ]);

        DB::table('masters_dispatch_methods')->insert([
            'company_id' => Auth::user()->company_id,
            'name' => $validated['name'],
            'is_active' => $request->boolean('is_active', true),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Dispatch method created successfully!');
    }

    public function updateDispatchMethod(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:128',
            'is_active' => 'boolean',
        ]);

        DB::table('masters_dispatch_methods')
            ->where('id', $id)
            ->where('company_id', Auth::user()->company_id)
            ->update([
                'name' => $validated['name'],
                'is_active' => $request->boolean('is_active', true),
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Dispatch method updated successfully!');
    }

    public function deleteDispatchMethod($id)
    {
        $companyId = Auth::user()->company_id;
        DB::table('masters_dispatch_methods')->where('id', $id)->where('company_id', $companyId)->delete();
        return back()->with('success', 'Dispatch method deleted successfully.');
    }

    // 6. Document Types
    public function storeDocumentType(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:128',
            'is_active' => 'boolean',
        ]);

        DB::table('masters_document_types')->insert([
            'company_id' => Auth::user()->company_id,
            'name' => $validated['name'],
            'is_active' => $request->boolean('is_active', true),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Document type created successfully!');
    }

    public function updateDocumentType(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:128',
            'is_active' => 'boolean',
        ]);

        DB::table('masters_document_types')
            ->where('id', $id)
            ->where('company_id', Auth::user()->company_id)
            ->update([
                'name' => $validated['name'],
                'is_active' => $request->boolean('is_active', true),
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Document type updated successfully!');
    }

    public function deleteDocumentType($id)
    {
        $companyId = Auth::user()->company_id;
        DB::table('masters_document_types')->where('id', $id)->where('company_id', $companyId)->delete();
        return back()->with('success', 'Document type deleted successfully.');
    }
}
