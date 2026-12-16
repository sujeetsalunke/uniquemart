<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadFollowup;
use App\Models\Order;
use App\Models\OrderArtworkProof;
use App\Models\OrderDispatch;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\OrderProductionStage;
use App\Models\Quotation;
use App\Models\QuotationItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public const SUITES = [
        [
            'id' => 'executive',
            'label' => 'Executive & Revenue',
            'description' => 'High-level P&L, conversion velocity, and period growth.',
            'reports' => [
                ['key' => 'executive_overview', 'slug' => 'executive-overview', 'label' => 'Executive P&L & Revenue', 'description' => 'Quoted vs confirmed orders, cash collected, receivables, and gross margin.'],
                ['key' => 'pipeline_funnel', 'slug' => 'pipeline-funnel', 'label' => 'Pipeline Funnel & Velocity', 'description' => 'Stage-by-stage drop-off from inbound lead to delivered order.'],
                ['key' => 'growth_comparison', 'slug' => 'growth-comparison', 'label' => 'Period Growth Comparison', 'description' => 'Compare leads, quotes, orders, and cash against the prior period.'],
            ],
        ],
        [
            'id' => 'leads',
            'label' => 'Leads & Telecallers',
            'description' => 'Acquisition ROI, rep scorecards, and lost deal reasons.',
            'reports' => [
                ['key' => 'lead_source_roi', 'slug' => 'lead-source-roi', 'label' => 'Lead Source & Industry ROI', 'description' => 'Volume, win %, and pipeline value across every inquiry channel.'],
                ['key' => 'team_scorecard', 'slug' => 'team-scorecard', 'label' => 'Telecaller & Sales Scorecard', 'description' => 'Rep-wise conversion, follow-up calls completed, SLA breaches, and revenue.'],
                ['key' => 'lost_lead_analysis', 'slug' => 'lost-lead-analysis', 'label' => 'Lost Lead & Drop-off Reasons', 'description' => 'Root-cause analysis of lost deals and missed revenue.'],
            ],
        ],
        [
            'id' => 'quotations',
            'label' => 'Quotations & Margins',
            'description' => 'Proposal win rates, revisions, and discount approvals.',
            'reports' => [
                ['key' => 'quotation_performance', 'slug' => 'quotation-performance', 'label' => 'Quotation Win/Loss & Revisions', 'description' => 'Acceptance rates and revision counts across quotation statuses.'],
                ['key' => 'discount_governance', 'slug' => 'discount-governance', 'label' => 'Discount & Margin Governance', 'description' => 'Audit >10% discount requests, approvers, and total discount given.'],
            ],
        ],
        [
            'id' => 'finance',
            'label' => 'Finance, GST & Receivables',
            'description' => 'Aging dues, GSTR-1 HSN totals, and payment receipts.',
            'reports' => [
                ['key' => 'receivables_aging', 'slug' => 'receivables-aging', 'label' => 'Outstanding Receivables Aging', 'description' => 'Unpaid order balances grouped into 0–15, 16–30, 31–60, and 60+ days.'],
                ['key' => 'gst_summary', 'slug' => 'gst-summary', 'label' => 'GST & HSN Tax Summary', 'description' => 'HSN-wise taxable value, CGST, SGST, and IGST breakdown for GST filing.'],
                ['key' => 'payment_register', 'slug' => 'payment-register', 'label' => 'Payment Collection Register', 'description' => 'Complete receipt ledger (RCPT) by mode, UTR reference, and order.'],
            ],
        ],
        [
            'id' => 'operations',
            'label' => 'Production & Dispatch',
            'description' => 'Shop-floor bottlenecks, job-work vendors, and courier challans.',
            'reports' => [
                ['key' => 'production_bottlenecks', 'slug' => 'production-bottlenecks', 'label' => 'Production & Dispatch Bottlenecks', 'description' => 'Open production stages, pending artwork proofs, and overdue dispatches.'],
                ['key' => 'vendor_jobwork', 'slug' => 'vendor-jobwork', 'label' => 'Vendor Job-Work Performance', 'description' => 'Outsourced printing/embroidery completion rates by vendor.'],
                ['key' => 'dispatch_tracker', 'slug' => 'dispatch-tracker', 'label' => 'Dispatch & Delivery Tracker', 'description' => 'Delivery challans (DC), courier tracking, boxes, and delivery status.'],
            ],
        ],
        [
            'id' => 'catalog',
            'label' => 'Products & Customers',
            'description' => 'Top-selling SKUs, branding demand, and repeat buyers.',
            'reports' => [
                ['key' => 'product_demand', 'slug' => 'product-demand', 'label' => 'Product, Category & Branding Demand', 'description' => 'Quoted vs ordered quantities and revenue per product and category.'],
                ['key' => 'customer_clv', 'slug' => 'customer-clv', 'label' => 'Customer Lifetime Value (CLV)', 'description' => 'Top corporate accounts ranked by orders, total spend, and repeat business.'],
            ],
        ],
    ];

    public function resolveKeyBySlug(string $slug): ?string
    {
        foreach (self::SUITES as $suite) {
            foreach ($suite['reports'] as $rep) {
                if ($rep['slug'] === $slug || $rep['key'] === $slug) {
                    return $rep['key'];
                }
            }
        }

        return null;
    }

    public function getSlugByKey(string $key): string
    {
        foreach (self::SUITES as $suite) {
            foreach ($suite['reports'] as $rep) {
                if ($rep['key'] === $key) {
                    return $rep['slug'];
                }
            }
        }

        return 'executive-overview';
    }

    public function getReport(int $companyId, string $reportKey, array $filters = []): array
    {
        $from = Carbon::parse($filters['from'] ?? now()->startOfMonth()->toDateString())->startOfDay();
        $to = Carbon::parse($filters['to'] ?? now()->toDateString())->endOfDay();
        $ownerId = ! empty($filters['owner_id']) ? (int) $filters['owner_id'] : null;

        return match ($reportKey) {
            'executive_overview' => $this->executiveOverview($companyId, $from, $to, $ownerId),
            'pipeline_funnel' => $this->pipelineFunnel($companyId, $from, $to, $ownerId),
            'growth_comparison' => $this->growthComparison($companyId, $from, $to, $ownerId),
            'lead_source_roi' => $this->leadSourceRoi($companyId, $from, $to, $ownerId),
            'team_scorecard' => $this->teamScorecard($companyId, $from, $to),
            'lost_lead_analysis' => $this->lostLeadAnalysis($companyId, $from, $to, $ownerId),
            'quotation_performance' => $this->quotationPerformance($companyId, $from, $to, $ownerId),
            'discount_governance' => $this->discountGovernance($companyId, $from, $to, $ownerId),
            'receivables_aging' => $this->receivablesAging($companyId, $ownerId),
            'gst_summary' => $this->gstSummary($companyId, $from, $to, $ownerId),
            'payment_register' => $this->paymentRegister($companyId, $from, $to),
            'production_bottlenecks' => $this->productionBottlenecks($companyId),
            'vendor_jobwork' => $this->vendorJobwork($companyId, $from, $to),
            'dispatch_tracker' => $this->dispatchTracker($companyId, $from, $to),
            'product_demand' => $this->productDemand($companyId, $from, $to),
            'customer_clv' => $this->customerClv($companyId, $from, $to),
            default => $this->executiveOverview($companyId, $from, $to, $ownerId),
        };
    }

    public function generateCsv(array $report): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $report['export_headers'] ?? []);
        foreach ($report['export_rows'] ?? [] as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv ?: '';
    }

    private function executiveOverview(int $companyId, Carbon $from, Carbon $to, ?int $ownerId): array
    {
        $quotesQuery = Quotation::where('company_id', $companyId)->whereBetween('created_at', [$from, $to]);
        $ordersQuery = Order::where('company_id', $companyId)->where('status', '!=', 'cancelled')->whereBetween('created_at', [$from, $to]);
        if ($ownerId) {
            $quotesQuery->where('created_by_id', $ownerId);
            $ordersQuery->where('created_by_id', $ownerId);
        }

        $quotedTotal = (float) (clone $quotesQuery)->sum('total_amount');
        $orders = (clone $ordersQuery)->with('items.product')->get();
        $confirmedRevenue = (float) $orders->sum('total_amount');
        $collectedCash = (float) OrderPayment::where('company_id', $companyId)
            ->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');
        $pendingReceivables = (float) Order::where('company_id', $companyId)
            ->where('status', '!=', 'cancelled')
            ->sum('balance_amount');

        $estimatedCost = 0.0;
        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $baseCost = (float) ($item->product?->base_cost ?? 0);
                $estimatedCost += $baseCost * (int) $item->quantity;
            }
        }
        $taxableRevenue = (float) $orders->sum('taxable_amount');
        $estimatedGrossMargin = max(0, $taxableRevenue - $estimatedCost);
        $aov = $orders->count() > 0 ? round($confirmedRevenue / $orders->count(), 2) : 0.0;

        $monthlyMap = [];
        foreach ($orders as $ord) {
            $monthKey = $ord->created_at->format('Y-m');
            $monthLabel = $ord->created_at->format('M Y');
            if (! isset($monthlyMap[$monthKey])) {
                $monthlyMap[$monthKey] = ['month' => $monthLabel, 'orders' => 0, 'revenue' => 0.0, 'paid' => 0.0, 'balance' => 0.0];
            }
            $monthlyMap[$monthKey]['orders']++;
            $monthlyMap[$monthKey]['revenue'] += (float) $ord->total_amount;
            $monthlyMap[$monthKey]['paid'] += (float) $ord->paid_amount;
            $monthlyMap[$monthKey]['balance'] += (float) $ord->balance_amount;
        }
        ksort($monthlyMap);

        $rows = array_values(array_map(fn ($m) => [
            'month' => $m['month'],
            'orders_count' => $m['orders'],
            'revenue' => round($m['revenue'], 2),
            'paid' => round($m['paid'], 2),
            'balance' => round($m['balance'], 2),
        ], $monthlyMap));

        return [
            'key' => 'executive_overview',
            'title' => 'Executive P&L & Revenue Overview',
            'subtitle' => 'Confirmed order revenue, cash collected, receivables, and estimated gross margin.',
            'kpis' => [
                ['label' => 'Quoted Value', 'value' => $this->inr($quotedTotal), 'tone' => 'neutral'],
                ['label' => 'Confirmed Orders', 'value' => $this->inr($confirmedRevenue), 'tone' => 'info'],
                ['label' => 'Cash Collected', 'value' => $this->inr($collectedCash), 'tone' => 'success'],
                ['label' => 'Pending Receivables', 'value' => $this->inr($pendingReceivables), 'tone' => 'warning'],
                ['label' => 'Est. Gross Margin', 'value' => $this->inr($estimatedGrossMargin), 'tone' => 'brand'],
                ['label' => 'Avg Order Value', 'value' => $this->inr($aov), 'tone' => 'neutral'],
            ],
            'chart' => array_map(fn ($r) => ['label' => $r['month'], 'value' => $r['revenue'], 'display' => $this->inr($r['revenue'])], $rows),
            'columns' => [
                ['key' => 'month', 'label' => 'Month'],
                ['key' => 'orders_count', 'label' => 'Confirmed Orders', 'align' => 'right'],
                ['key' => 'revenue', 'label' => 'Order Value (₹)', 'format' => 'currency', 'align' => 'right'],
                ['key' => 'paid', 'label' => 'Paid (₹)', 'format' => 'currency', 'align' => 'right'],
                ['key' => 'balance', 'label' => 'Balance Due (₹)', 'format' => 'currency', 'align' => 'right'],
            ],
            'rows' => $rows,
            'export_headers' => ['Month', 'Confirmed Orders', 'Order Value', 'Paid', 'Balance Due'],
            'export_rows' => array_map(fn ($r) => [$r['month'], $r['orders_count'], $r['revenue'], $r['paid'], $r['balance']], $rows),
        ];
    }

    private function pipelineFunnel(int $companyId, Carbon $from, Carbon $to, ?int $ownerId): array
    {
        $leadBase = Lead::where('company_id', $companyId)->whereBetween('created_at', [$from, $to]);
        if ($ownerId) {
            $leadBase->where('owner_id', $ownerId);
        }

        $totalLeads = (clone $leadBase)->count();
        $contactedLeads = (clone $leadBase)->whereNotNull('last_contacted_at')->count();
        $quotedLeads = (clone $leadBase)->has('quotations')->count();
        $wonLeads = (clone $leadBase)->whereNotNull('won_at')->count();

        $ordersCount = Order::where('company_id', $companyId)->where('status', '!=', 'cancelled')->whereBetween('created_at', [$from, $to])->count();
        $deliveredCount = Order::where('company_id', $companyId)->where('status', 'delivered')->whereBetween('created_at', [$from, $to])->count();

        $wonCollection = (clone $leadBase)->whereNotNull('won_at')->get(['created_at', 'won_at']);
        $avgDaysToWin = $wonCollection->count() > 0
            ? round($wonCollection->avg(fn ($l) => $l->created_at->diffInDays($l->won_at)), 1)
            : 0.0;

        $stages = [
            ['stage' => '1. Total Inbound Leads', 'count' => $totalLeads, 'pct' => 100.0],
            ['stage' => '2. Contacted / Engaged', 'count' => $contactedLeads, 'pct' => $this->pct($contactedLeads, $totalLeads)],
            ['stage' => '3. Quotation Generated', 'count' => $quotedLeads, 'pct' => $this->pct($quotedLeads, $totalLeads)],
            ['stage' => '4. Leads Won', 'count' => $wonLeads, 'pct' => $this->pct($wonLeads, $totalLeads)],
            ['stage' => '5. Confirmed Orders', 'count' => $ordersCount, 'pct' => $this->pct($ordersCount, $totalLeads)],
            ['stage' => '6. Delivered Orders', 'count' => $deliveredCount, 'pct' => $this->pct($deliveredCount, $totalLeads)],
        ];

        return [
            'key' => 'pipeline_funnel',
            'title' => 'Sales Pipeline Funnel & Velocity',
            'subtitle' => 'Stage-by-stage conversion from inbound lead to delivered order.',
            'kpis' => [
                ['label' => 'Inbound Leads', 'value' => (string) $totalLeads, 'tone' => 'info'],
                ['label' => 'Lead → Quote %', 'value' => $this->pct($quotedLeads, $totalLeads).'%', 'tone' => 'neutral'],
                ['label' => 'Lead → Won %', 'value' => $this->pct($wonLeads, $totalLeads).'%', 'tone' => 'success'],
                ['label' => 'Avg Days to Win', 'value' => $avgDaysToWin.' days', 'tone' => 'brand'],
            ],
            'chart' => array_map(fn ($s) => ['label' => $s['stage'], 'value' => $s['count'], 'display' => "{$s['count']} ({$s['pct']}%)"], $stages),
            'columns' => [
                ['key' => 'stage', 'label' => 'Pipeline Stage'],
                ['key' => 'count', 'label' => 'Count', 'align' => 'right'],
                ['key' => 'pct', 'label' => 'Funnel Share %', 'align' => 'right'],
            ],
            'rows' => $stages,
            'export_headers' => ['Pipeline Stage', 'Count', 'Funnel Share %'],
            'export_rows' => array_map(fn ($s) => [$s['stage'], $s['count'], $s['pct'].'%'], $stages),
        ];
    }

    private function growthComparison(int $companyId, Carbon $from, Carbon $to, ?int $ownerId): array
    {
        $days = max(1, (int) $from->diffInDays($to) + 1);
        $prevTo = (clone $from)->subDay()->endOfDay();
        $prevFrom = (clone $prevTo)->subDays($days - 1)->startOfDay();

        $metrics = [
            [
                'metric' => 'Inbound Leads',
                'current' => Lead::where('company_id', $companyId)->whereBetween('created_at', [$from, $to])->when($ownerId, fn ($q) => $q->where('owner_id', $ownerId))->count(),
                'previous' => Lead::where('company_id', $companyId)->whereBetween('created_at', [$prevFrom, $prevTo])->when($ownerId, fn ($q) => $q->where('owner_id', $ownerId))->count(),
                'is_currency' => false,
            ],
            [
                'metric' => 'Quotations Value (₹)',
                'current' => (float) Quotation::where('company_id', $companyId)->whereBetween('created_at', [$from, $to])->when($ownerId, fn ($q) => $q->where('created_by_id', $ownerId))->sum('total_amount'),
                'previous' => (float) Quotation::where('company_id', $companyId)->whereBetween('created_at', [$prevFrom, $prevTo])->when($ownerId, fn ($q) => $q->where('created_by_id', $ownerId))->sum('total_amount'),
                'is_currency' => true,
            ],
            [
                'metric' => 'Confirmed Order Value (₹)',
                'current' => (float) Order::where('company_id', $companyId)->where('status', '!=', 'cancelled')->whereBetween('created_at', [$from, $to])->when($ownerId, fn ($q) => $q->where('created_by_id', $ownerId))->sum('total_amount'),
                'previous' => (float) Order::where('company_id', $companyId)->where('status', '!=', 'cancelled')->whereBetween('created_at', [$prevFrom, $prevTo])->when($ownerId, fn ($q) => $q->where('created_by_id', $ownerId))->sum('total_amount'),
                'is_currency' => true,
            ],
            [
                'metric' => 'Payment Collections (₹)',
                'current' => (float) OrderPayment::where('company_id', $companyId)->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])->sum('amount'),
                'previous' => (float) OrderPayment::where('company_id', $companyId)->whereBetween('payment_date', [$prevFrom->toDateString(), $prevTo->toDateString()])->sum('amount'),
                'is_currency' => true,
            ],
        ];

        $rows = array_map(function ($m) {
            $diff = $m['current'] - $m['previous'];
            $growth = $m['previous'] > 0 ? round(($diff / $m['previous']) * 100, 1) : ($m['current'] > 0 ? 100.0 : 0.0);

            return [
                'metric' => $m['metric'],
                'current_display' => $m['is_currency'] ? $this->inr($m['current']) : (string) $m['current'],
                'previous_display' => $m['is_currency'] ? $this->inr($m['previous']) : (string) $m['previous'],
                'growth_pct' => ($growth >= 0 ? '+' : '').$growth.'%',
            ];
        }, $metrics);

        return [
            'key' => 'growth_comparison',
            'title' => 'Period-over-Period Growth Comparison',
            'subtitle' => "Comparing {$from->toDateString()}–{$to->toDateString()} against prior {$days}-day window ({$prevFrom->toDateString()}–{$prevTo->toDateString()}).",
            'kpis' => [
                ['label' => 'Leads Growth', 'value' => $rows[0]['growth_pct'], 'tone' => str_starts_with($rows[0]['growth_pct'], '+') ? 'success' : 'danger'],
                ['label' => 'Quotes Growth', 'value' => $rows[1]['growth_pct'], 'tone' => str_starts_with($rows[1]['growth_pct'], '+') ? 'success' : 'danger'],
                ['label' => 'Orders Growth', 'value' => $rows[2]['growth_pct'], 'tone' => str_starts_with($rows[2]['growth_pct'], '+') ? 'success' : 'danger'],
                ['label' => 'Cash Growth', 'value' => $rows[3]['growth_pct'], 'tone' => str_starts_with($rows[3]['growth_pct'], '+') ? 'success' : 'danger'],
            ],
            'columns' => [
                ['key' => 'metric', 'label' => 'Business Metric'],
                ['key' => 'current_display', 'label' => 'Selected Period', 'align' => 'right'],
                ['key' => 'previous_display', 'label' => 'Previous Period', 'align' => 'right'],
                ['key' => 'growth_pct', 'label' => 'Change %', 'align' => 'right'],
            ],
            'rows' => $rows,
            'export_headers' => ['Metric', 'Selected Period', 'Previous Period', 'Change %'],
            'export_rows' => array_map(fn ($r) => [$r['metric'], $r['current_display'], $r['previous_display'], $r['growth_pct']], $rows),
        ];
    }

    private function leadSourceRoi(int $companyId, Carbon $from, Carbon $to, ?int $ownerId): array
    {
        $leads = Lead::where('company_id', $companyId)
            ->whereBetween('created_at', [$from, $to])
            ->when($ownerId, fn ($q) => $q->where('owner_id', $ownerId))
            ->with('source')
            ->get();

        $grouped = [];
        foreach ($leads as $lead) {
            $sourceName = $lead->source?->name ?? 'Unassigned Source';
            if (! isset($grouped[$sourceName])) {
                $grouped[$sourceName] = ['source' => $sourceName, 'total' => 0, 'won' => 0, 'lost' => 0, 'pipeline_value' => 0.0];
            }
            $grouped[$sourceName]['total']++;
            if ($lead->won_at) {
                $grouped[$sourceName]['won']++;
            }
            if ($lead->lost_at) {
                $grouped[$sourceName]['lost']++;
            }
            $grouped[$sourceName]['pipeline_value'] += (float) $lead->estimated_value;
        }

        $rows = array_values(array_map(fn ($g) => [
            'source' => $g['source'],
            'total' => $g['total'],
            'won' => $g['won'],
            'lost' => $g['lost'],
            'conversion_pct' => $this->pct($g['won'], $g['total']).'%',
            'pipeline_value' => round($g['pipeline_value'], 2),
        ], $grouped));

        usort($rows, fn ($a, $b) => $b['total'] <=> $a['total']);

        return [
            'key' => 'lead_source_roi',
            'title' => 'Lead Source & Channel ROI',
            'subtitle' => 'Lead volume, conversion rate, and estimated pipeline value by acquisition channel.',
            'kpis' => [
                ['label' => 'Active Sources', 'value' => (string) count($rows), 'tone' => 'info'],
                ['label' => 'Total Leads', 'value' => (string) $leads->count(), 'tone' => 'neutral'],
                ['label' => 'Total Won', 'value' => (string) $leads->whereNotNull('won_at')->count(), 'tone' => 'success'],
                ['label' => 'Pipeline Value', 'value' => $this->inr((float) $leads->sum('estimated_value')), 'tone' => 'brand'],
            ],
            'chart' => array_map(fn ($r) => ['label' => $r['source'], 'value' => $r['total'], 'display' => "{$r['total']} leads ({$r['conversion_pct']} won)"], $rows),
            'columns' => [
                ['key' => 'source', 'label' => 'Lead Source'],
                ['key' => 'total', 'label' => 'Total Leads', 'align' => 'right'],
                ['key' => 'won', 'label' => 'Won', 'align' => 'right'],
                ['key' => 'lost', 'label' => 'Lost', 'align' => 'right'],
                ['key' => 'conversion_pct', 'label' => 'Win %', 'align' => 'right'],
                ['key' => 'pipeline_value', 'label' => 'Est. Pipeline (₹)', 'format' => 'currency', 'align' => 'right'],
            ],
            'rows' => $rows,
            'export_headers' => ['Lead Source', 'Total Leads', 'Won', 'Lost', 'Win %', 'Est. Pipeline Value'],
            'export_rows' => array_map(fn ($r) => [$r['source'], $r['total'], $r['won'], $r['lost'], $r['conversion_pct'], $r['pipeline_value']], $rows),
        ];
    }

    private function teamScorecard(int $companyId, Carbon $from, Carbon $to): array
    {
        $leads = Lead::where('company_id', $companyId)
            ->whereBetween('created_at', [$from, $to])
            ->with('owner')
            ->get();

        $followups = LeadFollowup::where('company_id', $companyId)
            ->whereBetween('scheduled_at', [$from, $to])
            ->get();

        $ordersByCreator = Order::where('company_id', $companyId)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$from, $to])
            ->select('created_by_id', DB::raw('SUM(total_amount) as revenue'))
            ->groupBy('created_by_id')
            ->pluck('revenue', 'created_by_id');

        $users = [];
        foreach ($leads as $lead) {
            $uid = $lead->owner_id;
            $name = $lead->owner?->name ?? "User #{$uid}";
            if (! isset($users[$uid])) {
                $users[$uid] = [
                    'owner' => $name,
                    'leads' => 0,
                    'won' => 0,
                    'sla_breaches' => 0,
                    'followups_done' => 0,
                    'followups_overdue' => 0,
                    'revenue' => (float) ($ordersByCreator[$uid] ?? 0),
                ];
            }
            $users[$uid]['leads']++;
            if ($lead->won_at) {
                $users[$uid]['won']++;
            }
            if ($lead->sla_breached_at) {
                $users[$uid]['sla_breaches']++;
            }
        }

        foreach ($followups as $f) {
            $uid = $f->user_id;
            if (! isset($users[$uid])) {
                continue;
            }
            if ($f->outcome !== 'pending') {
                $users[$uid]['followups_done']++;
            } elseif ($f->scheduled_at && $f->scheduled_at->isPast()) {
                $users[$uid]['followups_overdue']++;
            }
        }

        $rows = array_values(array_map(fn ($u) => [
            'owner' => $u['owner'],
            'leads' => $u['leads'],
            'won' => $u['won'],
            'win_pct' => $this->pct($u['won'], $u['leads']).'%',
            'followups_done' => $u['followups_done'],
            'followups_overdue' => $u['followups_overdue'],
            'sla_breaches' => $u['sla_breaches'],
            'revenue' => round($u['revenue'], 2),
        ], $users));

        usort($rows, fn ($a, $b) => $b['revenue'] <=> $a['revenue']);

        return [
            'key' => 'team_scorecard',
            'title' => 'Telecaller & Salesperson Scorecard',
            'subtitle' => 'Individual performance across lead conversion, follow-up discipline, SLA compliance, and closed revenue.',
            'kpis' => [
                ['label' => 'Active Reps', 'value' => (string) count($rows), 'tone' => 'info'],
                ['label' => 'Follow-ups Done', 'value' => (string) $followups->where('outcome', '!=', 'pending')->count(), 'tone' => 'success'],
                ['label' => 'SLA Breaches', 'value' => (string) $leads->whereNotNull('sla_breached_at')->count(), 'tone' => 'danger'],
                ['label' => 'Team Revenue', 'value' => $this->inr((float) $ordersByCreator->sum()), 'tone' => 'brand'],
            ],
            'columns' => [
                ['key' => 'owner', 'label' => 'Team Member'],
                ['key' => 'leads', 'label' => 'Leads', 'align' => 'right'],
                ['key' => 'won', 'label' => 'Won', 'align' => 'right'],
                ['key' => 'win_pct', 'label' => 'Win %', 'align' => 'right'],
                ['key' => 'followups_done', 'label' => 'Calls Done', 'align' => 'right'],
                ['key' => 'followups_overdue', 'label' => 'Overdue', 'align' => 'right'],
                ['key' => 'sla_breaches', 'label' => 'SLA Breach', 'align' => 'right'],
                ['key' => 'revenue', 'label' => 'Closed Revenue (₹)', 'format' => 'currency', 'align' => 'right'],
            ],
            'rows' => $rows,
            'export_headers' => ['Team Member', 'Leads', 'Won', 'Win %', 'Calls Done', 'Overdue Calls', 'SLA Breaches', 'Closed Revenue'],
            'export_rows' => array_map(fn ($r) => [$r['owner'], $r['leads'], $r['won'], $r['win_pct'], $r['followups_done'], $r['followups_overdue'], $r['sla_breaches'], $r['revenue']], $rows),
        ];
    }

    private function lostLeadAnalysis(int $companyId, Carbon $from, Carbon $to, ?int $ownerId): array
    {
        $lostLeads = Lead::where('company_id', $companyId)
            ->whereNotNull('lost_at')
            ->whereBetween('lost_at', [$from, $to])
            ->when($ownerId, fn ($q) => $q->where('owner_id', $ownerId))
            ->get();

        $reasonNames = DB::table('masters_lost_reasons')
            ->where('company_id', $companyId)
            ->pluck('reason', 'id');

        $grouped = [];
        foreach ($lostLeads as $lead) {
            $reason = $reasonNames[$lead->lost_reason_id] ?? 'Reason Not Specified';
            if (! isset($grouped[$reason])) {
                $grouped[$reason] = ['reason' => $reason, 'count' => 0, 'lost_value' => 0.0];
            }
            $grouped[$reason]['count']++;
            $grouped[$reason]['lost_value'] += (float) $lead->estimated_value;
        }

        $totalLost = $lostLeads->count();
        $rows = array_values(array_map(fn ($g) => [
            'reason' => $g['reason'],
            'count' => $g['count'],
            'share_pct' => $this->pct($g['count'], $totalLost).'%',
            'lost_value' => round($g['lost_value'], 2),
        ], $grouped));

        usort($rows, fn ($a, $b) => $b['count'] <=> $a['count']);

        return [
            'key' => 'lost_lead_analysis',
            'title' => 'Lost Lead & Drop-off Analysis',
            'subtitle' => 'Root-cause breakdown of lost inquiries and missed deal value.',
            'kpis' => [
                ['label' => 'Total Lost Deals', 'value' => (string) $totalLost, 'tone' => 'danger'],
                ['label' => 'Lost Pipeline Value', 'value' => $this->inr((float) $lostLeads->sum('estimated_value')), 'tone' => 'warning'],
                ['label' => 'Top Reason', 'value' => $rows[0]['reason'] ?? 'None', 'tone' => 'neutral'],
            ],
            'chart' => array_map(fn ($r) => ['label' => $r['reason'], 'value' => $r['count'], 'display' => "{$r['count']} ({$r['share_pct']})"], $rows),
            'columns' => [
                ['key' => 'reason', 'label' => 'Lost Reason'],
                ['key' => 'count', 'label' => 'Deals Lost', 'align' => 'right'],
                ['key' => 'share_pct', 'label' => 'Share %', 'align' => 'right'],
                ['key' => 'lost_value', 'label' => 'Lost Value (₹)', 'format' => 'currency', 'align' => 'right'],
            ],
            'rows' => $rows,
            'export_headers' => ['Lost Reason', 'Deals Lost', 'Share %', 'Lost Value'],
            'export_rows' => array_map(fn ($r) => [$r['reason'], $r['count'], $r['share_pct'], $r['lost_value']], $rows),
        ];
    }

    private function quotationPerformance(int $companyId, Carbon $from, Carbon $to, ?int $ownerId): array
    {
        $quotes = Quotation::where('company_id', $companyId)
            ->whereBetween('created_at', [$from, $to])
            ->when($ownerId, fn ($q) => $q->where('created_by_id', $ownerId))
            ->get();

        $statuses = ['draft', 'sent', 'viewed', 'accepted', 'rejected', 'expired'];
        $rows = [];
        foreach ($statuses as $st) {
            $subset = $quotes->where('customer_acceptance', $st);
            $rows[] = [
                'status' => ucfirst($st),
                'count' => $subset->count(),
                'revisions' => $subset->where('version_number', '>', 1)->count(),
                'total_value' => round((float) $subset->sum('total_amount'), 2),
            ];
        }

        $acceptedCount = $quotes->where('customer_acceptance', 'accepted')->count();

        return [
            'key' => 'quotation_performance',
            'title' => 'Quotation Win/Loss & Revision Tracker',
            'subtitle' => 'Acceptance rates, revision frequency, and commercial value by quotation status.',
            'kpis' => [
                ['label' => 'Total Quotes', 'value' => (string) $quotes->count(), 'tone' => 'info'],
                ['label' => 'Accepted', 'value' => (string) $acceptedCount, 'tone' => 'success'],
                ['label' => 'Acceptance Rate', 'value' => $this->pct($acceptedCount, $quotes->count()).'%', 'tone' => 'brand'],
                ['label' => 'Revisions (v2+)', 'value' => (string) $quotes->where('version_number', '>', 1)->count(), 'tone' => 'neutral'],
            ],
            'chart' => array_map(fn ($r) => ['label' => $r['status'], 'value' => $r['count'], 'display' => "{$r['count']} (".$this->inr($r['total_value']).")"], $rows),
            'columns' => [
                ['key' => 'status', 'label' => 'Acceptance Status'],
                ['key' => 'count', 'label' => 'Quotations', 'align' => 'right'],
                ['key' => 'revisions', 'label' => 'Revisions (v2+)', 'align' => 'right'],
                ['key' => 'total_value', 'label' => 'Total Value (₹)', 'format' => 'currency', 'align' => 'right'],
            ],
            'rows' => $rows,
            'export_headers' => ['Status', 'Quotations', 'Revisions', 'Total Value'],
            'export_rows' => array_map(fn ($r) => [$r['status'], $r['count'], $r['revisions'], $r['total_value']], $rows),
        ];
    }

    private function discountGovernance(int $companyId, Carbon $from, Carbon $to, ?int $ownerId): array
    {
        $quotes = Quotation::where('company_id', $companyId)
            ->whereBetween('created_at', [$from, $to])
            ->where(function ($q) {
                $q->where('discount_amount', '>', 0)
                    ->orWhere('internal_approval_status', '!=', 'not_required');
            })
            ->when($ownerId, fn ($q) => $q->where('created_by_id', $ownerId))
            ->with(['createdBy', 'customer', 'lead'])
            ->latest()
            ->get();

        $rows = $quotes->map(fn ($q) => [
            'quotation_number' => $q->quotation_number.' (v'.$q->version_number.')',
            'client' => $q->customer?->company_name ?? $q->lead?->company_name ?? $q->lead?->contact_name ?? 'Client',
            'creator' => $q->createdBy?->name ?? 'System',
            'approval_status' => ucfirst($q->internal_approval_status),
            'discount_amount' => round((float) $q->discount_amount, 2),
            'total_amount' => round((float) $q->total_amount, 2),
            'link' => "/quotations/{$q->id}",
        ])->values()->all();

        return [
            'key' => 'discount_governance',
            'title' => 'Discount & Margin Governance Report',
            'subtitle' => 'All discounted quotations and >10% internal approval sign-off audit.',
            'kpis' => [
                ['label' => 'Discounted Quotes', 'value' => (string) $quotes->count(), 'tone' => 'info'],
                ['label' => 'Pending Approval', 'value' => (string) $quotes->where('internal_approval_status', 'pending')->count(), 'tone' => 'warning'],
                ['label' => 'Total Discount Given', 'value' => $this->inr((float) $quotes->sum('discount_amount')), 'tone' => 'danger'],
            ],
            'columns' => [
                ['key' => 'quotation_number', 'label' => 'Quotation #', 'linkKey' => 'link'],
                ['key' => 'client', 'label' => 'Client'],
                ['key' => 'creator', 'label' => 'Prepared By'],
                ['key' => 'approval_status', 'label' => 'Approval Status'],
                ['key' => 'discount_amount', 'label' => 'Discount (₹)', 'format' => 'currency', 'align' => 'right'],
                ['key' => 'total_amount', 'label' => 'Net Quote Value (₹)', 'format' => 'currency', 'align' => 'right'],
            ],
            'rows' => $rows,
            'export_headers' => ['Quotation #', 'Client', 'Prepared By', 'Approval Status', 'Discount Amount', 'Net Quote Value'],
            'export_rows' => array_map(fn ($r) => [$r['quotation_number'], $r['client'], $r['creator'], $r['approval_status'], $r['discount_amount'], $r['total_amount']], $rows),
        ];
    }

    private function receivablesAging(int $companyId, ?int $ownerId): array
    {
        $orders = Order::where('company_id', $companyId)
            ->where('status', '!=', 'cancelled')
            ->where('balance_amount', '>', 0)
            ->when($ownerId, fn ($q) => $q->where('created_by_id', $ownerId))
            ->with('customer')
            ->orderBy('created_at', 'asc')
            ->get();

        $buckets = ['0-15 Days' => 0.0, '16-30 Days' => 0.0, '31-60 Days' => 0.0, '60+ Days' => 0.0];
        $rows = [];

        foreach ($orders as $ord) {
            $ageDays = (int) $ord->created_at->diffInDays(now());
            $bucket = match (true) {
                $ageDays <= 15 => '0-15 Days',
                $ageDays <= 30 => '16-30 Days',
                $ageDays <= 60 => '31-60 Days',
                default => '60+ Days',
            };
            $buckets[$bucket] += (float) $ord->balance_amount;

            $rows[] = [
                'order_number' => $ord->order_number,
                'customer' => $ord->customer?->company_name ?? 'Customer',
                'age_days' => $ageDays.' days',
                'bucket' => $bucket,
                'total_amount' => round((float) $ord->total_amount, 2),
                'paid_amount' => round((float) $ord->paid_amount, 2),
                'balance_amount' => round((float) $ord->balance_amount, 2),
                'link' => "/orders/{$ord->id}?tab=payments",
            ];
        }

        return [
            'key' => 'receivables_aging',
            'title' => 'Outstanding Receivables & Aging Buckets',
            'subtitle' => 'Unpaid order balances grouped by age since confirmation.',
            'kpis' => [
                ['label' => 'Total Outstanding', 'value' => $this->inr((float) $orders->sum('balance_amount')), 'tone' => 'danger'],
                ['label' => '0–15 Days', 'value' => $this->inr($buckets['0-15 Days']), 'tone' => 'info'],
                ['label' => '16–30 Days', 'value' => $this->inr($buckets['16-30 Days']), 'tone' => 'warning'],
                ['label' => '31+ Days Overdue', 'value' => $this->inr($buckets['31-60 Days'] + $buckets['60+ Days']), 'tone' => 'danger'],
            ],
            'chart' => array_map(fn ($label, $val) => ['label' => $label, 'value' => $val, 'display' => $this->inr($val)], array_keys($buckets), array_values($buckets)),
            'columns' => [
                ['key' => 'order_number', 'label' => 'Order #', 'linkKey' => 'link'],
                ['key' => 'customer', 'label' => 'Customer'],
                ['key' => 'age_days', 'label' => 'Age', 'align' => 'right'],
                ['key' => 'bucket', 'label' => 'Aging Bucket'],
                ['key' => 'total_amount', 'label' => 'Total (₹)', 'format' => 'currency', 'align' => 'right'],
                ['key' => 'paid_amount', 'label' => 'Paid (₹)', 'format' => 'currency', 'align' => 'right'],
                ['key' => 'balance_amount', 'label' => 'Balance Due (₹)', 'format' => 'currency', 'align' => 'right'],
            ],
            'rows' => $rows,
            'export_headers' => ['Order #', 'Customer', 'Age', 'Aging Bucket', 'Total Amount', 'Paid Amount', 'Balance Due'],
            'export_rows' => array_map(fn ($r) => [$r['order_number'], $r['customer'], $r['age_days'], $r['bucket'], $r['total_amount'], $r['paid_amount'], $r['balance_amount']], $rows),
        ];
    }

    private function gstSummary(int $companyId, Carbon $from, Carbon $to, ?int $ownerId): array
    {
        $items = OrderItem::where('company_id', $companyId)
            ->whereHas('order', function ($q) use ($from, $to, $ownerId) {
                $q->where('status', '!=', 'cancelled')
                    ->whereBetween('created_at', [$from, $to])
                    ->when($ownerId, fn ($oq) => $oq->where('created_by_id', $ownerId));
            })
            ->get();

        $hsnMap = [];
        foreach ($items as $it) {
            $key = ($it->hsn_code ?: 'UNSPECIFIED').'|'.(float) $it->gst_rate;
            if (! isset($hsnMap[$key])) {
                $hsnMap[$key] = [
                    'hsn_code' => $it->hsn_code ?: 'N/A',
                    'gst_rate' => (float) $it->gst_rate.'%',
                    'qty' => 0,
                    'taxable' => 0.0,
                    'cgst' => 0.0,
                    'sgst' => 0.0,
                    'igst' => 0.0,
                    'total' => 0.0,
                ];
            }
            $hsnMap[$key]['qty'] += (int) $it->quantity;
            $hsnMap[$key]['taxable'] += (float) $it->taxable_amount;
            $hsnMap[$key]['cgst'] += (float) $it->cgst_amount;
            $hsnMap[$key]['sgst'] += (float) $it->sgst_amount;
            $hsnMap[$key]['igst'] += (float) $it->igst_amount;
            $hsnMap[$key]['total'] += (float) $it->total_amount;
        }

        $rows = array_values(array_map(fn ($h) => [
            'hsn_code' => $h['hsn_code'],
            'gst_rate' => $h['gst_rate'],
            'qty' => $h['qty'],
            'taxable' => round($h['taxable'], 2),
            'cgst' => round($h['cgst'], 2),
            'sgst' => round($h['sgst'], 2),
            'igst' => round($h['igst'], 2),
            'total' => round($h['total'], 2),
        ], $hsnMap));

        return [
            'key' => 'gst_summary',
            'title' => 'GST & HSN Tax Summary (GSTR-1 Ready)',
            'subtitle' => 'HSN-wise taxable value, CGST, SGST, and IGST totals across confirmed orders.',
            'kpis' => [
                ['label' => 'Taxable Value', 'value' => $this->inr((float) $items->sum('taxable_amount')), 'tone' => 'info'],
                ['label' => 'CGST + SGST', 'value' => $this->inr((float) ($items->sum('cgst_amount') + $items->sum('sgst_amount'))), 'tone' => 'neutral'],
                ['label' => 'IGST', 'value' => $this->inr((float) $items->sum('igst_amount')), 'tone' => 'neutral'],
                ['label' => 'Total GST Liability', 'value' => $this->inr((float) $items->sum('tax_amount')), 'tone' => 'brand'],
            ],
            'columns' => [
                ['key' => 'hsn_code', 'label' => 'HSN Code'],
                ['key' => 'gst_rate', 'label' => 'GST %', 'align' => 'right'],
                ['key' => 'qty', 'label' => 'Total Qty', 'align' => 'right'],
                ['key' => 'taxable', 'label' => 'Taxable (₹)', 'format' => 'currency', 'align' => 'right'],
                ['key' => 'cgst', 'label' => 'CGST (₹)', 'format' => 'currency', 'align' => 'right'],
                ['key' => 'sgst', 'label' => 'SGST (₹)', 'format' => 'currency', 'align' => 'right'],
                ['key' => 'igst', 'label' => 'IGST (₹)', 'format' => 'currency', 'align' => 'right'],
                ['key' => 'total', 'label' => 'Total (₹)', 'format' => 'currency', 'align' => 'right'],
            ],
            'rows' => $rows,
            'export_headers' => ['HSN Code', 'GST Rate', 'Qty', 'Taxable Value', 'CGST', 'SGST', 'IGST', 'Total Value'],
            'export_rows' => array_map(fn ($r) => [$r['hsn_code'], $r['gst_rate'], $r['qty'], $r['taxable'], $r['cgst'], $r['sgst'], $r['igst'], $r['total']], $rows),
        ];
    }

    private function paymentRegister(int $companyId, Carbon $from, Carbon $to): array
    {
        $payments = OrderPayment::where('company_id', $companyId)
            ->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
            ->with(['order.customer', 'paymentMode', 'bankAccount'])
            ->latest('payment_date')
            ->get();

        $rows = $payments->map(fn ($p) => [
            'receipt_number' => $p->receipt_number,
            'payment_date' => $p->payment_date?->toDateString() ?? '',
            'order_number' => $p->order?->order_number ?? '—',
            'customer' => $p->order?->customer?->company_name ?? '—',
            'payment_type' => ucfirst($p->payment_type),
            'mode' => $p->paymentMode?->name ?? $p->payment_mode,
            'reference' => $p->transaction_reference ?: '—',
            'amount' => round((float) $p->amount, 2),
            'link' => $p->order_id ? "/orders/{$p->order_id}?tab=payments" : null,
        ])->values()->all();

        return [
            'key' => 'payment_register',
            'title' => 'Payment Collection & Receipt Register',
            'subtitle' => 'All payment receipts logged by mode, bank account, and order reference.',
            'kpis' => [
                ['label' => 'Total Receipts', 'value' => (string) $payments->count(), 'tone' => 'info'],
                ['label' => 'Total Collected', 'value' => $this->inr((float) $payments->sum('amount')), 'tone' => 'success'],
                ['label' => 'Advance Payments', 'value' => $this->inr((float) $payments->where('payment_type', 'advance')->sum('amount')), 'tone' => 'neutral'],
                ['label' => 'Balance / Full', 'value' => $this->inr((float) $payments->whereIn('payment_type', ['balance', 'full'])->sum('amount')), 'tone' => 'brand'],
            ],
            'columns' => [
                ['key' => 'receipt_number', 'label' => 'Receipt #'],
                ['key' => 'payment_date', 'label' => 'Date'],
                ['key' => 'order_number', 'label' => 'Order #', 'linkKey' => 'link'],
                ['key' => 'customer', 'label' => 'Customer'],
                ['key' => 'payment_type', 'label' => 'Type'],
                ['key' => 'mode', 'label' => 'Mode'],
                ['key' => 'reference', 'label' => 'Ref / UTR'],
                ['key' => 'amount', 'label' => 'Amount (₹)', 'format' => 'currency', 'align' => 'right'],
            ],
            'rows' => $rows,
            'export_headers' => ['Receipt #', 'Date', 'Order #', 'Customer', 'Type', 'Mode', 'UTR / Reference', 'Amount'],
            'export_rows' => array_map(fn ($r) => [$r['receipt_number'], $r['payment_date'], $r['order_number'], $r['customer'], $r['payment_type'], $r['mode'], $r['reference'], $r['amount']], $rows),
        ];
    }

    private function productionBottlenecks(int $companyId): array
    {
        $activeOrders = Order::where('company_id', $companyId)
            ->whereNotIn('status', ['delivered', 'cancelled'])
            ->with(['customer', 'productionStages', 'artworkProofs'])
            ->get();

        $overdueDispatch = $activeOrders->filter(fn ($o) => $o->target_dispatch_date && $o->target_dispatch_date->lt(today()))->count();
        $pendingArtwork = OrderArtworkProof::where('company_id', $companyId)->whereIn('status', ['pending', 'shared'])->count();
        $inProgressStages = OrderProductionStage::where('company_id', $companyId)->where('status', 'in_progress')->count();

        $rows = $activeOrders->map(function ($ord) {
            $openStages = $ord->productionStages->whereIn('status', ['pending', 'in_progress'])->pluck('stage_name')->implode(', ');
            $isOverdue = $ord->target_dispatch_date && $ord->target_dispatch_date->lt(today());

            return [
                'order_number' => $ord->order_number,
                'customer' => $ord->customer?->company_name ?? 'Customer',
                'status' => ucwords(str_replace('_', ' ', $ord->status)),
                'target_dispatch_date' => $ord->target_dispatch_date?->toDateString() ?? 'Not Set',
                'sla_flag' => $isOverdue ? 'Overdue' : 'On Track',
                'open_stages' => $openStages ?: 'None',
                'link' => "/orders/{$ord->id}?tab=production",
            ];
        })->values()->all();

        return [
            'key' => 'production_bottlenecks',
            'title' => 'Production & Dispatch Bottleneck Monitor',
            'subtitle' => 'Active orders, pending production stages, artwork approvals, and overdue dispatch dates.',
            'kpis' => [
                ['label' => 'Active Open Orders', 'value' => (string) $activeOrders->count(), 'tone' => 'info'],
                ['label' => 'Overdue Dispatch', 'value' => (string) $overdueDispatch, 'tone' => $overdueDispatch > 0 ? 'danger' : 'success'],
                ['label' => 'Pending Artwork', 'value' => (string) $pendingArtwork, 'tone' => 'warning'],
                ['label' => 'Stages In Progress', 'value' => (string) $inProgressStages, 'tone' => 'brand'],
            ],
            'columns' => [
                ['key' => 'order_number', 'label' => 'Order #', 'linkKey' => 'link'],
                ['key' => 'customer', 'label' => 'Customer'],
                ['key' => 'status', 'label' => 'Order Status'],
                ['key' => 'target_dispatch_date', 'label' => 'Target Dispatch'],
                ['key' => 'sla_flag', 'label' => 'SLA Status'],
                ['key' => 'open_stages', 'label' => 'Pending / Active Stages'],
            ],
            'rows' => $rows,
            'export_headers' => ['Order #', 'Customer', 'Order Status', 'Target Dispatch', 'SLA Status', 'Open Stages'],
            'export_rows' => array_map(fn ($r) => [$r['order_number'], $r['customer'], $r['status'], $r['target_dispatch_date'], $r['sla_flag'], $r['open_stages']], $rows),
        ];
    }

    private function vendorJobwork(int $companyId, Carbon $from, Carbon $to): array
    {
        $stages = OrderProductionStage::where('company_id', $companyId)
            ->whereNotNull('vendor_id')
            ->whereBetween('created_at', [$from, $to])
            ->with('vendor')
            ->get();

        $grouped = [];
        foreach ($stages as $st) {
            $vName = $st->vendor?->name ?? 'Unknown Vendor';
            if (! isset($grouped[$vName])) {
                $grouped[$vName] = ['vendor' => $vName, 'service' => $st->vendor?->service_type ?? '—', 'total' => 0, 'completed' => 0, 'pending' => 0];
            }
            $grouped[$vName]['total']++;
            if ($st->status === 'completed') {
                $grouped[$vName]['completed']++;
            } elseif (in_array($st->status, ['pending', 'in_progress'], true)) {
                $grouped[$vName]['pending']++;
            }
        }

        $rows = array_values(array_map(fn ($g) => [
            'vendor' => $g['vendor'],
            'service' => ucwords(str_replace('_', ' ', $g['service'])),
            'total' => $g['total'],
            'completed' => $g['completed'],
            'pending' => $g['pending'],
            'completion_pct' => $this->pct($g['completed'], $g['total']).'%',
        ], $grouped));

        return [
            'key' => 'vendor_jobwork',
            'title' => 'Vendor Job-Work & Outsourcing Performance',
            'subtitle' => 'Outsourced printing, embroidery, and job-work completion by vendor.',
            'kpis' => [
                ['label' => 'Active Vendors', 'value' => (string) count($rows), 'tone' => 'info'],
                ['label' => 'Assigned Jobs', 'value' => (string) $stages->count(), 'tone' => 'neutral'],
                ['label' => 'Completed Jobs', 'value' => (string) $stages->where('status', 'completed')->count(), 'tone' => 'success'],
                ['label' => 'Open Jobs', 'value' => (string) $stages->whereIn('status', ['pending', 'in_progress'])->count(), 'tone' => 'warning'],
            ],
            'columns' => [
                ['key' => 'vendor', 'label' => 'Job-Work Vendor'],
                ['key' => 'service', 'label' => 'Service Type'],
                ['key' => 'total', 'label' => 'Assigned Jobs', 'align' => 'right'],
                ['key' => 'completed', 'label' => 'Completed', 'align' => 'right'],
                ['key' => 'pending', 'label' => 'Pending', 'align' => 'right'],
                ['key' => 'completion_pct', 'label' => 'Completion %', 'align' => 'right'],
            ],
            'rows' => $rows,
            'export_headers' => ['Vendor', 'Service Type', 'Assigned Jobs', 'Completed', 'Pending', 'Completion %'],
            'export_rows' => array_map(fn ($r) => [$r['vendor'], $r['service'], $r['total'], $r['completed'], $r['pending'], $r['completion_pct']], $rows),
        ];
    }

    private function dispatchTracker(int $companyId, Carbon $from, Carbon $to): array
    {
        $dispatches = OrderDispatch::where('company_id', $companyId)
            ->whereBetween('dispatch_date', [$from->toDateString(), $to->toDateString()])
            ->with(['order.customer', 'warehouse', 'packagingType'])
            ->latest('dispatch_date')
            ->get();

        $rows = $dispatches->map(fn ($d) => [
            'challan_number' => $d->challan_number,
            'dispatch_date' => $d->dispatch_date?->toDateString() ?? '',
            'order_number' => $d->order?->order_number ?? '—',
            'customer' => $d->order?->customer?->company_name ?? '—',
            'courier' => $d->courier_name,
            'tracking_number' => $d->tracking_number ?: '—',
            'boxes_count' => $d->boxes_count,
            'status' => ucfirst($d->status),
            'link' => $d->order_id ? "/orders/{$d->order_id}?tab=dispatch" : null,
        ])->values()->all();

        return [
            'key' => 'dispatch_tracker',
            'title' => 'Dispatch, Courier & Delivery Tracker',
            'subtitle' => 'All delivery challans, courier tracking numbers, boxes dispatched, and delivery confirmation.',
            'kpis' => [
                ['label' => 'Total Challans', 'value' => (string) $dispatches->count(), 'tone' => 'info'],
                ['label' => 'Delivered', 'value' => (string) $dispatches->where('status', 'delivered')->count(), 'tone' => 'success'],
                ['label' => 'In Transit / Dispatched', 'value' => (string) $dispatches->whereIn('status', ['dispatched', 'in_transit'])->count(), 'tone' => 'warning'],
                ['label' => 'Total Boxes', 'value' => (string) $dispatches->sum('boxes_count'), 'tone' => 'brand'],
            ],
            'columns' => [
                ['key' => 'challan_number', 'label' => 'Challan #'],
                ['key' => 'dispatch_date', 'label' => 'Date'],
                ['key' => 'order_number', 'label' => 'Order #', 'linkKey' => 'link'],
                ['key' => 'customer', 'label' => 'Customer'],
                ['key' => 'courier', 'label' => 'Courier'],
                ['key' => 'tracking_number', 'label' => 'Tracking #'],
                ['key' => 'boxes_count', 'label' => 'Boxes', 'align' => 'right'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
            'export_headers' => ['Challan #', 'Date', 'Order #', 'Customer', 'Courier', 'Tracking #', 'Boxes', 'Status'],
            'export_rows' => array_map(fn ($r) => [$r['challan_number'], $r['dispatch_date'], $r['order_number'], $r['customer'], $r['courier'], $r['tracking_number'], $r['boxes_count'], $r['status']], $rows),
        ];
    }

    private function productDemand(int $companyId, Carbon $from, Carbon $to): array
    {
        $orderItems = OrderItem::where('company_id', $companyId)
            ->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled')->whereBetween('created_at', [$from, $to]))
            ->with(['product.category', 'customizationOption'])
            ->get();

        $quotedQtyByProduct = QuotationItem::where('company_id', $companyId)
            ->whereBetween('created_at', [$from, $to])
            ->select('product_id', DB::raw('SUM(quantity) as qty'))
            ->groupBy('product_id')
            ->pluck('qty', 'product_id');

        $grouped = [];
        foreach ($orderItems as $it) {
            $pid = $it->product_id ?? $it->product_name_snapshot;
            if (! isset($grouped[$pid])) {
                $grouped[$pid] = [
                    'product' => $it->product_name_snapshot,
                    'category' => $it->product?->category?->name ?? 'General',
                    'quoted_qty' => (int) ($quotedQtyByProduct[$it->product_id] ?? 0),
                    'ordered_qty' => 0,
                    'revenue' => 0.0,
                ];
            }
            $grouped[$pid]['ordered_qty'] += (int) $it->quantity;
            $grouped[$pid]['revenue'] += (float) $it->total_amount;
        }

        $rows = array_values(array_map(fn ($g) => [
            'product' => $g['product'],
            'category' => $g['category'],
            'quoted_qty' => $g['quoted_qty'],
            'ordered_qty' => $g['ordered_qty'],
            'revenue' => round($g['revenue'], 2),
        ], $grouped));

        usort($rows, fn ($a, $b) => $b['revenue'] <=> $a['revenue']);

        return [
            'key' => 'product_demand',
            'title' => 'Product, Category & Branding Demand',
            'subtitle' => 'Top-ordered products comparing quoted demand vs confirmed order volume and revenue.',
            'kpis' => [
                ['label' => 'Unique Products Sold', 'value' => (string) count($rows), 'tone' => 'info'],
                ['label' => 'Total Units Ordered', 'value' => number_format((int) $orderItems->sum('quantity')), 'tone' => 'success'],
                ['label' => 'Branded Line Items', 'value' => (string) $orderItems->whereNotNull('customization_option_id')->count(), 'tone' => 'brand'],
            ],
            'chart' => array_slice(array_map(fn ($r) => ['label' => $r['product'], 'value' => $r['revenue'], 'display' => $this->inr($r['revenue'])], $rows), 0, 8),
            'columns' => [
                ['key' => 'product', 'label' => 'Product Name'],
                ['key' => 'category', 'label' => 'Category'],
                ['key' => 'quoted_qty', 'label' => 'Quoted Qty', 'align' => 'right'],
                ['key' => 'ordered_qty', 'label' => 'Ordered Qty', 'align' => 'right'],
                ['key' => 'revenue', 'label' => 'Order Revenue (₹)', 'format' => 'currency', 'align' => 'right'],
            ],
            'rows' => $rows,
            'export_headers' => ['Product', 'Category', 'Quoted Qty', 'Ordered Qty', 'Order Revenue'],
            'export_rows' => array_map(fn ($r) => [$r['product'], $r['category'], $r['quoted_qty'], $r['ordered_qty'], $r['revenue']], $rows),
        ];
    }

    private function customerClv(int $companyId, Carbon $from, Carbon $to): array
    {
        $orders = Order::where('company_id', $companyId)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$from, $to])
            ->with('customer')
            ->get();

        $grouped = [];
        foreach ($orders as $ord) {
            $cid = $ord->customer_id;
            if (! isset($grouped[$cid])) {
                $grouped[$cid] = [
                    'customer_code' => $ord->customer?->customer_code ?? '—',
                    'company_name' => $ord->customer?->company_name ?? 'Customer',
                    'orders_count' => 0,
                    'total_spend' => 0.0,
                    'paid_amount' => 0.0,
                    'balance_amount' => 0.0,
                    'last_order_date' => $ord->created_at->toDateString(),
                ];
            }
            $grouped[$cid]['orders_count']++;
            $grouped[$cid]['total_spend'] += (float) $ord->total_amount;
            $grouped[$cid]['paid_amount'] += (float) $ord->paid_amount;
            $grouped[$cid]['balance_amount'] += (float) $ord->balance_amount;
            if ($ord->created_at->toDateString() > $grouped[$cid]['last_order_date']) {
                $grouped[$cid]['last_order_date'] = $ord->created_at->toDateString();
            }
        }

        $rows = array_values(array_map(fn ($g) => [
            'customer_code' => $g['customer_code'],
            'company_name' => $g['company_name'],
            'orders_count' => $g['orders_count'],
            'total_spend' => round($g['total_spend'], 2),
            'paid_amount' => round($g['paid_amount'], 2),
            'balance_amount' => round($g['balance_amount'], 2),
            'last_order_date' => $g['last_order_date'],
        ], $grouped));

        usort($rows, fn ($a, $b) => $b['total_spend'] <=> $a['total_spend']);
        $repeatCount = count(array_filter($rows, fn ($r) => $r['orders_count'] > 1));

        return [
            'key' => 'customer_clv',
            'title' => 'Customer Lifetime Value (CLV) & Repeat Business',
            'subtitle' => 'Top B2B accounts ranked by order revenue, payment history, and repeat orders.',
            'kpis' => [
                ['label' => 'Ordering Customers', 'value' => (string) count($rows), 'tone' => 'info'],
                ['label' => 'Repeat Buyers (2+)', 'value' => (string) $repeatCount, 'tone' => 'success'],
                ['label' => 'Total Account Value', 'value' => $this->inr((float) $orders->sum('total_amount')), 'tone' => 'brand'],
            ],
            'chart' => array_slice(array_map(fn ($r) => ['label' => $r['company_name'], 'value' => $r['total_spend'], 'display' => $this->inr($r['total_spend'])], $rows), 0, 8),
            'columns' => [
                ['key' => 'customer_code', 'label' => 'Code'],
                ['key' => 'company_name', 'label' => 'Company Name'],
                ['key' => 'orders_count', 'label' => 'Orders', 'align' => 'right'],
                ['key' => 'total_spend', 'label' => 'Total Value (₹)', 'format' => 'currency', 'align' => 'right'],
                ['key' => 'paid_amount', 'label' => 'Paid (₹)', 'format' => 'currency', 'align' => 'right'],
                ['key' => 'balance_amount', 'label' => 'Balance (₹)', 'format' => 'currency', 'align' => 'right'],
                ['key' => 'last_order_date', 'label' => 'Last Order'],
            ],
            'rows' => $rows,
            'export_headers' => ['Customer Code', 'Company Name', 'Orders', 'Total Value', 'Paid', 'Balance', 'Last Order Date'],
            'export_rows' => array_map(fn ($r) => [$r['customer_code'], $r['company_name'], $r['orders_count'], $r['total_spend'], $r['paid_amount'], $r['balance_amount'], $r['last_order_date']], $rows),
        ];
    }

    private function inr(float $amount): string
    {
        return '₹'.number_format($amount, 2);
    }

    private function pct(int|float $part, int|float $total): float
    {
        if ($total <= 0) {
            return 0.0;
        }

        return round(($part / $total) * 100, 1);
    }
}
