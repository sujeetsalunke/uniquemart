<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Setting;
use App\Support\EmailHtmlSanitizer;
use App\Support\EmailBranding;

class EmailMessageRenderer
{
    /** @return array{html: string, text: string} */
    public function render(int $companyId, string $body, ?string $quotationNumber = null, bool $quotationAttached = false): array
    {
        $company = Company::find($companyId);
        $brand = Setting::where('company_id', $companyId)
            ->where('group', 'email_brand')
            ->pluck('value', 'key');
        $color = (string) ($brand['primary_color'] ?? '');
        $color = preg_match('/^#[0-9a-f]{6}$/i', $color) ? $color : '#12335a';
        $companyName = $company?->trade_name ?: $company?->name ?: 'Unique World';
        $isHtml = (bool) preg_match('/<\/?[a-z][^>]*>/i', $body);
        $clean = $isHtml ? EmailHtmlSanitizer::clean($body) : $body;

        // Keep a supplied full document intact after sanitizing it.
        $fullDocument = $isHtml && preg_match('/<(?:!doctype\s+html|html\b)/i', $body);
        $html = $fullDocument ? $clean : view('emails.layout', [
            'companyName' => $companyName,
            'brandColor' => $color,
            'logoUrl' => EmailBranding::logoUrl($brand['logo_url'] ?? null),
            'signature' => (string) ($brand['signature'] ?? ''),
            'footer' => (string) ($brand['footer'] ?? ''),
            'quotationNumber' => $quotationNumber,
            'quotationAttached' => $quotationAttached,
            'bodyHtml' => $clean,
            'isHtml' => $isHtml,
        ])->render();

        return ['html' => $html, 'text' => $this->toText($html)];
    }

    private function toText(string $html): string
    {
        $html = preg_replace('~<(head|title)\b[^>]*>.*?</\1>~is', '', $html);
        $html = preg_replace('~<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>~is', '$2 ($1)', $html);
        $html = preg_replace('~<(?:br\s*/?|/p|/div|/tr|/li|/h[1-4])>~i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/ *\n */', "\n", $text);

        return trim(preg_replace('/\n{3,}/', "\n\n", $text));
    }
}
