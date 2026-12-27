<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Services\EmailMarketingConsent;
use Illuminate\Http\Request;

class EmailUnsubscribeController extends Controller
{
    public function show(Request $request, int $company, string $hash)
    {
        abort_unless(preg_match('/^[a-f0-9]{64}$/', $hash) && Company::whereKey($company)->exists(), 404);

        return response()->view('emails.unsubscribe', ['action' => $request->getRequestUri()])
            ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }

    public function confirm(int $company, string $hash, EmailMarketingConsent $consent)
    {
        abort_unless(preg_match('/^[a-f0-9]{64}$/', $hash) && Company::whereKey($company)->exists(), 404);
        $consent->unsubscribe($company, $hash);

        return response('Your marketing email preference has been updated.', 200)
            ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }

    public function confirmOptIn(int $company, string $hash, EmailMarketingConsent $consent)
    {
        abort_unless(preg_match('/^[a-f0-9]{64}$/', $hash) && Company::whereKey($company)->exists(), 404);
        abort_unless($consent->confirm($company, $hash), 409, 'This confirmation is no longer available.');

        return response('Your marketing email preference has been confirmed.', 200)
            ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }

    public function showOptIn(Request $request, int $company, string $hash)
    {
        abort_unless(preg_match('/^[a-f0-9]{64}$/', $hash) && Company::whereKey($company)->exists(), 404);

        return response()->view('emails.unsubscribe', [
            'action' => $request->getRequestUri(), 'optIn' => true,
        ])->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }
}
