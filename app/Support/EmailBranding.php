<?php

namespace App\Support;

class EmailBranding
{
    public static function logoUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        $parts = parse_url($url);
        $app = parse_url((string) config('app.url'));
        if (! is_array($parts) || ! is_array($app) || ($parts['scheme'] ?? '') !== 'https'
            || strtolower($parts['host'] ?? '') !== strtolower($app['host'] ?? '')
            || ($parts['port'] ?? 443) !== ($app['port'] ?? 443)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || ! preg_match('~^/(?:images|storage)/[a-zA-Z0-9_./-]+\.(?:png|jpe?g|gif|webp)$~i', $parts['path'] ?? '')
            || str_contains($parts['path'], '..')) {
            return null;
        }

        return $url;
    }
}
