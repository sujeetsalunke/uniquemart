<?php

namespace App\Services;

use App\Models\EmailRecipientPreference;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use RuntimeException;

class EmailMarketingConsent
{
    public function allows(int $companyId, string $email): bool
    {
        return EmailRecipientPreference::withoutGlobalScopes()->where('company_id', $companyId)
            ->where('recipient_hash', EmailRecipientPreference::hashAddress($email))
            ->where('channel', 'email')->where('purpose', 'marketing')->where('state', 'consented')
            ->whereNotNull('recorded_at')->where('source', '!=', '')->exists();
    }

    /** The signed link is created only at send time and must be redacted from logs. */
    public function unsubscribeUrl(int $companyId, string $email): string
    {
        return $this->signedUrl('email.unsubscribe', $companyId, $email, now()->addYear());
    }

    private function signedUrl(string $route, int $companyId, string $email, \DateTimeInterface $expires): string
    {
        $origin = rtrim((string) config('app.url'), '/');
        $parts = parse_url($origin);
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            throw new RuntimeException('A trusted HTTPS application URL is required for marketing email.');
        }
        $path = URL::temporarySignedRoute($route, $expires, [
            'company' => $companyId, 'hash' => EmailRecipientPreference::hashAddress($email),
        ], absolute: false);

        return $origin.$path;
    }

    /** Call only after an explicit opt-in on the website form. */
    public function requestWebsiteOptIn(int $companyId, string $email): void
    {
        $url = $this->signedUrl('email.consent.confirm', $companyId, $email, now()->addHours(48));
        $hash = EmailRecipientPreference::hashAddress($email);
        $existing = EmailRecipientPreference::withoutGlobalScopes()->where([
            'company_id' => $companyId, 'recipient_hash' => $hash, 'channel' => 'email', 'purpose' => 'marketing',
        ])->first();
        if ($existing && ($existing->state === 'consented'
            || ($existing->source === 'website_pending' && $existing->recorded_at?->gt(now()->subDay())))) {
            return;
        }
        // Do not start the 24-hour suppression window if SMTP cannot connect.
        EmailCenterEventService::preflight(app(EmailService::class), $companyId);
        $send = DB::transaction(function () use ($companyId, $hash) {
            $record = EmailRecipientPreference::withoutGlobalScopes()->firstOrCreate([
                'company_id' => $companyId, 'recipient_hash' => $hash, 'channel' => 'email', 'purpose' => 'marketing',
            ], ['state' => 'unknown', 'source' => 'website_pending', 'recorded_at' => now()]);
            $created = $record->wasRecentlyCreated;
            $record = EmailRecipientPreference::withoutGlobalScopes()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            if (! $created && ($record->state === 'consented'
                || ($record->source === 'website_pending' && $record->recorded_at?->gt(now()->subDay())))) {
                return false;
            }
            $record->update(['state' => 'unknown', 'source' => 'website_pending', 'recorded_at' => now(), 'recorded_by' => null]);

            return true;
        }, 3);
        if (! $send) {
            return;
        }
        app(EmailService::class)->sendEmail([
            'company_id' => $companyId, 'to_email' => $email, 'subject' => 'Confirm marketing email preference',
            'body_html' => '<p>You requested marketing emails. <a href="'.e($url).'">Confirm your preference</a>.</p><p>If you did not request this, ignore this email.</p>',
            'sensitive_links' => [$url],
        ]);
    }

    public function confirm(int $companyId, string $hash): bool
    {
        return EmailRecipientPreference::withoutGlobalScopes()->where('company_id', $companyId)
            ->where('recipient_hash', $hash)->where('channel', 'email')->where('purpose', 'marketing')
            ->where('state', 'unknown')->where('source', 'website_pending')
            ->where('recorded_at', '>=', now()->subHours(48))
            ->update(['state' => 'consented', 'source' => 'website_confirmed', 'recorded_at' => now(), 'recorded_by' => null]) === 1;
    }

    /** Append the signed link only in memory; callers must pass sensitive_links to EmailService. */
    public function prepare(int $companyId, string $email, string $body): ?array
    {
        if (! $this->allows($companyId, $email)) {
            return null;
        }
        try {
            $url = $this->unsubscribeUrl($companyId, $email);
        } catch (RuntimeException) {
            return null;
        }

        $hasLink = (bool) preg_match('/href\s*=\s*(["\'])\{\{unsubscribe_url\}\}\1/i', $body);
        $body = str_replace('{{unsubscribe_url}}', e($url), $body);
        if (! $hasLink) {
            $body .= '<p><a href="'.e($url).'">Unsubscribe from marketing emails</a></p>';
        }

        return [
            'body_html' => $body,
            'sensitive_links' => [$url],
        ];
    }

    public function unsubscribe(int $companyId, string $hash): void
    {
        EmailRecipientPreference::withoutGlobalScopes()->updateOrCreate([
            'company_id' => $companyId, 'recipient_hash' => $hash, 'channel' => 'email', 'purpose' => 'marketing',
        ], ['state' => 'suppressed', 'source' => 'recipient_unsubscribe', 'recorded_at' => now(), 'recorded_by' => null]);
    }
}
