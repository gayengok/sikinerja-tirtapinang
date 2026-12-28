<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Services\Cuti\PresensiCutiService;
use App\Support\HariLibur;
use Carbon\Carbon;

class LemburPresensiService
{
    public function __construct(
        private readonly JadwalShiftOperatorService $shifts,
        private readonly PresensiCutiService $leave,
    ) {}

    /**
     * Only the latest work date with a punch or overtime authorization can be active.
     * An older authorization cannot overwrite a later day's attendance.
     */
    public function aktifUntuk(Pegawai $pegawai, Carbon $now): ?Absensi
    {
        if ($pegawai->status !== 'aktif') {
            return null;
        }

        $record = $pegawai->absensis()
            ->where('tanggal', '>=', $now->copy()->timezone('Asia/Jakarta')->subDays(2)->toDateString())
            ->whereDate('tanggal', '<=', $now->copy()->timezone('Asia/Jakarta')->toDateString())
            ->where(fn ($q) => $q->whereNotNull('jam_masuk')->orWhereNotNull('jam_pulang')->orWhereNotNull('lembur_dibuka_timestamp'))
            ->orderByDesc('tanggal')->orderByDesc('id')->first();

        return $record?->lemburAktifPada($now) ? $record : null;
    }

    /**
     * Resolve and freeze the scheduled checkout, not the normal attendance
     * window's closing time or the supervisor's authorization time.
     */
    public function calon(Pegawai $pegawai, Carbon $date): Absensi
    {
        return new Absensi([
            'pegawai_id' => $pegawai->id,
            'tanggal' => $date->toDateString(),
            'status' => $pegawai->jenis_pegawai === 'operator'
                ? $this->shifts->statusPadaTanggal($pegawai, $date) : 'hadir',
        ]);
    }

    public function jadwalMulai(Absensi $record, Pegawai $pegawai, Carbon $now): ?Carbon
    {
        if ($pegawai->status !== 'aktif' || $record->status_verifikasi === 'terverifikasi' || ! $record->bolehLembur()
            || $record->lembur_dibuka_timestamp !== null) {
            return null;
        }
        if ($this->aktifUntuk($pegawai, $now)) {
            return null;
        }
        $date = Carbon::parse($record->tanggal->toDateString(), 'Asia/Jakarta');
        $now = $now->copy()->timezone('Asia/Jakarta');
        if ($date->gt($now) || $this->leave->tanggalDisetujui($pegawai->id, $date->toDateString(), $date->toDateString())) {
            return null;
        }

        $scheduleStatus = $record->status;
        if ($pegawai->jenis_pegawai === 'operator') {
            $scheduleStatus = $this->shifts->statusPadaTanggal($pegawai, $date);
            if (! in_array($scheduleStatus, ['shift_1', 'shift_2', 'shift_3'], true)
                || ! in_array($record->status, [$scheduleStatus, 'dinas_luar'], true)) {
                return null;
            }
        } elseif (! in_array($record->status, ['hadir', 'dinas_luar'], true) || HariLibur::detail($date->toDateString())) {
            return null;
        }

        $schedule = MasterJamKerja::untukPegawaiPadaTanggal($pegawai, $date, $scheduleStatus);
        if (! $schedule) {
            return null;
        }

        $start = $date->copy()->setTimeFromTimeString($schedule->jam_pulang);
        if ($schedule->isOvernight()) {
            $start->addDay();
        }

        [$open, $close] = $schedule->rentangAbsenPulang();
        $opens = $start->copy()->setTimeFromTimeString($open->format('H:i:s'));
        if ($opens->gt($start->copy()->addHours(12))) {
            $opens->subDay();
        } elseif ($opens->lt($start->copy()->subHours(12))) {
            $opens->addDay();
        }
        $closing = $opens->copy()->setTimeFromTimeString($close->format('H:i:s'));
        if ($closing->lt($opens)) {
            $closing->addDay();
        }

        // The normal checkout window is inclusive; overtime opens after it closes.
        if ($now->lt($start) || $now->lte($closing) || $now->gt($start->copy()->addHours(24))
            || (filled($record->jam_masuk) && $now->lt($date->copy()->setTimeFromTimeString($record->jam_masuk)))
            || $pegawai->absensis()->whereDate('tanggal', '>', $date->toDateString())
                ->where(fn ($q) => $q->whereNotNull('jam_masuk')->orWhereNotNull('jam_pulang')->orWhereNotNull('lembur_dibuka_timestamp'))->exists()) {
            return null;
        }

        return $start;
    }
}
