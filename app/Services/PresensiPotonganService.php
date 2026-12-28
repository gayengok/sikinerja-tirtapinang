<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\MasterJenisPotongan;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Models\PeriodePenilaian;
use App\Models\PresensiPotongan;
use App\Support\HariLibur;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PresensiPotonganService
{
    private const EXEMPT_STATUSES = ['izin', 'sakit', 'cuti', 'dinas_luar'];
    private const PRESENT_STATUSES = ['hadir', 'shift_1', 'shift_2', 'shift_3'];

    public function __construct(
        private readonly JadwalShiftOperatorService $jadwalShiftOperatorService
    ) {}

    public function syncForPegawai(Pegawai $pegawai, PeriodePenilaian $periode): float
    {
        if ($periode->status === 'final') {
            return (float) PresensiPotongan::where('pegawai_id', $pegawai->id)
                ->where('periode_id', $periode->id)
                ->sum('persen_potongan');
        }

        $pegawai->loadMissing('jabatan');

        $tanggalMulai = Carbon::parse($periode->getRawOriginal('tanggal_mulai'))->startOfDay();
        $tanggalAkhir = Carbon::parse($periode->getRawOriginal('tanggal_selesai'))
            ->min(now()->startOfDay());

        if ($tanggalAkhir->lt($tanggalMulai)) {
            $this->replacePenalties($pegawai, $periode, []);

            return 0;
        }

        $jadwalKerja = MasterJamKerja::where(function ($query) use ($pegawai) {
            $query->whereNull('jabatan_id')
                ->orWhere('jabatan_id', $pegawai->jabatan_id);
        })->get();
        $absensiPerPegawai = $pegawai->absensis()
            ->whereDate('tanggal', '>=', $tanggalMulai->toDateString())
            ->whereDate('tanggal', '<=', $tanggalAkhir->toDateString())
            ->get()
            ->keyBy(fn ($absensi) => substr((string) $absensi->getRawOriginal('tanggal'), 0, 10));
        $rules = MasterJenisPotongan::all();
        $events = [];

        $tanggalCuti = array_flip(app(\App\Services\Cuti\PresensiCutiService::class)->tanggalDisetujui($pegawai->id, $tanggalMulai->toDateString(), $tanggalAkhir->toDateString()));

        for ($tanggal = $tanggalMulai->copy(); $tanggal->lte($tanggalAkhir); $tanggal->addDay()) {
            $dateKey = $tanggal->toDateString();

            if (isset($tanggalCuti[$dateKey])) {
                continue;
            }

            $absensi = $absensiPerPegawai->get($dateKey);
            if (
                ! $absensi
                && ($pegawai->jenis_pegawai ?? 'pegawai') === 'operator'
                && ! in_array(
                    $this->jadwalShiftOperatorService->statusPadaTanggal($pegawai, $tanggal),
                    ['shift_1', 'shift_2', 'shift_3'],
                    true
                )
            ) {
                continue;
            }
            $jadwal = $absensi
                ? $this->jadwalUntukTanggal($jadwalKerja, $pegawai, $tanggal, $absensi->status)
                : $this->jadwalTanpaPresensi($jadwalKerja, $pegawai, $tanggal);

            if ($absensi && $pegawai->jenis_pegawai === 'operator' && ! $jadwal) {
                $jadwal = $this->jadwalTanpaPresensi($jadwalKerja, $pegawai, $tanggal);
            }

            if (! $this->hariKerja($pegawai, $jadwal, $tanggal)) {
                continue;
            }

            if ($tanggal->isToday() && ! $jadwal) {
                continue;
            }

            if ($jadwal && now()->lt($this->waktuJadwal($tanggal, $jadwal->jam_pulang, $jadwal->isOvernight()))) {
                continue;
            }

            if (
                $absensi
                && in_array($absensi->status, self::EXEMPT_STATUSES, true)
                && $absensi->status_verifikasi === 'terverifikasi'
            ) {
                continue;
            }

            if (! $absensi) {
                $this->catatKejadian($events, $this->aturan($rules, 'alpa'));

                continue;
            }

            if (in_array($absensi->status, self::EXEMPT_STATUSES, true)) {
                if ($absensi->status_verifikasi === 'terverifikasi') {
                    continue;
                }

                $this->catatKejadian($events, $this->aturan($rules, 'alpa'));

                continue;
            }

            if (in_array($absensi->status, ['alpa', 'tidak_hadir'], true)) {
                $this->catatKejadian($events, $this->aturan($rules, 'alpa'));

                continue;
            }

            if (! in_array($absensi->status, self::PRESENT_STATUSES, true)) {
                continue;
            }

            if (! $absensi->jam_masuk) {
                $this->catatKejadian($events, $this->aturan($rules, 'tidak_absen'));
            } elseif ($jadwal) {
                $batasMasuk = $this->waktuJadwal($tanggal, $jadwal->jam_masuk)
                    ->addMinutes((int) $jadwal->toleransi_menit);
                $menitTerlambat = $this->menitSelisih($batasMasuk, $this->waktuJadwal($tanggal, $absensi->jam_masuk));

                if ($menitTerlambat > 0) {
                    $this->catatKejadian($events, $this->aturan($rules, 'terlambat', $menitTerlambat));
                }
            }

            if (! $absensi->jam_pulang) {
                if (! $absensi->lemburAktifPada(Carbon::now('Asia/Jakarta'))) {
                    $this->catatKejadian($events, $this->aturan($rules, 'tidak_absen'));
                }
            } elseif ($jadwal && ! $absensi->lemburSelesai()) {
                $menitPulangAwal = $this->menitSelisih(
                    $this->waktuJadwal($tanggal, $absensi->jam_pulang, $jadwal->isOvernight()),
                    $this->waktuJadwal($tanggal, $jadwal->jam_pulang, $jadwal->isOvernight())
                );
                if ($menitPulangAwal > 0) {
                    $this->catatKejadian($events, $this->aturan($rules, 'pulang_awal', $menitPulangAwal));
                }
            }
        }

        $this->replacePenalties($pegawai, $periode, $events);

        return min(100, round(array_sum(array_column($events, 'persen_potongan')), 2));
    }

    /**
     * @return list<string>
     */
    public function configurationIssues(): array
    {
        $rules = MasterJenisPotongan::all();
        $issues = [];
        foreach (['terlambat', 'tidak_absen', 'alpa'] as $type) {
            if (! $rules->contains('tipe_pelanggaran', $type)) {
                $issues[] = "Aturan potongan untuk '{$type}' belum tersedia.";
            }
        }

        return $issues;
    }

    public function scheduledWorkdaysInPayrollMonths(
        Pegawai $pegawai,
        PeriodePenilaian $periode
    ): int {
        $start = Carbon::parse($periode->getRawOriginal('tanggal_mulai'))->startOfMonth();
        $end = Carbon::parse($periode->getRawOriginal('tanggal_selesai'))->endOfMonth();
        if ($end->lt($start)) {
            return 0;
        }

        $pegawai->loadMissing('jabatan');
        $schedules = MasterJamKerja::where(function ($query) use ($pegawai) {
            $query->whereNull('jabatan_id')
                ->orWhere('jabatan_id', $pegawai->jabatan_id);
        })->get();
        $workingDays = 0;

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            if (HariLibur::detail($date->toDateString())) {
                continue;
            }

            if (($pegawai->jenis_pegawai ?? 'pegawai') === 'operator') {
                $shiftStatus = $this->jadwalShiftOperatorService->statusPadaTanggal($pegawai, $date);
                if (! in_array($shiftStatus, ['shift_1', 'shift_2', 'shift_3'], true)) {
                    continue;
                }

                $schedule = $this->jadwalUntukTanggal($schedules, $pegawai, $date, $shiftStatus);
            } else {
                $schedule = $this->jadwalUntukTanggal($schedules, $pegawai, $date, 'hadir');
            }

            if ($this->hariKerja($schedule, $date)) {
                $workingDays++;
            }
        }

        return $workingDays;
    }

    /**
     * @return list<string>
     */
    public function missingScheduleDates(Pegawai $pegawai, PeriodePenilaian $periode): array
    {
        $start = Carbon::parse($periode->getRawOriginal('tanggal_mulai'))->startOfDay();
        $end = Carbon::parse($periode->getRawOriginal('tanggal_selesai'))
            ->min(now()->startOfDay());
        if ($end->lt($start)) {
            return [];
        }

        $pegawai->loadMissing('jabatan');
        $schedules = MasterJamKerja::where(function ($query) use ($pegawai) {
            $query->whereNull('jabatan_id')
                ->orWhere('jabatan_id', $pegawai->jabatan_id);
        })->get();
        $attendance = $pegawai->absensis()
            ->whereDate('tanggal', '>=', $start->toDateString())
            ->whereDate('tanggal', '<=', $end->toDateString())
            ->whereIn('status', self::PRESENT_STATUSES)
            ->get();
        $missingDates = [];

        foreach ($attendance as $record) {
            $date = Carbon::parse($record->getRawOriginal('tanggal'));
            if (
                ! HariLibur::detail($date->toDateString())
                && ! $this->jadwalUntukTanggal($schedules, $pegawai, $date, $record->status)
            ) {
                $missingDates[] = $date->toDateString();
            }
        }

        return array_values(array_unique($missingDates));
    }

    private function jadwalUntukTanggal(
        Collection $jadwalKerja,
        Pegawai $pegawai,
        Carbon $tanggal,
        string $status
    ): ?MasterJamKerja
    {
        $namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        return MasterJamKerja::pilihUntukPegawai(
            $jadwalKerja,
            $pegawai,
            $namaHari[$tanggal->dayOfWeek],
            $status
        );
    }

    private function jadwalTanpaPresensi(
        Collection $jadwalKerja,
        Pegawai $pegawai,
        Carbon $tanggal
    ): ?MasterJamKerja {
        if (($pegawai->jenis_pegawai ?? 'pegawai') === 'operator') {
            $statusShift = $this->jadwalShiftOperatorService->statusPadaTanggal($pegawai, $tanggal);

            return $statusShift && $statusShift !== 'L'
                ? $this->jadwalUntukTanggal($jadwalKerja, $pegawai, $tanggal, $statusShift)
                : null;
        }

        return $this->jadwalUntukTanggal($jadwalKerja, $pegawai, $tanggal, 'hadir');
    }

    private function hariKerja(Pegawai $pegawai, mixed $jadwal, Carbon $tanggal): bool
    {
        if ($pegawai->jenis_pegawai === 'operator') {
            return $jadwal !== null && $this->jadwalShiftOperatorService->statusPadaTanggal($pegawai, $tanggal) !== 'L';
        }

        if (HariLibur::detail($tanggal->toDateString())) {
            return false;
        }

        if ($jadwal !== null) {
            return true;
        }

        return $tanggal->isWeekday();
    }

    private function waktuJadwal(Carbon $tanggal, string $waktu, bool $hariBerikutnya = false): Carbon
    {
        $waktuJadwal = Carbon::parse($tanggal->toDateString() . ' ' . $waktu);

        return $hariBerikutnya ? $waktuJadwal->addDay() : $waktuJadwal;
    }

    private function menitSelisih(Carbon $batas, Carbon $aktual): int
    {
        $selisihDetik = $aktual->getTimestamp() - $batas->getTimestamp();

        return $selisihDetik > 0 ? (int) ceil($selisihDetik / 60) : 0;
    }

    private function aturan(Collection $rules, string $tipe, ?int $menit = null): MasterJenisPotongan
    {
        $aturan = $rules
            ->where('tipe_pelanggaran', $tipe)
            ->filter(function (MasterJenisPotongan $rule) use ($menit) {
                if ($menit === null) {
                    return true;
                }

                return ($rule->menit_min === null || $menit >= $rule->menit_min)
                    && ($rule->menit_max === null || $menit <= $rule->menit_max);
            })
            ->sortByDesc('menit_min')
            ->first();

        if (! $aturan) {
            throw new RuntimeException("Aturan potongan presensi '{$tipe}' belum dikonfigurasi untuk kejadian tersebut.");
        }

        return $aturan;
    }

    private function catatKejadian(array &$events, MasterJenisPotongan $aturan): void
    {
        $aturanId = $aturan->id;
        $events[$aturanId] ??= [
            'jenis_potongan_id' => $aturanId,
            'jumlah_kejadian' => 0,
            'persen_potongan' => 0,
        ];
        $events[$aturanId]['jumlah_kejadian']++;
        $events[$aturanId]['persen_potongan'] += (float) $aturan->persen_potongan;
    }

    private function replacePenalties(Pegawai $pegawai, PeriodePenilaian $periode, array $events): void
    {
        DB::transaction(function () use ($pegawai, $periode, $events) {
            PresensiPotongan::where('pegawai_id', $pegawai->id)
                ->where('periode_id', $periode->id)
                ->delete();

            foreach ($events as $event) {
                $event['persen_potongan'] = round($event['persen_potongan'], 2);

                PresensiPotongan::create([
                    'pegawai_id' => $pegawai->id,
                    'periode_id' => $periode->id,
                    ...$event,
                ]);
            }
        });
    }
}
