<?php

namespace App\Services;

use App\Models\HasilPenilaian;
use App\Models\Absensi;
use App\Models\LaporanHarian;
use App\Models\MasterKpi;
use App\Models\Pegawai;
use App\Models\PenilaianKpi;
use App\Models\PeriodePenilaian;
use App\Models\PresensiPotongan;
use App\Support\KpiCalculator;
use App\Support\TukinCalculator;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class HasilPenilaianService
{
    public function __construct(private readonly PresensiPotonganService $presensiPotonganService)
    {
    }

    /**
     * @return array{result: ?HasilPenilaian, issue: ?string}
     */
    public function syncForDate(Pegawai $pegawai, string $date): array
    {
        $date = Carbon::parse($date)->toDateString();
        $periode = PeriodePenilaian::query()
            ->where('status', 'berjalan')
            ->whereDate('tanggal_mulai', '<=', $date)
            ->whereDate('tanggal_selesai', '>=', $date)
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->first();

        if (! $periode) {
            return [
                'result' => null,
                'issue' => "Tidak ada periode berjalan yang mencakup tanggal {$date}.",
            ];
        }

        $result = $this->syncForPegawai($pegawai, $periode);
        if ($result) {
            return ['result' => $result, 'issue' => null];
        }

        $issues = $this->calculationBlockers($pegawai, $periode);

        return [
            'result' => null,
            'issue' => $issues !== []
                ? implode(' ', $issues)
                : 'Perhitungan belum berhasil disimpan.',
        ];
    }

    public function syncForPegawai(Pegawai $pegawai, ?PeriodePenilaian $periode): ?HasilPenilaian
    {
        if (! $periode) {
            return null;
        }

        if ($periode->status === 'final') {
            return HasilPenilaian::where('pegawai_id', $pegawai->id)
                ->where('periode_id', $periode->id)
                ->first();
        }

        $pegawai->loadMissing('jabatan');
        $masterKpis = MasterKpi::where('jabatan_id', $pegawai->jabatan_id)
            ->orderBy('urutan')
            ->get();

        $this->syncAutomaticKpisFromApprovedReports($pegawai, $periode, $masterKpis);

        $hariKerjaPayroll = $this->presensiPotonganService
            ->scheduledWorkdaysInPayrollMonths($pegawai, $periode);
        $blockers = $this->calculationBlockers($pegawai, $periode, $masterKpis);
        if ($blockers !== []) {
            return null;
        }

        $penilaianKpis = PenilaianKpi::where('pegawai_id', $pegawai->id)
            ->where('periode_id', $periode->id)
            ->get()
            ->keyBy('master_kpi_id');
        $capaianPerKpi = [];

        foreach ($masterKpis as $masterKpi) {
            $penilaian = $penilaianKpis->get($masterKpi->id);
            $capaian = KpiCalculator::achievementPercentage(
                $masterKpi->arah_capaian,
                (float) $penilaian->target,
                (float) $penilaian->realisasi_final,
                110
            );
            $capaianPerKpi[] = [
                'achievement' => $capaian,
                'weight' => (float) $masterKpi->bobot,
                'cap' => 110,
            ];

            $penilaian->update([
                'persen_capaian' => $capaian,
                'bobot_digunakan' => (float) $masterKpi->bobot,
                'batas_capaian_digunakan' => 110,
            ]);
        }

        $skorKpi = TukinCalculator::weightedKpiScore($capaianPerKpi);
        $totalBobotKpi = array_sum(array_map(
            fn (array $indicator) => (float) $indicator['weight'],
            $capaianPerKpi
        ));
        $skorKpiMaksimum = round(array_sum(array_map(
            fn (array $indicator) => (float) $indicator['weight'] / $totalBobotKpi * (float) $indicator['cap'],
            $capaianPerKpi
        )), 2);
        $predikat = TukinCalculator::predicate($skorKpi);

        $rataSkorKompetensi = 0;

        $totalPotonganPersen = $this->presensiPotonganService->syncForPegawai($pegawai, $periode);
        $baseTukin = (float) ($pegawai->jabatan->base_tukin ?? 0);
        $persentaseKpi = 60;
        $persentaseDisiplin = 40;
        $allowances = TukinCalculator::calculateAllowances(
            $baseTukin,
            $skorKpi,
            $persentaseKpi,
            $persentaseDisiplin,
            $totalPotonganPersen
        );
        $jumlahLaporanDisetujui = $this->approvedReportDays($pegawai, $periode);
        if ($hariKerjaPayroll > 0) {
            $allowances = TukinCalculator::prorateAllowances(
                $allowances,
                $jumlahLaporanDisetujui,
                $hariKerjaPayroll
            );
        } else {
            foreach ([
                'tunjangan_kpi',
                'tunjangan_disiplin',
                'potongan_disiplin_nominal',
                'tukin_bruto',
                'tukin_neto',
            ] as $amount) {
                $allowances[$amount] = 0.0;
            }
            $allowances['persentase_prorata_tukin'] = 0.0;
        }

        return DB::transaction(function () use (
            $pegawai,
            $periode,
            $skorKpi,
            $rataSkorKompetensi,
            $persentaseKpi,
            $persentaseDisiplin,
            $skorKpiMaksimum,
            $baseTukin,
            $predikat,
            $totalPotonganPersen,
            $jumlahLaporanDisetujui,
            $hariKerjaPayroll,
            $allowances
        ) {
            return HasilPenilaian::updateOrCreate(
                [
                    'pegawai_id' => $pegawai->id,
                    'periode_id' => $periode->id,
                ],
                [
                    'rata_skor_kpi' => $skorKpi,
                    'rata_skor_kompetensi' => $rataSkorKompetensi,
                    'total_skor_a' => round(min($skorKpi, 100) * ($persentaseKpi / 100), 2),
                    'total_skor_b' => 0,
                    'nilai_akhir' => $skorKpi,
                    'predikat' => $predikat,
                    'total_potongan_presensi' => $totalPotonganPersen,
                    'persentase_kpi_digunakan' => $persentaseKpi,
                    'persentase_disiplin_digunakan' => $persentaseDisiplin,
                    'skor_kpi_maksimum' => $skorKpiMaksimum,
                    'base_tukin_digunakan' => $baseTukin,
                    'jumlah_laporan_disetujui' => $jumlahLaporanDisetujui,
                    'hari_kerja_payroll' => $hariKerjaPayroll,
                    ...$allowances,
                    'status' => 'draft',
                ]
            );
        });
    }

    /**
     * @return list<string>
     */
    public function calculationBlockers(
        Pegawai $pegawai,
        PeriodePenilaian $periode,
        ?Collection $masterKpis = null
    ): array {
        $masterKpis ??= MasterKpi::where('jabatan_id', $pegawai->jabatan_id)->orderBy('urutan')->get();
        $issues = [];

        if ($masterKpis->isEmpty()) {
            $issues[] = 'Master KPI untuk jabatan ini belum tersedia.';
        } elseif (! in_array(round((float) $masterKpis->sum('bobot'), 2), [60.0, 100.0], true)) {
            $issues[] = 'Total bobot KPI harus tepat 60% atau 100% per jabatan.';
        }

        $pegawai->loadMissing(['jabatan', 'user']);
        $directorHasNoVerifier = $pegawai->user?->role === 'direktur';
        if ((float) ($pegawai->jabatan?->base_tukin ?? 0) <= 0) {
            $issues[] = 'Tukin Penuh untuk jabatan ini belum diisi.';
        }

        $laporanMenunggu = LaporanHarian::query()
            ->where('pegawai_id', $pegawai->id)
            ->where('status', 'diajukan')
            ->whereBetween('tanggal', [$periode->tanggal_mulai, $periode->tanggal_selesai])
            ->count();
        if ($laporanMenunggu > 0) {
            $issues[] = $directorHasNoVerifier
                ? "{$laporanMenunggu} laporan Direktur belum diverifikasi karena verifikator belum ditetapkan."
                : "{$laporanMenunggu} laporan masih menunggu verifikasi atasan.";
        }

        $absensiMenunggu = Absensi::query()
            ->where('pegawai_id', $pegawai->id)
            ->whereBetween('tanggal', [$periode->tanggal_mulai, $periode->tanggal_selesai])
            ->where(function ($query) {
                $query->whereNull('status_verifikasi')
                    ->orWhere('status_verifikasi', '!=', 'terverifikasi');
            })
            ->count();
        if ($absensiMenunggu > 0) {
            $issues[] = $directorHasNoVerifier
                ? "{$absensiMenunggu} data absensi Direktur belum diverifikasi karena verifikator belum ditetapkan."
                : "{$absensiMenunggu} data absensi masih menunggu verifikasi.";
        }

        $assessments = PenilaianKpi::where('pegawai_id', $pegawai->id)
            ->where('periode_id', $periode->id)
            ->get()
            ->keyBy('master_kpi_id');
        foreach ($masterKpis as $masterKpi) {
            $assessment = $assessments->get($masterKpi->id);
            if (! $assessment || $assessment->target === null || $assessment->realisasi_final === null) {
                $issues[] = "Data target atau realisasi KPI '{$masterKpi->indikator}' belum lengkap.";
            }
        }

        $issues = array_merge($issues, $this->presensiPotonganService->configurationIssues());
        $missingSchedules = $this->presensiPotonganService->missingScheduleDates($pegawai, $periode);
        if ($missingSchedules !== []) {
            $issues[] = 'Master Jam Kerja belum tersedia untuk data absensi pada tanggal: '
                . implode(', ', $missingSchedules) . '.';
        }

        return $issues;
    }

    private function approvedReportDays(Pegawai $pegawai, PeriodePenilaian $periode): int
    {
        return (int) LaporanHarian::query()
            ->where('pegawai_id', $pegawai->id)
            ->where('status', 'disetujui')
            ->whereBetween('tanggal', [$periode->tanggal_mulai, $periode->tanggal_selesai])
            ->distinct()
            ->count('tanggal');
    }

    private function syncAutomaticKpisFromApprovedReports(
        Pegawai $pegawai,
        PeriodePenilaian $periode,
        Collection $masterKpis
    ): void {
        $laporans = LaporanHarian::where('pegawai_id', $pegawai->id)
            ->where('status', 'disetujui')
            ->whereBetween('tanggal', [$periode->tanggal_mulai, $periode->tanggal_selesai])
            ->with('details.templateLaporan')
            ->get();

        if ($laporans->isEmpty()) {
            return;
        }

        $realisasiPerKpi = [];
        foreach ($laporans as $laporan) {
            foreach ($laporan->details as $detail) {
                $kpiId = $detail->templateLaporan?->terhubung_ke_kpi_id;
                $nilai = str_replace(',', '.', trim((string) $detail->nilai));

                if (! $kpiId || $nilai === '' || ! is_numeric($nilai)) {
                    continue;
                }

                $realisasiPerKpi[$kpiId] = ($realisasiPerKpi[$kpiId] ?? 0) + (float) $nilai;
            }
        }

        foreach ($masterKpis as $masterKpi) {
            if (! array_key_exists($masterKpi->id, $realisasiPerKpi)) {
                $penilaian = PenilaianKpi::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->where('periode_id', $periode->id)
                    ->where('master_kpi_id', $masterKpi->id)
                    ->first();

                if (
                    $penilaian
                    && $penilaian->realisasi_otomatis !== null
                    && (float) $penilaian->realisasi_final === (float) $penilaian->realisasi_otomatis
                ) {
                    $penilaian->update([
                        'realisasi_otomatis' => null,
                        'realisasi_final' => null,
                        'persen_capaian' => null,
                        'skor' => null,
                    ]);
                }

                continue;
            }

            $target = (float) ($masterKpi->target_default ?? 0);
            $realisasi = (float) $realisasiPerKpi[$masterKpi->id];
            $persenCapaian = KpiCalculator::achievementPercentage(
                $masterKpi->arah_capaian,
                $target,
                $realisasi,
                110
            );

            PenilaianKpi::updateOrCreate(
                [
                    'pegawai_id' => $pegawai->id,
                    'periode_id' => $periode->id,
                    'master_kpi_id' => $masterKpi->id,
                ],
                [
                    'target' => $target,
                    'realisasi_otomatis' => $realisasi,
                    'realisasi_final' => $realisasi,
                    'persen_capaian' => $persenCapaian,
                    'skor' => $this->skorDariCapaian($persenCapaian),
                    'keterangan' => 'Dihitung otomatis dari laporan harian yang disetujui.',
                ]
            );
        }
    }

    private function skorDariCapaian(float $persenCapaian): int
    {
        return match (true) {
            $persenCapaian >= 100 => 5,
            $persenCapaian >= 90 => 4,
            $persenCapaian >= 75 => 3,
            $persenCapaian >= 60 => 2,
            default => 1,
        };
    }

}
