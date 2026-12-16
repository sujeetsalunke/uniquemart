<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InputSanitizationMiddleware
{
    private const EXCLUDED_KEYS = ['password', 'password_confirmation', 'current_password'];

    /**
     * Handle an incoming request and sanitize string inputs against XSS payloads.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $input = $request->all();

        array_walk_recursive($input, function (&$val, $key) {
            if (is_string($val) && ! in_array($key, self::EXCLUDED_KEYS, true)) {
                // Strip executable script and HTML tags from non-password string inputs
                $val = strip_tags($val);
            }
        });

        $request->merge($input);

        return $next($request);
    }
}
