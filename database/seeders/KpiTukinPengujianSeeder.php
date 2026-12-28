<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\Divisi;
use App\Models\HasilPenilaian;
use App\Models\Jabatan;
use App\Models\MasterKpi;
use App\Models\Pegawai;
use App\Models\PenilaianKpi;
use App\Models\PeriodePenilaian;
use App\Models\User;
use App\Services\HasilPenilaianService;
use App\Support\HariLibur;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use RuntimeException;

class KpiTukinPengujianSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'Seeder uji KPI/Tukin hanya boleh dijalankan pada lingkungan local atau testing.'
            );
        }

        $this->call([
            JamKerjaSeeder::class,
            JenisPotonganSeeder::class,
        ]);

        $divisi = Divisi::updateOrCreate(
            ['nama_divisi' => 'Pengujian KPI/Tukin'],
            ['nama_divisi' => 'Pengujian KPI/Tukin']
        );

        $jabatan = Jabatan::updateOrCreate(
            [
                'divisi_id' => $divisi->id,
                'nama_jabatan' => 'Kasir - Uji KPI/Tukin',
            ],
            [
                'grade' => 'Uji',
                'base_tukin' => 2500000,
            ]
        );

        $tanggalUji = $this->tanggalKerjaTerakhir();
        $user = User::updateOrCreate(
            ['email' => 'kasir.uji.kpi@example.test'],
            [
                'name' => 'Kasir Uji KPI',
                'password' => 'password',
                'role' => 'pegawai',
            ]
        );

        $pegawai = Pegawai::updateOrCreate(
            ['user_id' => $user->id],
            [
                'nama' => 'Kasir Uji KPI',
                'jabatan_id' => $jabatan->id,
                'jenis_pegawai' => 'pegawai',
                'status_kepegawaian' => 'tetap',
                'tanggal_masuk' => $tanggalUji[0],
                'status' => 'aktif',
            ]
        );

        $periode = PeriodePenilaian::updateOrCreate(
            ['nama_periode' => 'Uji Coba KPI Tukin Otomatis'],
            [
                'tanggal_mulai' => $tanggalUji[0],
                'tanggal_selesai' => $tanggalUji[1],
                'status' => 'berjalan',
            ]
        );

        $indikator = [
            [
                'indikator' => 'Uji MIN - target dan realisasi nol',
                'target_default' => 0,
                'bobot' => 45,
                'arah_capaian' => 'minimal',
                'target' => 0,
                'realisasi' => 0,
                'urutan' => 1,
            ],
            [
                'indikator' => 'Uji MAX - target tercapai',
                'target_default' => 22,
                'bobot' => 35,
                'arah_capaian' => 'maksimal',
                'target' => 22,
                'realisasi' => 22,
                'urutan' => 2,
            ],
            [
                'indikator' => 'Uji MAX - realisasi di atas target',
                'target_default' => 22,
                'bobot' => 20,
                'arah_capaian' => 'maksimal',
                'target' => 22,
                'realisasi' => 25,
                'urutan' => 3,
            ],
        ];

        foreach ($indikator as $item) {
            $masterKpi = MasterKpi::updateOrCreate(
                [
                    'jabatan_id' => $jabatan->id,
                    'indikator' => $item['indikator'],
                ],
                [
                    'target_default' => $item['target_default'],
                    'bobot' => $item['bobot'],
                    'batas_capaian' => 110,
                    'arah_capaian' => $item['arah_capaian'],
                    'urutan' => $item['urutan'],
                ]
            );

            PenilaianKpi::updateOrCreate(
                [
                    'pegawai_id' => $pegawai->id,
                    'periode_id' => $periode->id,
                    'master_kpi_id' => $masterKpi->id,
                ],
                [
                    'target' => $item['target'],
                    'realisasi_otomatis' => $item['realisasi'],
                    'realisasi_final' => $item['realisasi'],
                ]
            );
        }

        foreach ($tanggalUji as $tanggal) {
            Absensi::updateOrCreate(
                [
                    'pegawai_id' => $pegawai->id,
                    'tanggal' => $tanggal,
                ],
                [
                    'status' => 'alpa',
                    'sumber' => 'manual',
                    'keterangan' => 'Data uji seeder KPI/Tukin.',
                ]
            );
        }

        $service = app(HasilPenilaianService::class);
        $blockers = $service->calculationBlockers($pegawai, $periode);
        if ($blockers !== []) {
            throw new RuntimeException(
                'Data uji belum dapat dihitung: ' . implode(' ', $blockers)
            );
        }

        $hasil = $service->syncForPegawai($pegawai, $periode);
        if (! $hasil instanceof HasilPenilaian) {
            throw new RuntimeException('Hasil KPI/Tukin untuk data uji tidak berhasil dibuat.');
        }

        $this->assertExpectedResult($hasil);

        $this->command?->info('Seeder uji KPI/Tukin berhasil.');
        $this->command?->line('Login: kasir.uji.kpi@example.test / password');
        $this->command?->line('Skor: 106,50 (Baik) | KPI: Rp1.500.000 | Disiplin: Rp900.000 | Total: Rp2.400.000');
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function tanggalKerjaTerakhir(): array
    {
        $tanggal = Carbon::yesterday()->startOfDay();
        $tanggalKerja = [];

        while (count($tanggalKerja) < 2) {
            if (! $tanggal->isWeekend() && ! HariLibur::detail($tanggal->toDateString())) {
                $tanggalKerja[] = $tanggal->toDateString();
            }

            $tanggal->subDay();
        }

        sort($tanggalKerja);

        return $tanggalKerja;
    }

    private function assertExpectedResult(HasilPenilaian $hasil): void
    {
        $expected = [
            'nilai_akhir' => 106.5,
            'total_potongan_presensi' => 10.0,
            'tunjangan_kpi' => 1500000.0,
            'tunjangan_disiplin' => 900000.0,
            'tukin_neto' => 2400000.0,
        ];

        foreach ($expected as $field => $value) {
            $actual = $hasil->{$field};
            if ($actual === null || round((float) $actual, 2) !== $value) {
                throw new RuntimeException(
                    "Hasil uji KPI/Tukin tidak sesuai pada {$field}: " . ($actual ?? 'null') . '.'
                );
            }
        }

        if ($hasil->predikat !== 'Baik') {
            throw new RuntimeException("Predikat uji KPI/Tukin tidak sesuai: {$hasil->predikat}.");
        }
    }
}
