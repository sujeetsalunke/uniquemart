<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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

            $maxExisting = $this->resolveMaxExistingSequence($companyId, $prefix, $fiscalYear);

            if (! $counter) {
                $nextSeq = max(1, $maxExisting + 1);
                DB::table('sequence_counters')->insert([
                    'company_id' => $companyId,
                    'prefix' => $prefix,
                    'fiscal_year' => $fiscalYear,
                    'last_sequence' => $nextSeq,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $nextSeq = max($counter->last_sequence + 1, $maxExisting + 1);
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

    /**
     * Resolve the highest sequence number already used in tables for given prefix and fiscal year.
     */
    protected function resolveMaxExistingSequence(int $companyId, string $prefix, string $fiscalYear): int
    {
        $prefix = strtoupper($prefix);
        $pattern = "{$prefix}/{$fiscalYear}/%";

        if ($prefix === 'QT' && Schema::hasTable('quotations')) {
            return (int) DB::table('quotations')
                ->where('company_id', $companyId)
                ->where('quotation_number', 'like', $pattern)
                ->pluck('quotation_number')
                ->map(fn ($code) => (int) substr(strrchr($code, '/'), 1))
                ->max();
        }

        if ($prefix === 'LD' && Schema::hasTable('leads')) {
            return (int) DB::table('leads')
                ->where('company_id', $companyId)
                ->where('lead_code', 'like', $pattern)
                ->pluck('lead_code')
                ->map(fn ($code) => (int) substr(strrchr($code, '/'), 1))
                ->max();
        }

        if ($prefix === 'CUST' && Schema::hasTable('customers')) {
            return (int) DB::table('customers')
                ->where('company_id', $companyId)
                ->where('customer_code', 'like', $pattern)
                ->pluck('customer_code')
                ->map(fn ($code) => (int) substr(strrchr($code, '/'), 1))
                ->max();
        }

        if (in_array($prefix, ['OR', 'ORD'], true) && Schema::hasTable('orders')) {
            return (int) DB::table('orders')
                ->where('company_id', $companyId)
                ->where('order_number', 'like', $pattern)
                ->pluck('order_number')
                ->map(fn ($code) => (int) substr(strrchr($code, '/'), 1))
                ->max();
        }

        if ($prefix === 'DC' && Schema::hasTable('order_dispatches')) {
            return (int) DB::table('order_dispatches')
                ->where('company_id', $companyId)
                ->where('challan_number', 'like', $pattern)
                ->pluck('challan_number')
                ->map(fn ($code) => (int) substr(strrchr($code, '/'), 1))
                ->max();
        }

        if ($prefix === 'RCPT' && Schema::hasTable('order_payments')) {
            return (int) DB::table('order_payments')
                ->where('company_id', $companyId)
                ->where('receipt_number', 'like', $pattern)
                ->pluck('receipt_number')
                ->map(fn ($code) => (int) substr(strrchr($code, '/'), 1))
                ->max();
        }

        return 0;
    }
}
