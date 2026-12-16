<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyWebsiteToken
{
    /**
     * Enforce server-to-server X-Website-Token authentication (fail-closed).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expectedToken = (string) config('services.website.api_token', '');

        if ($expectedToken === '') {
            return response()->json([
                'message' => 'Website API token is not configured.',
            ], 503);
        }

        $providedToken = (string) $request->header('X-Website-Token', '');

        if ($providedToken === '' || ! hash_equals($expectedToken, $providedToken)) {
            return response()->json([
                'message' => 'Unauthorized website API request.',
            ], 401);
        }

        return $next($request);
    }
}
