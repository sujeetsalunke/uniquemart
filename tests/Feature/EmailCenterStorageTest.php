<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class EmailCenterStorageTest extends TestCase
{
    use RefreshDatabase;

    private function company(string $slug): int
    {
        return Company::create(['name' => $slug, 'slug' => $slug, 'email' => $slug.'@example.test',
            'phone' => '9000000000'])->id;
    }

    private function rejected(callable $operation): void
    {
        try {
            $operation();
            $this->fail('Expected a database constraint to reject the write.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
    }

    public function test_storage_migrations_refuse_automatic_removal(): void
    {
        $paths = glob(database_path('migrations/2026_12_16_00000[1-6]_*.php'));
        $this->assertCount(6, $paths);
        foreach ($paths as $path) {
            $migration = require $path;
            try {
                $migration->down();
                $this->fail('Storage removal should require separate review.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('retained for reconciliation', $e->getMessage());
            }
        }
    }

    public function test_versions_and_published_pointer_are_scoped_to_the_template_and_company(): void
    {
        $company = $this->company('first');
        $other = $this->company('second');
        $template = DB::table('email_center_templates')->insertGetId(['company_id' => $company, 'template_key' => 'quotation_pdf']);
        $otherTemplate = DB::table('email_center_templates')->insertGetId(['company_id' => $other, 'template_key' => 'quotation_pdf']);
        $version = DB::table('email_center_versions')->insertGetId([
            'company_id' => $company, 'template_id' => $template, 'version_number' => 1,
            'subject' => 'Sample', 'body_html' => '<p>Sample</p>', 'state' => 'published',
        ]);
        $this->rejected(fn () => DB::table('email_center_versions')->insert([
            'company_id' => $other, 'template_id' => $template, 'version_number' => 2, 'subject' => 'Invalid', 'body_html' => 'Invalid',
        ]));
        $this->rejected(fn () => DB::table('email_center_templates')->where('id', $otherTemplate)->update(['published_version_id' => $version]));
        DB::table('email_center_templates')->where('id', $template)->update(['published_version_id' => $version]);
        $this->assertDatabaseHas('email_center_templates', ['id' => $template, 'published_version_id' => $version]);
        $this->rejected(fn () => DB::table('email_center_versions')->insert([
            'company_id' => $company, 'template_id' => $template, 'version_number' => 1, 'subject' => 'Duplicate', 'body_html' => 'Duplicate',
        ]));
    }

    public function test_rules_preferences_and_dispatch_keys_have_safe_defaults_and_uniqueness(): void
    {
        $company = $this->company('rules');
        $other = $this->company('other');
        DB::table('email_automation_rules')->insert(['company_id' => $company, 'event_key' => 'lead_welcome']);
        $this->assertDatabaseHas('email_automation_rules', ['company_id' => $company, 'event_key' => 'lead_welcome', 'mode' => 'off']);
        $this->rejected(fn () => DB::table('email_automation_rules')->insert(['company_id' => $company, 'event_key' => 'lead_welcome']));
        $preference = ['company_id' => $company, 'recipient_hash' => str_repeat('a', 64), 'purpose' => 'marketing',
            'source' => 'test', 'recorded_at' => now()];
        DB::table('email_recipient_preferences')->insert($preference);
        $this->assertDatabaseHas('email_recipient_preferences', ['company_id' => $company, 'state' => 'unknown']);
        $this->rejected(fn () => DB::table('email_recipient_preferences')->insert($preference));
        $dispatch = ['company_id' => $company, 'idempotency_key' => 'sample-event', 'event_key' => 'lead_welcome',
            'recipient' => 'sample@example.test', 'subject' => 'Sample', 'body_html' => '<p>Sample</p>'];
        DB::table('email_dispatches')->insert($dispatch);
        $this->assertDatabaseHas('email_dispatches', ['company_id' => $company, 'state' => 'queued', 'attempts' => 0]);
        $this->rejected(fn () => DB::table('email_dispatches')->insert($dispatch));
        DB::table('email_dispatches')->insert([...$dispatch, 'company_id' => $other]);
        $template = DB::table('email_center_templates')->insertGetId(['company_id' => $company, 'template_key' => 'lead_welcome']);
        $version = DB::table('email_center_versions')->insertGetId(['company_id' => $company, 'template_id' => $template,
            'version_number' => 1, 'subject' => 'Sample', 'body_html' => 'Sample']);
        $this->rejected(fn () => DB::table('email_dispatches')->insert([
            ...$dispatch, 'company_id' => $other, 'idempotency_key' => 'cross-company', 'template_version_id' => $version,
        ]));
    }
}
