<?php

namespace App\Services;

use App\Models\EmailCenterTemplate;
use App\Models\EmailCenterVersion;
use App\Support\EmailHtmlSanitizer;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class EmailCenterTemplateService
{
    public function __construct(private EmailTemplateRegistry $registry) {}

    private function validateContent(string $key, string $subject, string $body): array
    {
        $definition = $this->registry->definition($key);
        if ($definition['mode'] === 'system') {
            throw new InvalidArgumentException('System templates cannot be edited here.');
        }
        if (trim($subject) === '' || preg_match('/[\x00-\x1f\x7f]/', $subject) || strlen($subject) > 255 || trim($body) === '' || strlen($body) > 20000) {
            throw new InvalidArgumentException('Enter a valid subject and body.');
        }
        $body = EmailHtmlSanitizer::clean($body);
        $this->registry->preview($key, $subject, $body);
        foreach ($definition['variables'] as $name => $type) {
            if ($type === 'url' && ! str_contains($body, 'href="{{'.$name.'}}"')) {
                throw new InvalidArgumentException('Keep the required link in the body: '.$name);
            }
        }

        return [$subject, $body];
    }

    public function saveDraft(int $companyId, string $key, string $subject, string $body, int $userId): EmailCenterVersion
    {
        [$subject, $body] = $this->validateContent($key, $subject, $body);

        return DB::transaction(function () use ($companyId, $key, $subject, $body, $userId) {
            $template = EmailCenterTemplate::firstOrCreate(['company_id' => $companyId, 'template_key' => $key]);
            $template = EmailCenterTemplate::where('company_id', $companyId)->lockForUpdate()->findOrFail($template->id);
            $number = (int) EmailCenterVersion::where('company_id', $companyId)
                ->where('template_id', $template->id)->max('version_number') + 1;

            return EmailCenterVersion::create([
                'company_id' => $companyId, 'template_id' => $template->id, 'version_number' => $number,
                'subject' => $subject, 'body_html' => $body, 'state' => 'draft', 'created_by' => $userId,
            ]);
        }, 3);
    }

    public function publish(int $companyId, string $key, int $versionId, int $userId): EmailCenterVersion
    {
        $this->registry->definition($key);

        return DB::transaction(function () use ($companyId, $key, $versionId, $userId) {
            $template = EmailCenterTemplate::where('company_id', $companyId)->where('template_key', $key)->lockForUpdate()->firstOrFail();
            $version = EmailCenterVersion::where('company_id', $companyId)->where('template_id', $template->id)->findOrFail($versionId);
            if ($version->state !== 'draft') {
                throw new InvalidArgumentException('Only a draft can be published.');
            }
            $this->validateContent($key, $version->subject, $version->body_html);
            if ($template->published_version_id) {
                EmailCenterVersion::where('company_id', $companyId)->where('template_id', $template->id)
                    ->where('id', $template->published_version_id)->update(['state' => 'archived']);
            }
            $version->update(['state' => 'published', 'published_by' => $userId, 'published_at' => now()]);
            $template->update(['published_version_id' => $version->id]);

            return $version->fresh();
        }, 3);
    }

    public function restoreDraft(int $companyId, string $key, int $versionId, int $userId): EmailCenterVersion
    {
        $template = EmailCenterTemplate::where('company_id', $companyId)->where('template_key', $key)->firstOrFail();
        $version = EmailCenterVersion::where('company_id', $companyId)->where('template_id', $template->id)
            ->whereIn('state', ['published', 'archived'])->findOrFail($versionId);

        return $this->saveDraft($companyId, $key, $version->subject, $version->body_html, $userId);
    }

    public function versions(int $companyId, string $key): array
    {
        $this->registry->definition($key);
        $template = EmailCenterTemplate::where('company_id', $companyId)->where('template_key', $key)->first();
        if (! $template) {
            return [];
        }

        return EmailCenterVersion::where('company_id', $companyId)->where('template_id', $template->id)
            ->latest('version_number')->limit(50)
            ->get(['id', 'version_number', 'subject', 'body_html', 'state', 'published_at', 'created_at'])->toArray();
    }

    public function published(int $companyId, string $key): ?EmailCenterVersion
    {
        $template = EmailCenterTemplate::where('company_id', $companyId)->where('template_key', $key)->first();
        if (! $template?->published_version_id) {
            return null;
        }

        return EmailCenterVersion::where('company_id', $companyId)->where('template_id', $template->id)
            ->where('state', 'published')->find($template->published_version_id);
    }
}
