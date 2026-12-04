<?php

namespace App\Console\Commands;

use App\Services\Cuti\VersiKebijakanCutiService;
use Illuminate\Console\Command;
use Throwable;

class InisialisasiVersiKebijakanCuti extends Command
{
    protected $signature = 'cuti:inisialisasi-versi';

    protected $description = 'Inisialisasi versi pertama kebijakan dan aturan pembatasan cuti';

    public function handle(
        VersiKebijakanCutiService $service
    ): int {
        try {
            $hasil = $service->inisialisasi();

            $this->table(
                ['Keterangan', 'Jumlah'],
                [
                    ['Versi jenis cuti dibuat', $hasil['jenis_cuti_dibuat']],
                    ['Jenis cuti dilewati', $hasil['jenis_cuti_dilewati']],
                    ['Versi aturan dibuat', $hasil['aturan_dibuat']],
                    ['Aturan dilewati', $hasil['aturan_dilewati']],
                ]
            );

            $this->info('Inisialisasi versi kebijakan cuti berhasil.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);

            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}