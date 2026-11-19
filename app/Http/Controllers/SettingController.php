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
        $companyId = Auth::user()->company_id;
        $company = Company::find($companyId);
        $settings = Setting::where('company_id', $companyId)->pluck('value', 'key');

        return Inertia::render('Settings/Company', [
            'company' => $company,
            'settings' => $settings,
        ]);
    }

    public function update(Request $request)
    {
        $companyId = Auth::user()->company_id;
        $company = Company::findOrFail($companyId);

        // Update Native Company Entity Attributes
        $companyFields = [
            'name', 'trade_name', 'email', 'phone', 'website',
            'gstin', 'pan_number', 'state_code', 'address', 'city', 'pincode',
            'authorized_signatory_name', 'bank_name', 'bank_account_no',
            'bank_ifsc', 'bank_branch', 'upi_id', 'msme_registration_no'
        ];

        foreach ($companyFields as $field) {
            if ($request->has($field)) {
                $company->{$field} = $request->input($field);
            }
        }
        $company->save();

        // Update Key-Value Workflow & Commercial Settings
        $settingKeys = [
            'quote_validity_days',
            'default_payment_terms',
            'default_terms_and_conditions',
            'round_off_totals',
            'lead_sla_hours',
            'telecaller_shared_leads_visibility',
            'auto_assign_leads_round_robin'
        ];

        foreach ($settingKeys as $key) {
            if ($request->has($key)) {
                $val = $request->input($key);
                Setting::updateOrCreate(
                    ['company_id' => $companyId, 'key' => $key],
                    [
                        'group' => 'general',
                        'value' => is_bool($val) ? ($val ? '1' : '0') : (string) $val
                    ]
                );
            }
        }

        return back()->with('success', 'Company profile, banking, and workflow settings saved successfully!');
    }
}

