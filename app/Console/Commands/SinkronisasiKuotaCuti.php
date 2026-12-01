<?php

namespace App\Console\Commands;

use App\Models\JenisCuti;
use App\Models\Pegawai;
use App\Services\Cuti\AkumulasiCutiService;
use App\Services\Cuti\KuotaCutiService;
use Illuminate\Console\Command;
use Throwable;

class SinkronisasiKuotaCuti extends Command
{
    protected $signature = 'cuti:sinkronisasi';

    protected $description = 'Sinkronisasi otomatis kuota cuti pegawai';

    public function handle(
        KuotaCutiService $kuotaService,
        AkumulasiCutiService $akumulasiService
    ): int {
        $tanggal = now('Asia/Jakarta');
        $tahun = $tanggal->year;

        $statistik = [
            'dibuat' => 0,
            'sudah_tersedia' => 0,
            'belum_memenuhi' => 0,
            'ditunda' => 0,
            'gagal' => 0,
        ];

        $penutupan = $kuotaService->tutupKuotaKedaluwarsa();

        $jenisCutis = JenisCuti::query()
            ->where('is_active', true)
            ->whereIn('periode_kuota', [
                'tahunan',
                'seumur_kerja',
                'tanpa_batas',
            ])
            ->get();

        Pegawai::query()
            ->where('status', 'aktif')
            ->where('status_kepegawaian', 'tetap')
            ->whereHas('user', function ($query) {
                $query->whereIn('role', [
                    'pegawai',
                    'atasan',
                    'kepala_bagian',
                ]);
            })
            ->chunkById(100, function ($pegawais) use (
                $jenisCutis,
                $tanggal,
                $tahun,
                $kuotaService,
                $akumulasiService,
                &$statistik
            ) {
                foreach ($pegawais as $pegawai) {
                    foreach ($jenisCutis as $jenisCuti) {
                        try {
                            if (!app(\App\Services\Cuti\KebijakanCutiService::class)->memenuhiKelayakan($pegawai, $jenisCuti)) {
                                $statistik['belum_memenuhi']++;
                                continue;
                            }

                            if (!$akumulasiService->memenuhiMasaKerja(
                                $pegawai,
                                $jenisCuti,
                                $tanggal
                            )) {
                                $statistik['belum_memenuhi']++;

                                continue;
                            }

                            if ($jenisCuti->periode_kuota === 'tahunan') {
                                if (app(\App\Services\Cuti\PembatasanCutiService::class)->hakDibatasi($pegawai, $jenisCuti, $tahun)) {
                                    $statistik['belum_memenuhi']++;
                                    continue;
                                }

                                $kuota = $kuotaService->cariKuotaTahunan(
                                    $pegawai->id,
                                    $jenisCuti->id,
                                    $tahun
                                );

                                if ($kuota !== null) {
                                    $statistik['sudah_tersedia']++;

                                    continue;
                                }

                                $sebelumnya = $akumulasiService
                                    ->ambilKuotaTahunSebelumnya(
                                        $pegawai,
                                        $jenisCuti,
                                        $tahun
                                    );

                                if ($sebelumnya?->kuota_direservasi > 0) {
                                    $statistik['ditunda']++;

                                    continue;
                                }

                                $kuotaService->berikanKuotaTahunan(
                                    $pegawai->id,
                                    $jenisCuti->id,
                                    $tahun
                                );
                            } else {
                                $kodePeriode = match ($jenisCuti->periode_kuota) {
                                    'seumur_kerja' => 'SEUMUR-KERJA',
                                    'tanpa_batas' => 'TANPA-BATAS',
                                };

                                $kuota = $kuotaService->cariKuotaNonTahunan(
                                    $pegawai->id,
                                    $jenisCuti->id,
                                    $kodePeriode
                                );

                                if ($kuota !== null) {
                                    $statistik['sudah_tersedia']++;

                                    continue;
                                }

                                $kuotaService->berikanKuotaNonTahunan(
                                    $pegawai->id,
                                    $jenisCuti->id
                                );
                            }

                            $statistik['dibuat']++;
                        } catch (Throwable $e) {
                            $statistik['gagal']++;

                            report($e);

                            $this->error(
                                "{$pegawai->nama} - {$jenisCuti->nama}: "
                                    . $e->getMessage()
                            );
                        }
                    }
                }
            });

        $this->table(
            ['Keterangan', 'Jumlah'],
            [
                ['Kuota baru', $statistik['dibuat']],
                ['Sudah tersedia', $statistik['sudah_tersedia']],
                ['Belum memenuhi syarat', $statistik['belum_memenuhi']],
                ['Pemberian ditunda', $statistik['ditunda']],
                ['Pemberian gagal', $statistik['gagal']],
                ['Periode ditutup', count($penutupan['ditutup'])],
                ['Penutupan ditunda', count($penutupan['ditunda'])],
                ['Penutupan gagal', count($penutupan['gagal'])],
            ]
        );

        return $statistik['gagal'] > 0 || count($penutupan['gagal']) > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}