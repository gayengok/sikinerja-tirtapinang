<?php

namespace Database\Seeders;

use App\Models\HasilPenilaian;
use App\Models\Jabatan;
use App\Models\LaporanHarian;
use App\Models\MasterKpi;
use App\Models\MasterTemplateLaporan;
use App\Models\Pegawai;
use App\Models\PeriodePenilaian;
use App\Services\HasilPenilaianService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PelaksanaPembacaMeterKpiPengujianSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'Seeder KPI uji Pelaksana Pembaca Meter hanya boleh dijalankan pada lingkungan local atau testing.'
            );
        }

        $pegawaiJabatan = Jabatan::where('nama_jabatan', 'Pelaksana Pembaca Meter')->first();
        $sumberJabatan = Jabatan::where('nama_jabatan', 'Staff Administrasi')->first();

        if (! $pegawaiJabatan || ! $sumberJabatan) {
            throw new RuntimeException('Jabatan sumber atau jabatan uji tidak ditemukan.');
        }

        $periode = PeriodePenilaian::aktif()->orderByDesc('id')->first();
        if (! $periode) {
            throw new RuntimeException('Tidak ada periode berjalan untuk menghitung hasil uji.');
        }

        $sumberKpis = MasterKpi::query()
            ->where('jabatan_id', $sumberJabatan->id)
            ->orderBy('urutan')
            ->get();

        if ($sumberKpis->count() !== 4) {
            throw new RuntimeException('Empat KPI sumber untuk konfigurasi uji tidak ditemukan.');
        }

        $hasilUji = DB::transaction(function () use ($pegawaiJabatan, $sumberKpis, $periode): array {
            $kpiIdMap = [];
            $templateIdMap = [];

            foreach ($sumberKpis as $index => $sumberKpi) {
                $kpiUji = MasterKpi::updateOrCreate(
                    [
                        'jabatan_id' => $pegawaiJabatan->id,
                        'indikator' => $sumberKpi->indikator,
                    ],
                    [
                        'target_default' => 100,
                        'bobot' => 25,
                        'batas_capaian' => 110,
                        'arah_capaian' => 'maksimal',
                        'urutan' => $index + 1,
                    ]
                );
                $kpiIdMap[$sumberKpi->id] = $kpiUji->id;

                $templateSumber = MasterTemplateLaporan::query()
                    ->where('divisi_id', $pegawaiJabatan->divisi_id)
                    ->where('terhubung_ke_kpi_id', $sumberKpi->id)
                    ->orderByRaw('CASE WHEN jabatan_id IS NULL THEN 0 ELSE 1 END')
                    ->first();

                if (! $templateSumber) {
                    throw new RuntimeException(
                        "Template laporan untuk KPI '{$sumberKpi->indikator}' tidak ditemukan."
                    );
                }

                $templateUji = MasterTemplateLaporan::updateOrCreate(
                    [
                        'divisi_id' => $pegawaiJabatan->divisi_id,
                        'jabatan_id' => $pegawaiJabatan->id,
                        'nama_field' => $templateSumber->nama_field,
                    ],
                    [
                        'tipe_field' => $templateSumber->tipe_field,
                        'satuan' => $templateSumber->satuan,
                        'terhubung_ke_kpi_id' => $kpiUji->id,
                    ]
                );
                $templateIdMap[$templateSumber->id] = $templateUji->id;
            }

            $pegawais = Pegawai::query()
                ->where('jabatan_id', $pegawaiJabatan->id)
                ->whereHas('laporanHarians', function ($query) use ($periode) {
                    $query->where('status', 'disetujui')
                        ->whereBetween('tanggal', [$periode->tanggal_mulai, $periode->tanggal_selesai]);
                })
                ->with('jabatan')
                ->get();

            if ($pegawais->isEmpty()) {
                throw new RuntimeException('Tidak ada laporan disetujui untuk jabatan uji pada periode berjalan.');
            }

            foreach ($pegawais as $pegawai) {
                $laporans = LaporanHarian::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->where('status', 'disetujui')
                    ->whereBetween('tanggal', [$periode->tanggal_mulai, $periode->tanggal_selesai])
                    ->with('details')
                    ->get();

                foreach ($laporans as $laporan) {
                    foreach ($laporan->details as $detail) {
                        if (isset($templateIdMap[$detail->master_template_laporan_id])) {
                            $detail->update([
                                'master_template_laporan_id' => $templateIdMap[$detail->master_template_laporan_id],
                            ]);
                        }
                    }
                }

                $hasil = app(HasilPenilaianService::class)->syncForPegawai($pegawai, $periode);
                if (! $hasil instanceof HasilPenilaian) {
                    $blockers = app(HasilPenilaianService::class)
                        ->calculationBlockers($pegawai, $periode);
                    throw new RuntimeException(
                        "Hasil uji {$pegawai->nama} belum dapat dihitung: " . implode(' ', $blockers)
                    );
                }
            }

            return [
                'pegawai' => $pegawais->pluck('nama')->all(),
                'jumlah_kpi' => count($kpiIdMap),
                'jumlah_template' => count($templateIdMap),
            ];
        });

        $this->command?->info('Konfigurasi KPI uji Pelaksana Pembaca Meter berhasil diterapkan.');
        $this->command?->line('Pegawai: ' . implode(', ', $hasilUji['pegawai']));
        $this->command?->line('KPI: 4 indikator, target 100, MAX, bobot 25% masing-masing.');

        foreach (Pegawai::query()->where('jabatan_id', $pegawaiJabatan->id)->get() as $pegawai) {
            $hasil = HasilPenilaian::where('pegawai_id', $pegawai->id)
                ->where('periode_id', $periode->id)
                ->first();
            if ($hasil) {
                $this->command?->line(
                    "{$pegawai->nama}: skor {$hasil->nilai_akhir}, Tukin Bruto Rp "
                    . number_format((float) $hasil->tukin_bruto, 0, ',', '.')
                    . ', Tukin Neto Rp ' . number_format((float) $hasil->tukin_neto, 0, ',', '.')
                );
            }
        }
    }
}
