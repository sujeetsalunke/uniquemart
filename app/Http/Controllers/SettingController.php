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
        $settings = Setting::where('company_id', Auth::user()->company_id)->pluck('setting_value', 'setting_key');

        return Inertia::render('Settings/Company', [
            'company' => $company,
            'settings' => $settings,
        ]);
    }

    public function update(Request $request)
    {
        $companyId = Auth::user()->company_id;

        foreach ($request->except(['_token']) as $key => $value) {
            Setting::updateOrCreate(
                ['company_id' => $companyId, 'setting_key' => $key],
                ['setting_value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value]
            );
        }

        return back()->with('success', 'System settings saved successfully!');
    }
}
