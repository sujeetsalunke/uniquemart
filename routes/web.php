<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomizationOptionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FollowupController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadImportController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\OrderArtworkController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderDispatchController;
use App\Http\Controllers\OrderPaymentController;
use App\Http\Controllers\OrderProductionController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicQuotationController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\Team\RoleController;
use App\Http\Controllers\Team\UserController;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadFollowup;
use App\Models\Quotation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/email/unsubscribe/{company}/{hash}', [\App\Http\Controllers\EmailUnsubscribeController::class, 'show'])
    ->whereNumber('company')->where('hash', '[a-f0-9]{64}')->middleware(['signed:relative', 'throttle:30,1'])->name('email.unsubscribe');
Route::post('/email/unsubscribe/{company}/{hash}', [\App\Http\Controllers\EmailUnsubscribeController::class, 'confirm'])
    ->whereNumber('company')->where('hash', '[a-f0-9]{64}')->middleware(['signed:relative', 'throttle:30,1']);
Route::get('/email/consent/{company}/{hash}', [\App\Http\Controllers\EmailUnsubscribeController::class, 'showOptIn'])
    ->whereNumber('company')->where('hash', '[a-f0-9]{64}')->middleware(['signed:relative', 'throttle:30,1'])->name('email.consent.confirm');
Route::post('/email/consent/{company}/{hash}', [\App\Http\Controllers\EmailUnsubscribeController::class, 'confirmOptIn'])
    ->whereNumber('company')->where('hash', '[a-f0-9]{64}')->middleware(['signed:relative', 'throttle:30,1']);

if (app()->environment('local')) {
    Route::get('/dev/login-as-admin', function () {
        Auth::login(\App\Models\User::first());
        return redirect('/dashboard');
    });
}

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', function () {
        return Inertia::render('Auth/Login');
    })->name('login');

    Route::post('/login', function (Request $request) {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            if (Auth::user()->status !== 'active') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Your account has been deactivated. Please contact your administrator.',
                ]);
            }

            $request->session()->regenerate();

            return redirect()->intended('/dashboard');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ]);
    })->middleware('throttle:login');

    Route::get('/forgot-password', function () {
        return Inertia::render('Auth/ForgotPassword');
    })->name('password.request');

    Route::post('/forgot-password', function (Request $request) {
        $request->validate(['email' => ['required', 'email']]);
        try {
            $status = \Illuminate\Support\Facades\Password::sendResetLink($request->only('email'));

            return $status === \Illuminate\Support\Facades\Password::RESET_LINK_SENT
                ? back()->with('status', __($status))
                : back()->withErrors(['email' => __($status)]);
        } catch (\Throwable $e) {
            return back()->withErrors(['email' => 'Unable to send reset email right now. Please contact your administrator or check SMTP settings.']);
        }
    })->name('password.email');

    Route::get('/reset-password/{token}', function (Request $request, string $token) {
        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    })->name('password.reset');

    Route::post('/reset-password', function (Request $request) {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $status = \Illuminate\Support\Facades\Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => \Illuminate\Support\Facades\Hash::make($password),
                    'remember_token' => \Illuminate\Support\Str::random(60),
                ])->save();
            }
        );

        return $status === \Illuminate\Support\Facades\Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    })->name('password.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    })->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Profile & Password Security
    Route::get('/profile/security', [ProfileController::class, 'security'])->name('profile.security');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Phase 1 Sales Pipeline
    Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
    Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
    Route::get('/leads/export', [LeadController::class, 'export'])->name('leads.export');
    Route::get('/leads/import/template', [LeadImportController::class, 'template'])->name('leads.import.template');
    Route::post('/leads/import/preview', [LeadImportController::class, 'preview'])->name('leads.import.preview');
    Route::post('/leads/import', [LeadImportController::class, 'store'])->name('leads.import.store');
    Route::get('/leads/{lead}', [LeadController::class, 'show'])->name('leads.show');
    Route::put('/leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
    Route::delete('/leads/{lead}', [LeadController::class, 'destroy'])->name('leads.destroy');
    Route::post('/leads/{lead}/status', [LeadController::class, 'updateStatus'])->name('leads.status');
    Route::post('/leads/{lead}/transfer', [LeadController::class, 'transfer'])->name('leads.transfer');
    Route::post('/leads/{lead}/attachments', [LeadController::class, 'storeAttachment'])->name('leads.attachments.store');
    Route::delete('/leads/{lead}/attachments/{attachment}', [LeadController::class, 'destroyAttachment'])->name('leads.attachments.destroy');
    Route::post('/leads/{lead}/followup', [LeadController::class, 'storeFollowup'])->name('leads.followup');
    Route::post('/leads/{lead}/notes', [LeadController::class, 'storeNote'])->name('leads.notes.store');
    Route::post('/leads/{lead}/merge', [LeadController::class, 'merge'])->name('leads.merge');
    Route::post('/leads/{lead}/convert', [LeadController::class, 'convertToCustomer'])->name('leads.convert');

    Route::get('/followups', [FollowupController::class, 'index'])->name('followups.index');
    Route::post('/followups/{followup}/complete', [FollowupController::class, 'complete'])->name('followups.complete');

    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::post('/customers/{customer}/merge', [CustomerController::class, 'merge'])->name('customers.merge');
    Route::post('/customers/{customer}/documents', [CustomerController::class, 'storeDocument'])->name('customers.documents.store');
    Route::delete('/customers/{customer}/documents/{document}', [CustomerController::class, 'destroyDocument'])->name('customers.documents.destroy');

    // Team Administration
    Route::get('/team/users', [UserController::class, 'index'])->name('team.users.index');
    Route::post('/team/users', [UserController::class, 'store'])->name('team.users.store');
    Route::put('/team/users/{id}', [UserController::class, 'update'])->name('team.users.update');
    Route::post('/team/users/{id}/toggle-status', [UserController::class, 'toggleStatus'])->name('team.users.toggle-status');
    Route::post('/team/users/{id}/reset-password', [UserController::class, 'resetPassword'])->name('team.users.reset-password');
    Route::post('/team/users/{id}/targets', [UserController::class, 'updateTargets'])->name('team.users.targets');
    Route::get('/team/roles', [RoleController::class, 'index'])->name('team.roles.index');
    Route::put('/team/roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('team.roles.permissions.update');
    Route::post('/team/roles/{role}/reset-defaults', [RoleController::class, 'resetDefaults'])->name('team.roles.reset');

    // Master Configurator & System Settings (Unified 8 Pillars & Legacy)
    Route::redirect('/admin/masters', '/masters');
    Route::get('/masters', [MasterDataController::class, 'index'])->name('masters.index');

    Route::post('/masters/sources', [MasterDataController::class, 'storeSource'])->name('masters.sources.store');
    Route::put('/masters/sources/{id}', [MasterDataController::class, 'updateSource'])->name('masters.sources.update');
    Route::delete('/masters/sources/{id}', [MasterDataController::class, 'deleteSource'])->name('masters.sources.destroy');

    Route::post('/masters/statuses', [MasterDataController::class, 'storeStatus'])->name('masters.statuses.store');
    Route::put('/masters/statuses/{id}', [MasterDataController::class, 'updateStatus'])->name('masters.statuses.update');
    Route::delete('/masters/statuses/{id}', [MasterDataController::class, 'deleteStatus'])->name('masters.statuses.destroy');

    Route::post('/masters/lost-reasons', [MasterDataController::class, 'storeLostReason'])->name('masters.lost-reasons.store');
    Route::put('/masters/lost-reasons/{id}', [MasterDataController::class, 'updateLostReason'])->name('masters.lost-reasons.update');
    Route::delete('/masters/lost-reasons/{id}', [MasterDataController::class, 'deleteLostReason'])->name('masters.lost-reasons.destroy');

    Route::post('/masters/payment-modes', [MasterDataController::class, 'storePaymentMode'])->name('masters.payment-modes.store');
    Route::put('/masters/payment-modes/{id}', [MasterDataController::class, 'updatePaymentMode'])->name('masters.payment-modes.update');
    Route::delete('/masters/payment-modes/{id}', [MasterDataController::class, 'deletePaymentMode'])->name('masters.payment-modes.destroy');

    Route::post('/masters/dispatch-methods', [MasterDataController::class, 'storeDispatchMethod'])->name('masters.dispatch-methods.store');
    Route::put('/masters/dispatch-methods/{id}', [MasterDataController::class, 'updateDispatchMethod'])->name('masters.dispatch-methods.update');
    Route::delete('/masters/dispatch-methods/{id}', [MasterDataController::class, 'deleteDispatchMethod'])->name('masters.dispatch-methods.destroy');

    Route::post('/masters/document-types', [MasterDataController::class, 'storeDocumentType'])->name('masters.document-types.store');
    Route::put('/masters/document-types/{id}', [MasterDataController::class, 'updateDocumentType'])->name('masters.document-types.update');
    Route::delete('/masters/document-types/{id}', [MasterDataController::class, 'deleteDocumentType'])->name('masters.document-types.destroy');

    Route::post('/masters/{type}', [MasterDataController::class, 'storeItem'])->name('masters.item.store');
    Route::put('/masters/{type}/{id}', [MasterDataController::class, 'updateItem'])->name('masters.item.update');
    Route::delete('/masters/{type}/{id}', [MasterDataController::class, 'destroyItem'])->name('masters.item.destroy');

    Route::get('/settings/company', [SettingController::class, 'index'])->name('settings.company');
    Route::post('/settings/company', [SettingController::class, 'update'])->name('settings.company.update');
    Route::post('/settings/company/test-email', [SettingController::class, 'testEmail'])->middleware('throttle:5,1')->name('settings.company.test-email');
    Route::post('/settings/company/check-email', [SettingController::class, 'checkEmail'])->middleware('throttle:5,1')->name('settings.company.check-email');
    Route::get('/email-center', [\App\Http\Controllers\EmailCenterController::class, 'index'])->name('email-center.index');
    Route::post('/email-center/preview', [\App\Http\Controllers\EmailCenterController::class, 'preview'])->middleware('throttle:60,1')->name('email-center.preview');
    Route::post('/email-center/test', [\App\Http\Controllers\EmailCenterController::class, 'sendPreviewTest'])->middleware('throttle:5,1')->name('email-center.test');
    Route::post('/email-center/branding', [\App\Http\Controllers\EmailCenterController::class, 'updateBrand'])->name('email-center.branding');
    Route::get('/email-center/templates/{key}', [\App\Http\Controllers\EmailCenterController::class, 'versions'])->name('email-center.versions');
    Route::post('/email-center/templates/{key}/draft', [\App\Http\Controllers\EmailCenterController::class, 'saveDraft'])->name('email-center.draft');
    Route::post('/email-center/templates/{key}/publish', [\App\Http\Controllers\EmailCenterController::class, 'publish'])->name('email-center.publish');
    Route::post('/email-center/templates/{key}/restore', [\App\Http\Controllers\EmailCenterController::class, 'restore'])->name('email-center.restore');
    Route::post('/email-center/rules/{key}', [\App\Http\Controllers\EmailCenterController::class, 'saveRule'])->name('email-center.rule');
    Route::post('/email-center/rules/{key}/dry-run', [\App\Http\Controllers\EmailCenterController::class, 'dryRun'])->middleware('throttle:30,1')->name('email-center.dry-run');
    Route::post('/email-center/preferences', [\App\Http\Controllers\EmailCenterController::class, 'preference'])->name('email-center.preference');
    Route::post('/email-center/preferences/lookup', [\App\Http\Controllers\EmailCenterController::class, 'lookupPreference'])->middleware('throttle:30,1')->name('email-center.preference.lookup');
    Route::post('/email-center/dispatches/{id}/retry', [\App\Http\Controllers\EmailCenterController::class, 'retry'])->whereNumber('id')->name('email-center.retry');

    // Priority 2: Email CRM & Notifications & 2-Way WhatsApp
    Route::post('/emails/send', [\App\Http\Controllers\EmailController::class, 'send'])->name('emails.send');
    Route::get('/emails/quotation-template/{quotation}', [\App\Http\Controllers\EmailController::class, 'quotationTemplate'])->whereNumber('quotation')->name('emails.quotation-template');
    Route::get('/emails/center-templates', [\App\Http\Controllers\EmailController::class, 'centerTemplates'])->name('emails.center-templates');
    Route::post('/notifications/{notification}/read', [\App\Http\Controllers\NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
    Route::post('/whatsapp/send', [\App\Http\Controllers\WhatsappController::class, 'send'])->name('whatsapp.send');

    // Priority 3: Bulk Marketing, Segmentation, Drip Sequences & Lead Scoring
    Route::post('/leads/{lead}/recalculate-score', [LeadController::class, 'recalculateScore'])->name('leads.recalculate-score');
    Route::get('/marketing/campaigns', [\App\Http\Controllers\MarketingCampaignController::class, 'index'])->name('marketing.campaigns.index');
    Route::post('/marketing/campaigns/preview', [\App\Http\Controllers\MarketingCampaignController::class, 'previewAudience'])->name('marketing.campaigns.preview');
    Route::post('/marketing/segments', [\App\Http\Controllers\MarketingCampaignController::class, 'storeSegment'])->name('marketing.segments.store');
    Route::post('/marketing/campaigns', [\App\Http\Controllers\MarketingCampaignController::class, 'store'])->name('marketing.campaigns.store');
    Route::post('/marketing/campaigns/{campaign}/launch', [\App\Http\Controllers\MarketingCampaignController::class, 'launch'])->name('marketing.campaigns.launch');
    Route::get('/marketing/campaigns/{campaign}', [\App\Http\Controllers\MarketingCampaignController::class, 'show'])->name('marketing.campaigns.show');

    Route::get('/marketing/sequences', [\App\Http\Controllers\DripSequenceController::class, 'index'])->name('marketing.sequences.index');
    Route::post('/marketing/sequences', [\App\Http\Controllers\DripSequenceController::class, 'store'])->name('marketing.sequences.store');
    Route::post('/marketing/sequences/{sequence}/toggle', [\App\Http\Controllers\DripSequenceController::class, 'toggleActive'])->name('marketing.sequences.toggle');
    Route::post('/marketing/sequences/enroll', [\App\Http\Controllers\DripSequenceController::class, 'enrollLead'])->name('marketing.sequences.enroll');
    Route::post('/marketing/enrollments/{enrollment}/stop', [\App\Http\Controllers\DripSequenceController::class, 'stopEnrollment'])->name('marketing.enrollments.stop');

    // Website CMS (uniqueworldmart.com Storefront Content)
    Route::get('/website-cms', [\App\Http\Controllers\WebsiteCmsController::class, 'index'])->name('website-cms.index');
    Route::post('/website-cms/banners', [\App\Http\Controllers\WebsiteCmsController::class, 'storeBanner'])->name('website-cms.banners.store');
    Route::put('/website-cms/banners/{id}', [\App\Http\Controllers\WebsiteCmsController::class, 'updateBanner'])->name('website-cms.banners.update');
    Route::delete('/website-cms/banners/{id}', [\App\Http\Controllers\WebsiteCmsController::class, 'destroyBanner'])->name('website-cms.banners.destroy');
    Route::post('/website-cms/clients', [\App\Http\Controllers\WebsiteCmsController::class, 'storeClient'])->name('website-cms.clients.store');
    Route::put('/website-cms/clients/{id}', [\App\Http\Controllers\WebsiteCmsController::class, 'updateClient'])->name('website-cms.clients.update');
    Route::delete('/website-cms/clients/{id}', [\App\Http\Controllers\WebsiteCmsController::class, 'destroyClient'])->name('website-cms.clients.destroy');
    Route::post('/website-cms/testimonials', [\App\Http\Controllers\WebsiteCmsController::class, 'storeTestimonial'])->name('website-cms.testimonials.store');
    Route::put('/website-cms/testimonials/{id}', [\App\Http\Controllers\WebsiteCmsController::class, 'updateTestimonial'])->name('website-cms.testimonials.update');
    Route::delete('/website-cms/testimonials/{id}', [\App\Http\Controllers\WebsiteCmsController::class, 'destroyTestimonial'])->name('website-cms.testimonials.destroy');
    Route::post('/website-cms/faqs', [\App\Http\Controllers\WebsiteCmsController::class, 'storeFaq'])->name('website-cms.faqs.store');
    Route::put('/website-cms/faqs/{id}', [\App\Http\Controllers\WebsiteCmsController::class, 'updateFaq'])->name('website-cms.faqs.update');
    Route::delete('/website-cms/faqs/{id}', [\App\Http\Controllers\WebsiteCmsController::class, 'destroyFaq'])->name('website-cms.faqs.destroy');
    Route::post('/website-cms/city-pages', [\App\Http\Controllers\WebsiteCmsController::class, 'storeCityPage'])->name('website-cms.city-pages.store');
    Route::put('/website-cms/city-pages/{id}', [\App\Http\Controllers\WebsiteCmsController::class, 'updateCityPage'])->name('website-cms.city-pages.update');
    Route::delete('/website-cms/city-pages/{id}', [\App\Http\Controllers\WebsiteCmsController::class, 'destroyCityPage'])->name('website-cms.city-pages.destroy');
    Route::post('/website-cms/blogs', [\App\Http\Controllers\WebsiteCmsController::class, 'storeBlog'])->name('website-cms.blogs.store');
    Route::put('/website-cms/blogs/{id}', [\App\Http\Controllers\WebsiteCmsController::class, 'updateBlog'])->name('website-cms.blogs.update');
    Route::delete('/website-cms/blogs/{id}', [\App\Http\Controllers\WebsiteCmsController::class, 'destroyBlog'])->name('website-cms.blogs.destroy');

    // Phase 6 Reports & Analytics Hub + Global Search
    Route::get('/search', GlobalSearchController::class)->name('global.search');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/reports/{slug}', [ReportController::class, 'show'])->name('reports.show');
    Route::get('/admin/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs');
    Route::get('/admin/audit-logs/export', [AuditLogController::class, 'export'])->name('admin.audit-logs.export');

    // Phase 2 Product Catalog & Customization Options
    Route::get('/products/categories', [ProductCategoryController::class, 'index'])->name('products.categories.index');
    Route::post('/products/categories', [ProductCategoryController::class, 'store'])->name('products.categories.store');
    Route::put('/products/categories/{id}', [ProductCategoryController::class, 'update'])->name('products.categories.update');
    Route::delete('/products/categories/{id}', [ProductCategoryController::class, 'destroy'])->name('products.categories.destroy');

    Route::get('/customization-options', [CustomizationOptionController::class, 'index'])->name('customization-options.index');
    Route::post('/customization-options', [CustomizationOptionController::class, 'store'])->name('customization-options.store');
    Route::put('/customization-options/{id}', [CustomizationOptionController::class, 'update'])->name('customization-options.update');
    Route::delete('/customization-options/{id}', [CustomizationOptionController::class, 'destroy'])->name('customization-options.destroy');

    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/catalog/pdf', [ProductController::class, 'catalogPdf'])->name('products.catalog.pdf');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::post('/products/{product}/clone', [ProductController::class, 'clone'])->name('products.clone');
    Route::post('/products/{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('products.toggle-status');

    // Phase 2 Quotations Proposal Engine
    Route::get('/quotations', [QuotationController::class, 'index'])->name('quotations.index');
    Route::get('/quotations/create', [QuotationController::class, 'create'])->name('quotations.create');
    Route::post('/quotations', [QuotationController::class, 'store'])->name('quotations.store');
    Route::get('/quotations/{id}', [QuotationController::class, 'show'])->name('quotations.show');
    Route::post('/quotations/{id}/revision', [QuotationController::class, 'revision'])->name('quotations.revision');
    Route::post('/quotations/{id}/whatsapp', [QuotationController::class, 'sendWhatsapp'])->name('quotations.whatsapp');
    Route::get('/quotations/{id}/pdf', [QuotationController::class, 'downloadPdf'])->name('quotations.pdf.download');
    Route::get('/quotations/{id}/stream', [QuotationController::class, 'streamPdf'])->name('quotations.pdf.stream');
    Route::post('/quotations/{id}/approve-discount', [QuotationController::class, 'approveDiscount'])->name('quotations.discount.approve');
    Route::post('/quotations/{id}/reject-discount', [QuotationController::class, 'rejectDiscount'])->name('quotations.discount.reject');

    // Phase 3 Orders & Fulfillment
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::get('/orders/dispatch-queue', [OrderDispatchController::class, 'queue'])->name('orders.dispatch-queue');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::put('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
    Route::post('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('/orders/{order}/artworks', [OrderArtworkController::class, 'store'])->name('orders.artworks.store');
    Route::post('/orders/{order}/artworks/{artwork}/approve', [OrderArtworkController::class, 'approve'])->name('orders.artworks.approve');
    Route::post('/orders/{order}/artworks/{artwork}/reject', [OrderArtworkController::class, 'reject'])->name('orders.artworks.reject');
    Route::post('/orders/{order}/production-stages', [OrderProductionController::class, 'store'])->name('orders.production.store');
    Route::put('/orders/{order}/production-stages/{stage}', [OrderProductionController::class, 'update'])->name('orders.production.update');
    Route::post('/orders/{order}/dispatches', [OrderDispatchController::class, 'store'])->name('orders.dispatches.store');
    Route::get('/orders/{order}/dispatches/{dispatch}/pdf', [OrderDispatchController::class, 'downloadChallanPdf'])->name('orders.dispatches.pdf');
    Route::post('/orders/{order}/dispatches/{dispatch}/delivered', [OrderDispatchController::class, 'markDelivered'])->name('orders.dispatches.delivered');
    Route::post('/orders/{order}/payments', [OrderPaymentController::class, 'store'])->name('orders.payments.store');
    Route::delete('/orders/{order}/payments/{payment}', [OrderPaymentController::class, 'destroy'])->name('orders.payments.destroy');
});

// Public Client-Facing Quotation Portal (No Auth Required)
Route::get('/q/{token}', [PublicQuotationController::class, 'show'])->name('public.quotation.show');
Route::post('/q/{token}/accept', [PublicQuotationController::class, 'accept'])->name('public.quotation.accept');
Route::post('/q/{token}/reject', [PublicQuotationController::class, 'reject'])->name('public.quotation.reject');
Route::get('/q/{token}/pdf', [PublicQuotationController::class, 'downloadPdf'])->name('public.quotation.pdf');

// Public Meta WhatsApp Cloud API Webhook (CSRF-exempt)
Route::get('/webhooks/whatsapp', [\App\Http\Controllers\WhatsappController::class, 'verifyWebhook'])
    ->name('webhooks.whatsapp.verify');
Route::post('/webhooks/whatsapp', [\App\Http\Controllers\WhatsappController::class, 'handleWebhook'])
    ->name('webhooks.whatsapp.handle');
