<?php

namespace App\Console\Commands;

use App\Services\CampaignService;
use App\Services\DripSequenceService;
use App\Services\LeadScoringService;
use Illuminate\Console\Command;

class RunMarketingCommand extends Command
{
    protected $signature = 'crm:run-marketing {--company= : Specific company ID}';

    protected $description = 'Process scheduled bulk marketing campaigns, due drip sequence steps, and recalculate lead scores';

    public function handle(
        CampaignService $campaignService,
        DripSequenceService $dripService,
        LeadScoringService $scoringService
    ): int {
        $companyId = $this->option('company') ? (int) $this->option('company') : null;

        $campaigns = $campaignService->processScheduledCampaigns($companyId);
        $drips = $dripService->processDueEnrollments($companyId);
        $scored = $scoringService->recalculateForCompany($companyId);

        $this->info("Marketing Run Complete — Campaigns: {$campaigns}, Drip Steps: {$drips}, Leads Scored: {$scored}");

        return Command::SUCCESS;
    }
}
