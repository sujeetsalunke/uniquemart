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

        $leadSources = DB::table('masters_lead_sources')->where('company_id', $companyId)->get();
        $leadStatuses = DB::table('masters_lead_statuses')->where('company_id', $companyId)->get();
        $lostReasons = DB::table('masters_lost_reasons')->where('company_id', $companyId)->get();
        $paymentModes = DB::table('masters_payment_modes')->where('company_id', $companyId)->get();
        $dispatchMethods = DB::table('masters_dispatch_methods')->where('company_id', $companyId)->get();
        $documentTypes = DB::table('masters_document_types')->where('company_id', $companyId)->get();

        return Inertia::render('Masters/Index', [
            'leadSources' => $leadSources,
            'leadStatuses' => $leadStatuses,
            'lostReasons' => $lostReasons,
            'paymentModes' => $paymentModes,
            'dispatchMethods' => $dispatchMethods,
            'documentTypes' => $documentTypes,
        ]);
    }

    public function storeSource(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:128',
        ]);

        DB::table('masters_lead_sources')->insert([
            'company_id' => Auth::user()->company_id,
            'name' => $validated['name'],
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Lead source added successfully!');
    }
}
