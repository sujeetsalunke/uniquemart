<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InputSanitizationMiddleware
{
    /**
     * Handle an incoming request and sanitize string inputs against XSS payloads.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $input = $request->all();

        array_walk_recursive($input, function (&$val) {
            if (is_string($val)) {
                // Strip executable script and HTML tags from string inputs
                $val = strip_tags($val);
            }
        });

        $request->merge($input);

        return $next($request);
    }
}
