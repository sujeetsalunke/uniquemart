<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function index(): Response
    {
        $company = Company::find(Auth::user()->company_id);
        $settings = Setting::where('company_id', Auth::user()->company_id)->pluck('value', 'key');

        return Inertia::render('Settings/Company', [
            'company' => $company,
            'settings' => $settings,
        ]);
    }

    public function update(Request $request)
    {
        $companyId = Auth::user()->company_id;

        if ($request->has('company_name') || $request->has('gstin')) {
            $company = Company::find($companyId);
            if ($company) {
                if ($request->filled('company_name')) {
                    $company->name = $request->input('company_name');
                }
                if ($request->filled('gstin')) {
                    $company->gstin = $request->input('gstin');
                }
                $company->save();
            }
        }

        foreach ($request->except(['_token', 'company_name', 'gstin']) as $key => $value) {
            Setting::updateOrCreate(
                ['company_id' => $companyId, 'group' => 'general', 'key' => $key],
                ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value]
            );
        }

        return back()->with('success', 'System settings saved successfully!');
    }
}
