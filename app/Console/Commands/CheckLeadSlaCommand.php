<?php

namespace App\Console\Commands;

use App\Services\LeadService;
use Illuminate\Console\Command;

class CheckLeadSlaCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'leads:check-sla {--company= : Specific company ID to scan}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scan untouched leads (> 2 business hours since intake) and flag SLA breaches';

    /**
     * Execute the console command.
     */
    public function handle(LeadService $leadService): int
    {
        $companyId = $this->option('company') ? (int) $this->option('company') : null;

        $this->info('Scanning active leads for SLA breaches...');
        $breachedCount = $leadService->checkSlaBreaches($companyId);

        $this->info("Completed. Flagged {$breachedCount} lead(s) with breached SLA.");

        return Command::SUCCESS;
    }
}
