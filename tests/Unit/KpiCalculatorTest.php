<?php

namespace Tests\Unit;

use App\Support\KpiCalculator;
use App\Support\TukinCalculator;
use PHPUnit\Framework\TestCase;

class KpiCalculatorTest extends TestCase
{
    public function test_caps_maximum_attainment_and_handles_zero_minimum_realization(): void
    {
        $this->assertSame(110.0, KpiCalculator::achievementPercentage('minimal', 0, 0, 110));
        $this->assertSame(110.0, KpiCalculator::achievementPercentage('maksimal', 22, 25, 110));
        $this->assertSame(100.0, KpiCalculator::achievementPercentage('maksimal', 22, 22, 110));
        $this->assertSame(110.0, KpiCalculator::achievementPercentage('maksimal', 1, 5, 1000));
    }

    public function test_zero_maximum_target_does_not_divide_by_zero(): void
    {
        $this->assertSame(110.0, KpiCalculator::achievementPercentage('maksimal', 0, 1, 110));
        $this->assertSame(0.0, KpiCalculator::achievementPercentage('maksimal', 0, 0, 110));
    }

    public function test_weighted_kpi_and_allowance_example_matches_the_requested_result(): void
    {
        $score = TukinCalculator::weightedKpiScore([
            ['achievement' => 110, 'weight' => 45, 'cap' => 110],
            ['achievement' => 100, 'weight' => 35, 'cap' => 110],
            ['achievement' => 110, 'weight' => 20, 'cap' => 110],
        ]);
        $allowances = TukinCalculator::calculateAllowances(2500000, $score, 60, 40, 10);

        $this->assertSame(106.5, $score);
        $this->assertSame('Baik', TukinCalculator::predicate($score));
        $this->assertSame(1500000.0, $allowances['tunjangan_kpi']);
        $this->assertSame(900000.0, $allowances['tunjangan_disiplin']);
        $this->assertSame(100000.0, $allowances['potongan_disiplin_nominal']);
        $this->assertSame(2400000.0, $allowances['tukin_neto']);
    }

    public function test_legacy_sixty_point_kpi_weights_are_normalized_before_the_sixty_percent_share(): void
    {
        $score = TukinCalculator::weightedKpiScore([
            ['achievement' => 100, 'weight' => 15, 'cap' => 110],
            ['achievement' => 100, 'weight' => 15, 'cap' => 110],
            ['achievement' => 100, 'weight' => 15, 'cap' => 110],
            ['achievement' => 100, 'weight' => 15, 'cap' => 110],
        ]);
        $allowances = TukinCalculator::calculateAllowances(2000000, $score, 60, 40, 0);

        $this->assertSame(100.0, $score);
        $this->assertSame(1200000.0, $allowances['tunjangan_kpi']);
        $this->assertSame(2000000.0, $allowances['tukin_neto']);
    }

    public function test_predicate_boundaries_use_the_requested_labels(): void
    {
        $this->assertSame('Istimewa', TukinCalculator::predicate(110));
        $this->assertSame('Istimewa', TukinCalculator::predicate(109.999));
        $this->assertSame('Baik', TukinCalculator::predicate(100));
        $this->assertSame('Cukup', TukinCalculator::predicate(85));
        $this->assertSame('Kurang', TukinCalculator::predicate(70));
        $this->assertSame('Sangat Kurang', TukinCalculator::predicate(69.99));
    }

    public function test_discipline_deduction_is_capped_at_the_full_discipline_share(): void
    {
        $allowances = TukinCalculator::calculateAllowances(2500000, 100, 60, 40, 125);

        $this->assertSame(1500000.0, $allowances['tunjangan_kpi']);
        $this->assertSame(0.0, $allowances['tunjangan_disiplin']);
        $this->assertSame(1000000.0, $allowances['potongan_disiplin_nominal']);
        $this->assertSame(1500000.0, $allowances['tukin_neto']);
    }

    public function test_allowances_are_prorated_for_approved_report_days(): void
    {
        $allowances = TukinCalculator::calculateAllowances(2000000, 17.25, 60, 40, 0);
        $dailyAllowances = TukinCalculator::prorateAllowances($allowances, 1, 22);

        $this->assertSame(4.55, $dailyAllowances['persentase_prorata_tukin']);
        $this->assertSame(9409.09, $dailyAllowances['tunjangan_kpi']);
        $this->assertSame(36363.64, $dailyAllowances['tunjangan_disiplin']);
        $this->assertSame(45772.73, $dailyAllowances['tukin_neto']);

        $noApprovedReports = TukinCalculator::prorateAllowances($allowances, 0, 22);
        $this->assertSame(0.0, $noApprovedReports['tukin_neto']);

        $fullPeriod = TukinCalculator::prorateAllowances($allowances, 23, 22);
        $this->assertSame(100.0, $fullPeriod['persentase_prorata_tukin']);
        $this->assertSame(1007000.0, $fullPeriod['tukin_neto']);
    }

    public function test_proration_requires_at_least_one_payroll_workday(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TukinCalculator::prorateAllowances(
            TukinCalculator::calculateAllowances(2000000, 17.25, 60, 40, 0),
            1,
            0
        );
    }
}
