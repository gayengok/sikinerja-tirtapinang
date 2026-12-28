<?php

namespace Database\Seeders;

use App\Models\HasilPenilaian;
use App\Models\LaporanHarian;
use App\Models\MasterKpi;
use App\Models\Pegawai;
use App\Models\PeriodePenilaian;
use App\Models\User;
use App\Services\HasilPenilaianService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AndiHasilPenilaianPengujianSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'Seeder hasil Andi hanya boleh dijalankan pada lingkungan local atau testing.'
            );
        }

        $tanggal = now()->toDateString();
        $user = User::where('email', 'pegawai.andi@sikinerja.test')->first();
        $pegawai = $user?->pegawai;

        if (! $pegawai || $user->role !== 'pegawai' || ! $pegawai->jabatan) {
            throw new RuntimeException('Akun pegawai Andi dengan jabatan aktif tidak ditemukan.');
        }

        $laporan = LaporanHarian::query()
            ->where('pegawai_id', $pegawai->id)
            ->whereDate('tanggal', $tanggal)
            ->where('status', 'disetujui')
            ->with('details.templateLaporan')
            ->first();

        if (! $laporan) {
            throw new RuntimeException(
                'Laporan Andi untuk hari ini belum disetujui; seeder tidak membuat hasil dari laporan pending.'
            );
        }

        $masterKpis = MasterKpi::query()
            ->where('jabatan_id', $pegawai->jabatan_id)
            ->orderBy('urutan')
            ->get();

        if ($masterKpis->count() !== 4) {
            throw new RuntimeException(
                'Uji ini memerlukan tepat 4 Master KPI untuk jabatan Andi.'
            );
        }

        foreach ($masterKpis as $masterKpi) {
            $hasNumericRealization = $laporan->details->contains(
                function ($detail) use ($masterKpi): bool {
                    if ($detail->templateLaporan?->terhubung_ke_kpi_id !== $masterKpi->id) {
                        return false;
                    }

                    $value = str_replace(',', '.', trim((string) $detail->nilai));

                    return $value !== '' && is_numeric($value);
                }
            );

            if (! $hasNumericRealization) {
                throw new RuntimeException(
                    "Laporan Andi belum memiliki realisasi angka untuk KPI '{$masterKpi->indikator}'."
                );
            }
        }

        $periode = DB::transaction(function () use ($tanggal, $pegawai, $masterKpis): PeriodePenilaian {
            $namaPeriode = 'Uji Hasil Penilaian Andi ' . $tanggal;
            $periode = PeriodePenilaian::firstOrNew(['nama_periode' => $namaPeriode]);

            if ($periode->exists && $periode->status === 'final') {
                throw new RuntimeException(
                    'Periode uji ini sudah final dan tidak akan dihitung ulang.'
                );
            }

            $rentangTanggal = Carbon::parse($tanggal);
            $periode->fill([
                'tanggal_mulai' => $tanggal,
                'tanggal_selesai' => $rentangTanggal->copy()->endOfMonth()->toDateString(),
                'status' => 'berjalan',
            ]);
            $periode->save();

            foreach ($masterKpis as $masterKpi) {
                $masterKpi->update(['bobot' => 25]);
            }

            $service = app(HasilPenilaianService::class);
            $hasil = $service->syncForPegawai($pegawai, $periode);

            if (! $hasil instanceof HasilPenilaian) {
                $blockers = $service->calculationBlockers($pegawai, $periode);
                throw new RuntimeException(
                    'Hasil uji belum dapat dihitung: ' . implode(' ', $blockers)
                );
            }

            return $periode;
        });

        $hasil = HasilPenilaian::where('pegawai_id', $pegawai->id)
            ->where('periode_id', $periode->id)
            ->firstOrFail();

        $this->command?->info('Hasil uji Andi berhasil dihitung.');
        $this->command?->line('Periode uji: ' . $periode->nama_periode);
        $this->command?->line('Bobot Master KPI jabatan Andi diset 25% per KPI (total 100%).');
        $this->command?->line(
            'Skor: ' . number_format((float) $hasil->nilai_akhir, 2, ',', '.')
            . ' (' . $hasil->predikat . ')'
        );
        $this->command?->line(
            'Tukin KPI: Rp ' . number_format((float) $hasil->tunjangan_kpi, 0, ',', '.')
            . ' | Disiplin: Rp ' . number_format((float) $hasil->tunjangan_disiplin, 0, ',', '.')
            . ' | Total: Rp ' . number_format((float) $hasil->tukin_neto, 0, ',', '.')
        );
        $this->command?->line(
            'Prorata laporan: ' . $hasil->jumlah_laporan_disetujui . '/'
            . $hasil->hari_kerja_payroll . ' hari kerja ('
            . number_format((float) $hasil->persentase_prorata_tukin, 2, ',', '.') . '%).'
        );
    }
}
