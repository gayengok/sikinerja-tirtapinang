<?php

namespace App\Support;

class KpiCalculator
{
    public static function achievementPercentage(
        string $direction,
        ?float $target,
        float $realization,
        float $cap
    ): float {
        $cap = min(110, max(0, $cap));
        $target ??= 0;
        if ($direction === 'minimal') {
            $percentage = $realization <= 0
                ? $cap
                : ($target / $realization) * 100;
        } elseif ($target <= 0) {
            $percentage = $realization > 0 ? $cap : 0;
        } else {
            $percentage = ($realization / $target) * 100;
        }

        return round(max(0, min($cap, $percentage)), 2);
    }
}
