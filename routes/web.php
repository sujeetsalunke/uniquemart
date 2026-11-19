<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomizationOptionController;
use App\Http\Controllers\FollowupController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicQuotationController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\Team\RoleController;
use App\Http\Controllers\Team\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('login');
});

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
            $request->session()->regenerate();

            return redirect()->intended('/dashboard');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ]);
    });

    Route::get('/forgot-password', function () {
        return Inertia::render('Auth/ForgotPassword');
    })->name('password.request');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    })->name('logout');

    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');

    // Profile & Password Security
    Route::get('/profile/security', [ProfileController::class, 'security'])->name('profile.security');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Phase 1 Sales Pipeline
    Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
    Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
    Route::get('/leads/{lead}', [LeadController::class, 'show'])->name('leads.show');
    Route::post('/leads/{lead}/status', [LeadController::class, 'updateStatus'])->name('leads.status');
    Route::post('/leads/{lead}/followup', [LeadController::class, 'storeFollowup'])->name('leads.followup');
    Route::post('/leads/{lead}/notes', [LeadController::class, 'storeNote'])->name('leads.notes.store');
    Route::post('/leads/{lead}/merge', [LeadController::class, 'merge'])->name('leads.merge');
    Route::post('/leads/{lead}/convert', [LeadController::class, 'convertToCustomer'])->name('leads.convert');

    Route::get('/followups', [FollowupController::class, 'index'])->name('followups.index');
    Route::post('/followups/{followup}/complete', [FollowupController::class, 'complete'])->name('followups.complete');

    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::post('/customers/{customer}/merge', [CustomerController::class, 'merge'])->name('customers.merge');

    // Team Administration
    Route::get('/team/users', [UserController::class, 'index'])->name('team.users.index');
    Route::post('/team/users', [UserController::class, 'store'])->name('team.users.store');
    Route::get('/team/roles', [RoleController::class, 'index'])->name('team.roles.index');

    // Master Configurator & System Settings
    Route::get('/masters', [MasterDataController::class, 'index'])->name('masters.index');
    Route::post('/masters/sources', [MasterDataController::class, 'storeSource'])->name('masters.sources.store');
    Route::get('/settings/company', [SettingController::class, 'index'])->name('settings.company');
    Route::post('/settings/company', [SettingController::class, 'update'])->name('settings.company.update');

    // Phase 2 Product Catalog & Customization Options
    Route::get('/products/categories', [ProductCategoryController::class, 'index'])->name('products.categories.index');
    Route::post('/products/categories', [ProductCategoryController::class, 'store'])->name('products.categories.store');
    Route::get('/customization-options', [CustomizationOptionController::class, 'index'])->name('customization-options.index');
    Route::post('/customization-options', [CustomizationOptionController::class, 'store'])->name('customization-options.store');

    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');

    // Phase 2 Quotations Proposal Engine
    Route::get('/quotations', [QuotationController::class, 'index'])->name('quotations.index');
    Route::get('/quotations/create', [QuotationController::class, 'create'])->name('quotations.create');
    Route::post('/quotations', [QuotationController::class, 'store'])->name('quotations.store');
    Route::get('/quotations/{id}', [QuotationController::class, 'show'])->name('quotations.show');
    Route::post('/quotations/{id}/revision', [QuotationController::class, 'revision'])->name('quotations.revision');
    Route::get('/quotations/{id}/pdf', [QuotationController::class, 'downloadPdf'])->name('quotations.pdf.download');
    Route::get('/quotations/{id}/stream', [QuotationController::class, 'streamPdf'])->name('quotations.pdf.stream');
    Route::post('/quotations/{id}/approve-discount', [QuotationController::class, 'approveDiscount'])->name('quotations.discount.approve');
    Route::post('/quotations/{id}/reject-discount', [QuotationController::class, 'rejectDiscount'])->name('quotations.discount.reject');
});

// Public Client-Facing Quotation Portal (No Auth Required)
Route::get('/q/{token}', [PublicQuotationController::class, 'show'])->name('public.quotation.show');
Route::post('/q/{token}/accept', [PublicQuotationController::class, 'accept'])->name('public.quotation.accept');
Route::post('/q/{token}/reject', [PublicQuotationController::class, 'reject'])->name('public.quotation.reject');
Route::get('/q/{token}/pdf', [PublicQuotationController::class, 'downloadPdf'])->name('public.quotation.pdf');
