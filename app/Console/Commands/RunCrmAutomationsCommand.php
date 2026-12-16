<?php

namespace App\Console\Commands;

use App\Services\AutomationService;
use Illuminate\Console\Command;

class RunCrmAutomationsCommand extends Command
{
    protected $signature = 'crm:run-automations {--company= : Specific company ID}';

    protected $description = 'Run idempotent CRM follow-up escalations (1d/3d/7d/15d), quotation follow-ups, and 90-day customer reorder reminders';

    public function handle(AutomationService $automationService): int
    {
        $companyId = $this->option('company') ? (int) $this->option('company') : null;
        $summary = $automationService->run($companyId);

        $this->info(sprintf(
            'CRM Automations completed — Follow-up Escalations: %d, Quotation Follow-ups: %d, 90d Reorder Reminders: %d',
            $summary['followup_escalations'],
            $summary['quotation_followups'],
            $summary['reorder_reminders']
        ));

        return Command::SUCCESS;
    }
}
