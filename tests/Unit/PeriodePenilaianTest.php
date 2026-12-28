<?php

namespace Tests\Unit;

use App\Models\PeriodePenilaian;
use Carbon\Carbon;
use Tests\TestCase;

class PeriodePenilaianTest extends TestCase
{
    public function test_active_scope_requires_period_to_cover_today(): void
    {
        Carbon::setTestNow('2026-12-28 13:27:00');

        try {
            $query = PeriodePenilaian::query()->aktif();

            $this->assertSame(
                ['berjalan', '2026-12-28', '2026-12-28'],
                $query->getBindings()
            );
        } finally {
            Carbon::setTestNow();
        }
    }
}
