<?php

namespace Tests\Unit;

use App\Models\Company;
use App\Services\SequenceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SequenceServiceTest extends TestCase
{
    use RefreshDatabase;

    protected SequenceService $sequenceService;

    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sequenceService = new SequenceService;

        $this->company = Company::create([
            'name' => 'Test Company',
            'slug' => 'test-company',
            'email' => 'test@company.com',
            'phone' => '9876543210',
            'status' => 'active',
        ]);
    }

    public function test_indian_fiscal_year_calculation(): void
    {
        // November 2026 -> FY 26-27
        $nov2026 = Carbon::create(2026, 11, 15);
        $this->assertEquals('26-27', $this->sequenceService->getFiscalYear($nov2026));

        // January 2027 -> Still FY 26-27
        $jan2027 = Carbon::create(2027, 1, 10);
        $this->assertEquals('26-27', $this->sequenceService->getFiscalYear($jan2027));

        // March 31, 2027 -> Still FY 26-27
        $mar2027 = Carbon::create(2027, 3, 31);
        $this->assertEquals('26-27', $this->sequenceService->getFiscalYear($mar2027));

        // April 1, 2027 -> Switches to FY 27-28
        $apr2027 = Carbon::create(2027, 4, 1);
        $this->assertEquals('27-28', $this->sequenceService->getFiscalYear($apr2027));
    }

    public function test_sequence_number_generation_increments_atomically(): void
    {
        $date = Carbon::create(2026, 9, 1);

        $seq1 = $this->sequenceService->generate($this->company->id, 'LD', $date);
        $seq2 = $this->sequenceService->generate($this->company->id, 'LD', $date);
        $seq3 = $this->sequenceService->generate($this->company->id, 'LD', $date);

        $this->assertEquals('LD/26-27/0001', $seq1);
        $this->assertEquals('LD/26-27/0002', $seq2);
        $this->assertEquals('LD/26-27/0003', $seq3);
    }

    public function test_different_prefixes_have_independent_counters(): void
    {
        $date = Carbon::create(2026, 9, 1);

        $leadSeq = $this->sequenceService->generate($this->company->id, 'LD', $date);
        $quoteSeq = $this->sequenceService->generate($this->company->id, 'QT', $date);

        $this->assertEquals('LD/26-27/0001', $leadSeq);
        $this->assertEquals('QT/26-27/0001', $quoteSeq);
    }
}
