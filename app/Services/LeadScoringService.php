<?php

namespace App\Services;

use App\Models\EmailLog;
use App\Models\Lead;
use App\Models\LeadFollowup;
use App\Models\Quotation;
use App\Models\WhatsappMessage;

class LeadScoringService
{
    protected const HIGH_VALUE_INDUSTRIES = [
        'corporate office',
        'it',
        'it companies',
        'factory',
        'manufacturing',
        'school',
        'hospital',
        'hotel',
        'government office',
        'retail',
    ];

    /**
     * Calculate deterministic 0-100 lead score with transparent breakdown.
     */
    public function scoreLead(Lead $lead): Lead
    {
        // 1. MOQ Fit (0-25)
        $moq = (int) ($lead->moq ?? 0);
        $moqScore = match (true) {
            $moq >= 1000 => 25,
            $moq >= 500 => 20,
            $moq >= 100 => 12,
            $moq >= 25 => 6,
            $moq > 0 => 2,
            default => 0,
        };

        // 2. Estimated Budget / Value (0-25)
        $budget = (float) ($lead->estimated_value ?? 0);
        $budgetScore = match (true) {
            $budget >= 500000 => 25,
            $budget >= 100000 => 20,
            $budget >= 25000 => 12,
            $budget > 0 => 6,
            default => 0,
        };

        // 3. Industry & B2B Fit (0-20)
        $industryLower = mb_strtolower(trim((string) ($lead->industry ?? '')));
        $industryPts = in_array($industryLower, self::HIGH_VALUE_INDUSTRIES, true) ? 15 : ($industryLower ? 5 : 0);
        $b2bBonus = (! empty($lead->gst_number) || $lead->is_existing_customer) ? 5 : 0;
        $industryScore = min(20, $industryPts + $b2bBonus);

        // 4. Engagement & Intent (0-30)
        $connectedCalls = LeadFollowup::withoutGlobalScopes()
            ->where('lead_id', $lead->id)
            ->whereIn('outcome', ['called_connected', 'meeting_scheduled', 'quote_requested'])
            ->count();

        $inboundWhatsapp = WhatsappMessage::withoutGlobalScopes()
            ->where('lead_id', $lead->id)
            ->where('direction', 'inbound')
            ->count();

        $emailsSent = EmailLog::withoutGlobalScopes()
            ->where('lead_id', $lead->id)
            ->where('status', 'sent')
            ->count();

        $touchScore = min(15, ($connectedCalls + $inboundWhatsapp + $emailsSent) * 5);

        $hasAcceptedQuote = Quotation::withoutGlobalScopes()
            ->where('lead_id', $lead->id)
            ->where('customer_acceptance', 'accepted')
            ->exists();

        $hasAnyQuote = $hasAcceptedQuote || Quotation::withoutGlobalScopes()
            ->where('lead_id', $lead->id)
            ->exists();

        $quoteScore = $hasAcceptedQuote ? 15 : ($hasAnyQuote ? 10 : 0);
        $engagementScore = min(30, $touchScore + $quoteScore);

        $total = min(100, $moqScore + $budgetScore + $industryScore + $engagementScore);
        $grade = match (true) {
            $total >= 70 => 'hot',
            $total >= 40 => 'warm',
            default => 'cold',
        };

        $lead->updateQuietly([
            'lead_score' => $total,
            'lead_grade' => $grade,
            'score_breakdown' => [
                'moq' => ['score' => $moqScore, 'max' => 25, 'value' => $moq],
                'budget' => ['score' => $budgetScore, 'max' => 25, 'value' => $budget],
                'industry_fit' => ['score' => $industryScore, 'max' => 20, 'industry' => $lead->industry],
                'engagement' => ['score' => $engagementScore, 'max' => 30, 'touches' => $connectedCalls + $inboundWhatsapp + $emailsSent, 'has_quote' => $hasAnyQuote],
            ],
            'score_updated_at' => now(),
        ]);

        return $lead->fresh();
    }

    public function recalculateForCompany(?int $companyId = null): int
    {
        $leads = Lead::withoutGlobalScopes()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->whereNull('won_at')
            ->whereNull('lost_at')
            ->get();

        foreach ($leads as $lead) {
            $this->scoreLead($lead);
        }

        return $leads->count();
    }
}
