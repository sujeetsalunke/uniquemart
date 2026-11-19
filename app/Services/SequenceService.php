<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SequenceService
{
    /**
     * Generate the Indian Fiscal Year string (April 1 - March 31).
     *
     * E.g. November 2026 -> "26-27"
     * E.g. February 2027 -> "26-27"
     * E.g. April 2027    -> "27-28"
     */
    public function getFiscalYear(?Carbon $date = null): string
    {
        $date = $date ?: Carbon::now('Asia/Kolkata');
        $year = (int) $date->format('y');
        $month = (int) $date->format('n');

        if ($month >= 4) {
            $startYear = $year;
            $endYear = ($year + 1) % 100;
        } else {
            $startYear = ($year - 1 + 100) % 100;
            $endYear = $year;
        }

        return sprintf('%02d-%02d', $startYear, $endYear);
    }

    /**
     * Atomically generate next sequential document number with row-level locking.
     * Format: {PREFIX}/{FY}/{0000} e.g. LD/26-27/0001, QT/26-27/0001, OR/26-27/0001
     */
    public function generate(int $companyId, string $prefix, ?Carbon $date = null): string
    {
        $fiscalYear = $this->getFiscalYear($date);

        return DB::transaction(function () use ($companyId, $prefix, $fiscalYear) {
            $counter = DB::table('sequence_counters')
                ->where('company_id', $companyId)
                ->where('prefix', $prefix)
                ->where('fiscal_year', $fiscalYear)
                ->lockForUpdate()
                ->first();

            if (! $counter) {
                DB::table('sequence_counters')->insert([
                    'company_id' => $companyId,
                    'prefix' => $prefix,
                    'fiscal_year' => $fiscalYear,
                    'last_sequence' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $nextSeq = 1;
            } else {
                $nextSeq = $counter->last_sequence + 1;
                DB::table('sequence_counters')
                    ->where('id', $counter->id)
                    ->update([
                        'last_sequence' => $nextSeq,
                        'updated_at' => now(),
                    ]);
            }

            return sprintf('%s/%s/%04d', strtoupper($prefix), $fiscalYear, $nextSeq);
        });
    }
}
