<?php

namespace App\Support;

use InvalidArgumentException;

class TukinCalculator
{
    /**
     * @param iterable<array{achievement: float, weight: float, cap: float}> $indicators
     */
    public static function weightedKpiScore(iterable $indicators): float
    {
        $indicatorList = [];
        $totalWeight = 0.0;
        foreach ($indicators as $indicator) {
            $indicatorList[] = $indicator;
            $totalWeight += (float) $indicator['weight'];
        }

        if ($totalWeight <= 0) {
            throw new InvalidArgumentException('Total bobot KPI harus lebih dari nol.');
        }

        $score = 0.0;
        foreach ($indicatorList as $indicator) {
            $achievement = min(
                (float) $indicator['cap'],
                max(0, (float) $indicator['achievement'])
            );
            $score += $achievement * ((float) $indicator['weight'] / $totalWeight);
        }

        return round($score, 2);
    }

    /**
     * @return array{
     *     tunjangan_kpi: float,
     *     tunjangan_disiplin: float,
     *     potongan_disiplin_nominal: float,
     *     tukin_bruto: float,
     *     tukin_neto: float
     * }
     */
    public static function calculateAllowances(
        float $baseTukin,
        float $kpiScore,
        float $kpiShare,
        float $disciplineShare,
        float $disciplinePenaltyPercent
    ): array {
        if (round($kpiShare + $disciplineShare, 2) !== 100.0) {
            throw new InvalidArgumentException('Persentase tunjangan KPI dan disiplin harus berjumlah 100%.');
        }

        $disciplinePenaltyPercent = min(100, max(0, $disciplinePenaltyPercent));
        $tunjanganKpi = round($baseTukin * ($kpiShare / 100) * min($kpiScore / 100, 1), 2);
        $potonganDisiplin = round(
            $baseTukin * ($disciplineShare / 100) * ($disciplinePenaltyPercent / 100),
            2
        );
        $tunjanganDisiplin = round(
            $baseTukin * ($disciplineShare / 100) * (1 - ($disciplinePenaltyPercent / 100)),
            2
        );

        return [
            'tunjangan_kpi' => $tunjanganKpi,
            'tunjangan_disiplin' => $tunjanganDisiplin,
            'potongan_disiplin_nominal' => $potonganDisiplin,
            'tukin_bruto' => round(
                $baseTukin * (($kpiShare / 100) * min($kpiScore / 100, 1) + ($disciplineShare / 100)),
                2
            ),
            'tukin_neto' => round($tunjanganKpi + $tunjanganDisiplin, 2),
        ];
    }

    /**
     * @param array{
     *     tunjangan_kpi: float,
     *     tunjangan_disiplin: float,
     *     potongan_disiplin_nominal: float,
     *     tukin_bruto: float,
     *     tukin_neto: float
     * } $allowances
     * @return array{
     *     tunjangan_kpi: float,
     *     tunjangan_disiplin: float,
     *     potongan_disiplin_nominal: float,
     *     tukin_bruto: float,
     *     tukin_neto: float,
     *     persentase_prorata_tukin: float
     * }
     */
    public static function prorateAllowances(
        array $allowances,
        int $approvedReportDays,
        int $payrollWorkingDays
    ): array {
        if ($payrollWorkingDays < 1) {
            throw new InvalidArgumentException('Jumlah hari kerja payroll harus lebih dari nol.');
        }

        $factor = min($payrollWorkingDays, max(0, $approvedReportDays)) / $payrollWorkingDays;

        foreach ([
            'tunjangan_kpi',
            'tunjangan_disiplin',
            'potongan_disiplin_nominal',
            'tukin_bruto',
            'tukin_neto',
        ] as $amount) {
            $allowances[$amount] = round($allowances[$amount] * $factor, 2);
        }

        $allowances['persentase_prorata_tukin'] = round($factor * 100, 2);

        return $allowances;
    }

    public static function predicate(float $score): string
    {
        $score = round($score, 2);

        return match (true) {
            $score >= 110 => 'Istimewa',
            $score >= 100 => 'Baik',
            $score >= 85 => 'Cukup',
            $score >= 70 => 'Kurang',
            default => 'Sangat Kurang',
        };
    }
}
