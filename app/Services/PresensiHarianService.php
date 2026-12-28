<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Support\HariLibur;
use Carbon\Carbon;

class PresensiHarianService
{
    public function __construct(
        private readonly JadwalShiftOperatorService $jadwalShiftOperatorService,
        private readonly LemburPresensiService $lembur
    ) {}

    public function untukTampilan(Pegawai $pegawai, Carbon $waktuSekarang): ?Absensi
    {
        return $this->lembur->aktifUntuk($pegawai, $waktuSekarang)
            ?? $pegawai->absensis()
            ->whereDate('tanggal', $waktuSekarang->toDateString())
            ->first()
            ?? $this->shiftMalamYangBisaPulang($pegawai, $waktuSekarang, true);
    }

    public function shiftMalamYangBisaPulang(
        Pegawai $pegawai,
        Carbon $waktuSekarang,
        bool $termasukSelesai = false
    ): ?Absensi {
        $tanggalKemarin = $waktuSekarang->copy()->subDay();
        $query = $pegawai->absensis()
            ->whereDate('tanggal', $tanggalKemarin->toDateString())
            ->where('status', 'shift_3')
            ->whereNotNull('jam_masuk');

        if (! $termasukSelesai) {
            $query->whereNull('jam_pulang');
        }

        $absensi = $query->first();

        if (! $absensi) {
            return null;
        }

        $jadwal = MasterJamKerja::untukPegawaiPadaTanggal($pegawai, $tanggalKemarin, 'shift_3');

        return $jadwal
            && $jadwal->isOvernight()
            && $this->waktuDalamRentang($waktuSekarang, $jadwal->rentangAbsenPulang())
            ? $absensi
            : null;
    }

    public function waktuDalamRentang(Carbon $waktuSekarang, array $rentang): bool
    {
        [$waktuBuka, $waktuTutup] = $rentang;
        $batasBuka = $waktuSekarang->copy()->setTimeFromTimeString($waktuBuka->format('H:i:s'));
        $batasTutup = $waktuSekarang->copy()->setTimeFromTimeString($waktuTutup->format('H:i:s'));

        if ($batasTutup->lt($batasBuka)) {
            if ($waktuSekarang->lte($batasTutup)) {
                $batasBuka->subDay();
            } else {
                $batasTutup->addDay();
            }
        }

        return $waktuSekarang->greaterThanOrEqualTo($batasBuka)
            && $waktuSekarang->lessThanOrEqualTo($batasTutup);
    }

    public function ringkasan(Pegawai $pegawai, Carbon $waktuSekarang, ?Absensi $absensi): array
    {
        $statusKhusus = [
            'izin' => ['label' => 'Izin', 'warna' => 'neutral'],
            'sakit' => ['label' => 'Sakit', 'warna' => 'neutral'],
            'cuti' => ['label' => 'Cuti', 'warna' => 'neutral'],
            'alpa' => ['label' => 'Alpa', 'warna' => 'missing'],
        ];

        if (isset($statusKhusus[$absensi?->status])) {
            return $statusKhusus[$absensi->status];
        }

        $masuk = filled($absensi?->jam_masuk);
        $pulang = filled($absensi?->jam_pulang);

        if ($absensi?->lemburAktifPada($waktuSekarang)) {
            return ['label' => 'Sedang Lembur', 'warna' => 'partial'];
        }

        if ($masuk && $pulang) {
            return ['label' => 'Sudah Absen', 'warna' => 'complete'];
        }

        if ($masuk) {
            return [
                'label' => $pegawai->jenis_pegawai === 'operator' ? 'Sudah Absen Masuk' : 'Sudah Absen Pagi',
                'warna' => 'partial',
            ];
        }

        if ($pulang) {
            return ['label' => 'Sudah Absen Pulang', 'warna' => 'partial'];
        }

        if ($pegawai->jenis_pegawai === 'operator'
            ? $this->jadwalShiftOperatorService->statusPadaTanggal($pegawai, $waktuSekarang) === 'L'
            : HariLibur::detail($waktuSekarang->toDateString()) !== null) {
            return ['label' => 'Hari Libur', 'warna' => 'neutral'];
        }

        return ['label' => 'Belum Absen', 'warna' => 'missing'];
    }

    public function detail(?Absensi $absensi): array
    {
        $detail = ['masuk' => null, 'pulang' => null];

        if (! $absensi) {
            return $detail;
        }

        foreach (['masuk', 'pulang'] as $jenis) {
            $jam = $absensi->{'jam_'.$jenis};

            if (! filled($jam)) {
                continue;
            }

            $tanggal = Carbon::parse($absensi->tanggal->toDateString(), 'Asia/Jakarta');

            if ($jenis === 'pulang' && $absensi->lemburSelesai()) {
                $tanggal = $absensi->lemburSelesai();
            } elseif ($jenis === 'pulang'
                && $absensi->status === 'shift_3'
                && filled($absensi->jam_masuk)
                && (string) $absensi->jam_pulang < (string) $absensi->jam_masuk
                && MasterJamKerja::untukPegawaiPadaTanggal($absensi->pegawai, $tanggal, 'shift_3')?->isOvernight()) {
                $tanggal->addDay();
            }

            $detail[$jenis] = [
                'tanggal' => $tanggal->locale('id')->translatedFormat('d F Y'),
                'jam' => Carbon::parse($jam, 'Asia/Jakarta')->format('H:i:s').' WIB',
            ];
        }

        return $detail;
    }
}
