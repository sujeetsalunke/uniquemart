<?php

namespace App\Http\Middleware;

use App\Support\EmailHtmlSanitizer;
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

        $emailHtml = $request->routeIs('emails.send', 'email-center.preview', 'email-center.draft', 'email-center.test')
            || (($request->routeIs('masters.item.store', 'masters.item.update')) && $request->route('type') === 'email_templates');
        $marketingHtml = $request->routeIs('marketing.campaigns.store', 'marketing.sequences.store');
        array_walk_recursive($input, function (&$val, $key) use ($emailHtml, $marketingHtml) {
            if ((($emailHtml && in_array($key, ['body_html', 'body'], true)) || ($marketingHtml && $key === 'message_body')) && is_string($val)) {
                $val = EmailHtmlSanitizer::clean($val);
                return;
            }
            if (is_string($val) && ! in_array($key, self::EXCLUDED_KEYS, true)) {
                // Strip executable script and HTML tags from non-password string inputs
                $val = strip_tags($val);
            }
        });

        $request->merge($input);

        return $next($request);
    }
}
