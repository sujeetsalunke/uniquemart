<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GoLiveCheckCommand extends Command
{
    protected $signature = 'system:go-live-check';

    protected $description = 'Verify production readiness: APP_KEY, storage permissions, database migrations, and security flags.';

    public function handle(): int
    {
        $this->info('=== UNIQUE WORLD CRM — GO-LIVE READINESS CHECK ===');
        $failures = 0;

        // 1. APP_KEY check
        if (empty(config('app.key'))) {
            $this->error('[FAIL] APP_KEY is not set.');
            $failures++;
        } else {
            $this->line('[PASS] APP_KEY is configured.');
        }

        // 2. Storage & bootstrap/cache writability
        foreach ([storage_path(), storage_path('app'), storage_path('logs'), base_path('bootstrap/cache')] as $dir) {
            if (! is_writable($dir)) {
                $this->error("[FAIL] Directory not writable: {$dir}");
                $failures++;
            } else {
                $this->line("[PASS] Writable: {$dir}");
            }
        }

        // 3. Database connectivity & pending migrations
        try {
            DB::connection()->getPdo();
            $this->line('[PASS] Database connection active ('.config('database.default').').');

            $ranFiles = DB::table('migrations')->pluck('migration')->toArray();
            $diskFiles = collect(glob(database_path('migrations/*.php')))
                ->map(fn ($p) => basename($p, '.php'))
                ->toArray();
            $pending = array_diff($diskFiles, $ranFiles);

            if (count($pending) > 0) {
                $this->error('[FAIL] Pending migrations detected: '.implode(', ', $pending));
                $failures++;
            } else {
                $this->line('[PASS] All '.count($diskFiles).' migrations applied (0 pending).');
            }
        } catch (\Throwable $e) {
            $this->error('[FAIL] Database check failed: '.$e->getMessage());
            $failures++;
        }

        // 4. Production environment advisories
        if (app()->environment('production') && config('app.debug')) {
            $this->error('[FAIL] APP_DEBUG must be false in production.');
            $failures++;
        } else {
            $this->line('[PASS] Environment debug policy verified (env='.app()->environment().').');
        }

        if ($failures > 0) {
            $this->error("Go-Live Check finished with {$failures} failure(s).");

            return self::FAILURE;
        }

        $this->info('RESULT: SYSTEM READY FOR PRODUCTION GO-LIVE!');

        return self::SUCCESS;
    }
}
