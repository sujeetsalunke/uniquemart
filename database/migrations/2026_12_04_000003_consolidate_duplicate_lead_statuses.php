<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $duplicatePairs = [
            'New' => 'New Lead',
            'Contacted' => 'Contacted / Follow-up',
            'Quotation Sent' => 'Quotation Shared',
            'Won' => 'Won / Order Converted',
            'Lost' => 'Lost / Closed',
        ];

        $companyIds = DB::table('companies')->pluck('id');

        foreach ($companyIds as $companyId) {
            foreach ($duplicatePairs as $duplicateName => $canonicalName) {
                $canonical = DB::table('masters_lead_statuses')
                    ->where('company_id', $companyId)
                    ->where('name', $canonicalName)
                    ->first();

                $duplicate = DB::table('masters_lead_statuses')
                    ->where('company_id', $companyId)
                    ->where('name', $duplicateName)
                    ->first();

                if ($canonical && $duplicate && $canonical->id !== $duplicate->id) {
                    DB::table('leads')
                        ->where('company_id', $companyId)
                        ->where('status_id', $duplicate->id)
                        ->update(['status_id' => $canonical->id]);

                    DB::table('masters_lead_statuses')
                        ->where('id', $duplicate->id)
                        ->delete();
                }
            }

            // Re-sequence sort_order cleanly
            $ordered = DB::table('masters_lead_statuses')
                ->where('company_id', $companyId)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            foreach ($ordered as $idx => $row) {
                DB::table('masters_lead_statuses')
                    ->where('id', $row->id)
                    ->update(['sort_order' => $idx + 1]);
            }
        }
    }

    public function down(): void
    {
        // Data consolidation migration; no destructive rollback required.
    }
};
