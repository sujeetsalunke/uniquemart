<?php

namespace App\Services;

use App\Support\EmailHtmlSanitizer;
use InvalidArgumentException;

class EmailTemplateRegistry
{
    /** @return array<string, array> */
    public function all(): array
    {
        $samples = config('email_center.samples', []);
        $urls = config('email_center.url_variables', []);
        $definitions = [];
        foreach (config('email_center.templates', []) as $key => [$name, $category, $subject, $body]) {
            preg_match_all('/\{\{([a-z_]+)\}\}/', $subject.' '.$body, $matches);
            $variables = [];
            foreach (array_unique($matches[1]) as $variable) {
                if (! array_key_exists($variable, $samples)) {
                    throw new InvalidArgumentException('Unknown template variable: '.$variable);
                }
                $variables[$variable] = in_array($variable, $urls, true) ? 'url' : 'text';
            }
            $definitions[$key] = compact('key', 'name', 'category', 'subject', 'body', 'variables') + [
                'audience' => match ($key) {
                    'smtp_test' => 'administrator',
                    'employee_setup', 'password_reset', 'website_staff_alert', 'lead_escalation' => 'staff',
                    'marketing_campaign', 'drip_step' => 'opted_in_marketing',
                    default => 'customer',
                },
                'attachment' => match ($key) {
                    'quotation_pdf' => 'quotation_pdf',
                    'catalog_pdf' => 'catalog_pdf',
                    'invoice_pdf' => 'approved_invoice_pdf',
                    default => 'none',
                },
                'mode' => match ($key) {
                    'smtp_test', 'employee_setup', 'password_reset' => 'system',
                    'manual_email', 'catalog_pdf', 'quotation_pdf', 'order_confirmation' => 'manual',
                    default => 'off',
                },
            ];
        }

        return $definitions;
    }

    public function definition(string $key): array
    {
        return $this->all()[$key] ?? throw new InvalidArgumentException('Unknown email template type.');
    }

    /** Render with synthetic values only. This never sends email. */
    public function preview(string $key, ?string $subject = null, ?string $body = null): array
    {
        $definition = $this->definition($key);
        $samples = array_intersect_key(config('email_center.samples', []), $definition['variables']);

        return $this->render($key, $subject ?? $definition['subject'], $body ?? $definition['body'], $samples, true);
    }

    /** @return array{subject: string, body_html: string} */
    public function render(string $key, string $subject, string $body, array $values, bool $preview = false): array
    {
        $definition = $this->definition($key);
        preg_match_all('/\{\{([^{}]+)\}\}/', $subject.' '.$body, $matches);
        $used = array_unique($matches[1]);
        foreach ($used as $variable) {
            if (! isset($definition['variables'][$variable])) {
                throw new InvalidArgumentException('Unsupported variable: '.$variable);
            }
        }
        foreach (array_keys($definition['variables']) as $variable) {
            if (! isset($values[$variable]) || ! is_scalar($values[$variable]) || trim((string) $values[$variable]) === '') {
                throw new InvalidArgumentException('Missing variable: '.$variable);
            }
            if ($definition['variables'][$variable] === 'url' && ! $this->validUrl($variable, (string) $values[$variable], $preview)) {
                throw new InvalidArgumentException('Unapproved URL: '.$variable);
            }
        }
        $replace = function (string $content, bool $html) use ($values): string {
            return preg_replace_callback('/\{\{([a-z_]+)\}\}/', function (array $match) use ($values, $html): string {
                $value = (string) $values[$match[1]];

                return $html ? e($value) : $value;
            }, $content);
        };

        $html = EmailHtmlSanitizer::clean($replace($body, true));
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8"><html><body>'.$html.'</body></html>', LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $approvedLinks = [];
        foreach ($definition['variables'] as $variable => $type) {
            if ($type === 'url') {
                $approvedLinks[] = (string) $values[$variable];
            }
        }
        foreach ($document->getElementsByTagName('a') as $link) {
            if ($link->hasAttribute('href') && ! in_array($link->getAttribute('href'), $approvedLinks, true)) {
                throw new InvalidArgumentException('Links must use an approved URL variable.');
            }
        }

        return [
            'subject' => str_replace(["\r", "\n"], ' ', $replace($subject, false)),
            'body_html' => $html,
        ];
    }

    private function validUrl(string $variable, string $url, bool $preview): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts) || isset($parts['user']) || isset($parts['pass']) || empty($parts['host'])) {
            return false;
        }
        if ($preview) {
            return ($parts['scheme'] ?? '') === 'https' && $parts['host'] === 'example.invalid';
        }
        if (($parts['scheme'] ?? '') !== 'https') {
            return false;
        }
        $host = strtolower($parts['host']);
        if (in_array($variable, ['payment_url', 'tracking_url'], true)) {
            $key = $variable === 'payment_url' ? 'payment_hosts' : 'tracking_hosts';

            return in_array($host, array_map('strtolower', config('email_center.'.$key, [])), true);
        }
        $origin = parse_url((string) config('app.url'));

        return is_array($origin) && $host === strtolower($origin['host'] ?? '')
            && ($parts['port'] ?? 443) === ($origin['port'] ?? 443);
    }
}
