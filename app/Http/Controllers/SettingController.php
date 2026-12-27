<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Setting;
use App\Services\EmailService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function index(): Response
    {
        $this->ensurePermission('settings', 'view');
        $companyId = Auth::user()->company_id;
        $company = Company::find($companyId);
        $rawSettings = Setting::where('company_id', $companyId)->pluck('value', 'key');
        $bankAccounts = DB::table('masters_bank_accounts')->where('company_id', $companyId)->get();
        $termsPresets = DB::table('masters_terms_presets')->where('company_id', $companyId)->get();

        // Mask encrypted channel secrets so raw tokens/passwords are never sent to Vue props
        $settings = $rawSettings->toArray();
        $settings['has_smtp_password'] = ! empty($settings['smtp_password']);
        $settings['has_wa_access_token'] = ! empty($settings['wa_access_token']);
        $settings['has_wa_app_secret'] = ! empty($settings['wa_app_secret']);
        unset($settings['smtp_password'], $settings['wa_access_token'], $settings['wa_app_secret']);
        $canEditSmtp = app(PermissionService::class)->getScope(Auth::user(), 'settings', 'update') === 'company'
            && app(PermissionService::class)->getScope(Auth::user(), 'email_smtp', 'update') === 'company';
        if (! $canEditSmtp) {
            $settings = array_filter($settings, fn ($key) => ! str_starts_with($key, 'smtp_') && $key !== 'has_smtp_password', ARRAY_FILTER_USE_KEY);
        }

        return Inertia::render('Settings/Company', [
            'company' => $company,
            'settings' => $settings,
            'bankAccounts' => $bankAccounts,
            'termsPresets' => $termsPresets,
            'webhookUrl' => url('/webhooks/whatsapp'),
            'canEditSmtp' => $canEditSmtp,
        ]);
    }

    public function update(Request $request)
    {
        $this->ensurePermission('settings', 'update');
        if (collect(array_keys($request->all()))->contains(fn ($key) => str_starts_with($key, 'smtp_'))) {
            $this->ensureSmtpPermission();
        }
        $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:191'],
            'trade_name' => ['sometimes', 'nullable', 'string', 'max:191'],
            'email' => ['sometimes', 'nullable', 'email', 'max:191'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'website' => ['sometimes', 'nullable', 'string', 'max:191'],
            'gstin' => ['sometimes', 'nullable', 'string', 'max:15'],
            'pan_number' => ['sometimes', 'nullable', 'string', 'max:10'],
            'state_code' => ['sometimes', 'nullable', 'string', 'max:2'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'pincode' => ['sometimes', 'nullable', 'string', 'max:10'],
            'authorized_signatory_name' => ['sometimes', 'nullable', 'string', 'max:191'],
            'bank_name' => ['sometimes', 'nullable', 'string', 'max:128'],
            'bank_account_no' => ['sometimes', 'nullable', 'string', 'max:64'],
            'bank_ifsc' => ['sometimes', 'nullable', 'string', 'max:16'],
            'bank_branch' => ['sometimes', 'nullable', 'string', 'max:128'],
            'upi_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'msme_registration_no' => ['sometimes', 'nullable', 'string', 'max:32'],
            'quote_validity_days' => ['sometimes', 'integer', 'min:1', 'max:365'],
            'default_payment_terms' => ['sometimes', 'nullable', 'string', 'max:500'],
            'default_terms_and_conditions' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'round_off_totals' => ['sometimes', 'boolean'],
            'lead_sla_hours' => ['sometimes', 'integer', 'min:1', 'max:72'],
            'telecaller_shared_leads_visibility' => ['sometimes', 'boolean'],
            'auto_assign_leads_round_robin' => ['sometimes', 'boolean'],
            'auto_send_lead_welcome' => ['sometimes', 'boolean'],
            'auto_followup_escalations' => ['sometimes', 'boolean'],
            'auto_quotation_followups' => ['sometimes', 'boolean'],
            'auto_90d_reorder_reminders' => ['sometimes', 'boolean'],
            'show_website_prices' => ['sometimes', 'boolean'],
            // Email SMTP Channel
            'smtp_enabled' => ['sometimes', 'boolean'],
            'smtp_host' => ['sometimes', 'nullable', 'string', 'max:191'],
            'smtp_port' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:65535'],
            'smtp_encryption' => ['sometimes', 'nullable', 'in:tls,ssl,none'],
            'smtp_username' => ['sometimes', 'nullable', 'string', 'max:191'],
            'smtp_password' => ['sometimes', 'nullable', 'string', 'max:255'],
            'smtp_from_address' => ['sometimes', 'nullable', 'email', 'max:191'],
            'smtp_from_name' => ['sometimes', 'nullable', 'string', 'max:191'],
            // WhatsApp Cloud API Channel
            'wa_enabled' => ['sometimes', 'boolean'],
            'wa_phone_number_id' => ['sometimes', 'nullable', 'string', 'max:128'],
            'wa_business_account_id' => ['sometimes', 'nullable', 'string', 'max:128'],
            'wa_access_token' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'wa_webhook_verify_token' => ['sometimes', 'nullable', 'string', 'max:128'],
            'wa_app_secret' => ['sometimes', 'nullable', 'string', 'max:255'],
            'wa_quote_template_name' => ['sometimes', 'nullable', 'string', 'max:128', 'regex:/^[a-z0-9_]+$/'],
            'wa_quote_template_language' => ['sometimes', 'nullable', 'string', 'max:16', 'regex:/^[a-z]{2,3}(_[A-Z]{2})?$/'],
            'theme_preset' => ['sometimes', 'nullable', 'string', 'max:64'],
            'theme_primary_color' => ['sometimes', 'nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'theme_secondary_color' => ['sometimes', 'nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'theme_accent_color' => ['sometimes', 'nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'theme_success_color' => ['sometimes', 'nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'theme_warning_color' => ['sometimes', 'nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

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
            'auto_assign_leads_round_robin',
            'auto_send_lead_welcome',
            'auto_followup_escalations',
            'auto_quotation_followups',
            'auto_90d_reorder_reminders',
            'smtp_enabled',
            'smtp_host',
            'smtp_port',
            'smtp_encryption',
            'smtp_username',
            'smtp_from_address',
            'smtp_from_name',
            'wa_enabled',
            'wa_phone_number_id',
            'wa_business_account_id',
            'wa_webhook_verify_token',
            'wa_quote_template_name',
            'wa_quote_template_language',
            'theme_preset',
            'theme_primary_color',
            'theme_secondary_color',
            'theme_accent_color',
            'theme_success_color',
            'theme_warning_color',
            'show_website_prices',
        ];

        foreach ($settingKeys as $key) {
            if ($request->has($key)) {
                $val = $request->input($key);
                $group = str_starts_with($key, 'theme_')
                    ? 'theme'
                    : (str_starts_with($key, 'smtp_')
                        ? 'email'
                        : (str_starts_with($key, 'wa_') ? 'whatsapp' : 'general'));
                Setting::updateOrCreate(
                    ['company_id' => $companyId, 'key' => $key],
                    [
                        'group' => $group,
                        'value' => is_bool($val) ? ($val ? '1' : '0') : (string) $val
                    ]
                );
            }
        }

        // Encrypted secrets: only overwrite if non-empty value provided
        $secretKeys = [
            'smtp_password' => 'email',
            'wa_access_token' => 'whatsapp',
            'wa_app_secret' => 'whatsapp',
        ];
        foreach ($secretKeys as $secretKey => $group) {
            if ($request->filled($secretKey)) {
                Setting::updateOrCreate(
                    ['company_id' => $companyId, 'key' => $secretKey],
                    [
                        'group' => $group,
                        'value' => Crypt::encryptString((string) $request->input($secretKey)),
                    ]
                );
            }
        }

        return back()->with('success', 'Company profile, channels, automation, and workflow settings saved successfully!');
    }

    public function testEmail(Request $request, EmailService $emailService)
    {
        $this->ensureSmtpPermission();
        abort_unless(app(PermissionService::class)->hasPermission(Auth::user(), 'email', 'create'), 403);
        $validated = $request->validate([
            'test_email' => ['required', 'email', 'max:191'],
        ]);

        try {
            $emailService->sendTestEmail(Auth::user()->company_id, $validated['test_email']);
            return back()->with('success', "Test email sent to {$validated['test_email']}!");
        } catch (\Throwable $e) {
            return back()->with('error', EmailService::safeFailureMessage($e));
        }
    }

    public function checkEmail(EmailService $emailService)
    {
        $this->ensureSmtpPermission();
        try {
            $emailService->checkSmtpConnection((int) Auth::user()->company_id);
            return back()->with('success', 'SMTP connection and authentication succeeded. No email was sent.');
        } catch (\Throwable $e) {
            return back()->with('error', EmailService::safeFailureMessage($e));
        }
    }

    private function ensureSmtpPermission(): void
    {
        $permissions = app(PermissionService::class);
        abort_unless($permissions->getScope(Auth::user(), 'settings', 'update') === 'company'
            && $permissions->getScope(Auth::user(), 'email_smtp', 'update') === 'company', 403);
    }
}

