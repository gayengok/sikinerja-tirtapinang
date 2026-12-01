<?php

namespace App\Console\Commands;

use App\Models\PengajuanCuti;
use App\Services\Cuti\PresensiCutiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SinkronisasiPresensiCuti extends Command
{
    protected $signature = 'cuti:sinkronisasi-presensi';

    protected $description = 'Sinkronisasi presensi dari cuti yang telah memiliki SK';

    public function handle(PresensiCutiService $service): int
    {
        PengajuanCuti::query()->whereIn('status', ['approved', 'partially_approved'])->whereHas('skCutiTerbit')->chunkById(100, function ($pengajuans) use ($service) {
            foreach ($pengajuans as $pengajuan) {
                DB::transaction(fn () => $service->sinkronkan($pengajuan));
            }
        });

        $this->info('Sinkronisasi presensi cuti selesai.');

        return self::SUCCESS;
    }
}
