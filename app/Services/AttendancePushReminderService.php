<?php

namespace App\Services;

use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Models\User;
use App\Models\WebPushSubscription;
use App\Services\Cuti\PresensiCutiService;
use App\Support\HariLibur;
use Carbon\Carbon;

class AttendancePushReminderService
{
    public function __construct(
        private readonly JadwalShiftOperatorService $shifts,
        private readonly PresensiCutiService $leave,
        private readonly WebPushService $push,
    ) {}

    public function generate(Carbon $now): void
    {
        $now = $now->copy()->timezone('Asia/Jakarta');
        User::query()->where('web_push_enabled', true)
            ->whereIn('role', ['pegawai', 'atasan', 'kepala_bagian'])
            ->whereIn('id', WebPushSubscription::query()->select('user_id'))
            ->whereHas('pegawai', fn ($query) => $query->where('status', 'aktif'))
            ->with('pegawai')->chunkById(100, function ($users) use ($now) {
                foreach ($users as $user) {
                    $dates = [$now->copy()->startOfDay(), $now->copy()->subDay()->startOfDay(), $now->copy()->addDay()->startOfDay()];
                    foreach ($dates as $date) {
                        $this->generateForDate($user, $date, $now);
                    }
                }
            });
    }

    private function generateForDate(User $user, Carbon $date, Carbon $now): void
    {
        $pegawai = $user->pegawai;
        $day = $date->toDateString();
        if ($pegawai->jenis_pegawai !== 'operator' && HariLibur::detail($day)) {
            return;
        }

        $status = $pegawai->jenis_pegawai === 'operator' ? $this->shifts->statusPadaTanggal($pegawai, $date) : 'hadir';
        if (! $status || $status === 'L') {
            return;
        }

        if ($this->leave->tanggalDisetujui($pegawai->id, $day, $day)) return;
        $schedule = MasterJamKerja::untukPegawaiPadaTanggal($pegawai, $date, $status);
        if (! $schedule) {
            return;
        }

        foreach (['masuk', 'pulang'] as $kind) {
            $window = $this->window($schedule, $date, $kind, $status);
            if ($window === null) {
                continue;
            }
            [$opens, $closes] = $window;
            $events = $this->events($kind, $opens, $closes);
            foreach ($events as [$key, $due, $title, $body]) {
                if ($now->lt($due) || $now->gte($due->copy()->addMinute())) {
                    continue;
                }

                if ($key !== 'closed' && ! $this->stillNeeded($pegawai, $day, $kind)) {
                    continue;
                }

                if ($kind === 'pulang' && $opens->toDateString() !== $day
                    && ! $pegawai->absensis()->whereDate('tanggal', $day)->where('status', 'shift_3')->whereNotNull('jam_masuk')->exists()) {
                    continue;
                }

                $expiry = $due->copy()->addMinutes(3);
                if ($key !== 'closed' && $expiry->gt($closes)) {
                    $expiry = $closes->copy();
                }
                $this->push->enqueue(
                    $user, "reminder:{$day}:{$kind}:{$key}", $key === 'closed' ? 'attendance_closed' : $kind, $day, $title, $body,
                    route(WebPushService::attendanceRoute($user).'.index', [], false), $expiry,
                );
            }
        }
    }

    public function stillNeeded(Pegawai $pegawai, string $date, string $kind): bool
    {
        if (($pegawai->jenis_pegawai !== 'operator' && HariLibur::detail($date))
            || $this->leave->tanggalDisetujui($pegawai->id, $date, $date)) {
            return false;
        }

        $day = Carbon::parse($date, 'Asia/Jakarta');
        $status = $pegawai->jenis_pegawai === 'operator' ? $this->shifts->statusPadaTanggal($pegawai, $day) : 'hadir';
        if (! $status || $status === 'L' || ! MasterJamKerja::untukPegawaiPadaTanggal($pegawai, $day, $status)) {
            return false;
        }

        $attendance = $pegawai->absensis()->whereDate('tanggal', $date)->first();
        if ($kind === 'pulang' && $attendance?->lemburAktifPada(Carbon::now('Asia/Jakarta'))) {
            return false;
        }
        return ! in_array($attendance?->status, ['cuti', 'izin', 'sakit', 'alpa'], true)
            && ! filled($attendance?->{'jam_'.$kind});
    }

    public function window(MasterJamKerja $schedule, Carbon $date, string $kind, string $status): ?array
    {
        $reference = $date->copy()->setTimeFromTimeString($kind === 'masuk' ? $schedule->jam_masuk : $schedule->jam_pulang);
        if ($kind === 'pulang' && $schedule->isOvernight()) {
            if ($status !== 'shift_3') {
                return null;
            }
            $reference->addDay();
        }

        [$from, $to] = $kind === 'masuk' ? $schedule->rentangAbsenMasuk() : $schedule->rentangAbsenPulang();
        $opens = $reference->copy()->setTimeFromTimeString($from->format('H:i:s'));
        if ($opens->gt($reference->copy()->addHours(12))) {
            $opens->subDay();
        } elseif ($opens->lt($reference->copy()->subHours(12))) {
            $opens->addDay();
        }

        $closes = $opens->copy()->setTimeFromTimeString($to->format('H:i:s'));
        if ($closes->lt($opens)) {
            $closes->addDay();
        }

        return [$opens, $closes];
    }

    public function events(string $kind, Carbon $opens, Carbon $closes): array
    {
        $label = $kind === 'masuk' ? 'masuk' : 'pulang';
        $opening = $opens->format('H:i').' WIB';
        $closing = $closes->format('H:i').' WIB';
        $events = [];

        {
            foreach ([30, 15] as $minutes) {
                $events[] = ["before_open_{$minutes}", $opens->copy()->subMinutes($minutes),
                    "Pengingat presensi {$label}", "Presensi {$label} dibuka pukul {$opening}, {$minutes} menit lagi."];
            }
        }

        $events[] = ['open', $opens->copy(), "Presensi {$label} sudah dibuka", "Silakan presensi {$label}. Batas presensi pukul {$closing}."];

        foreach ($kind === 'masuk' ? [5] : [30, 15, 5] as $minutes) {
            $due = $closes->copy()->subMinutes($minutes);
            if ($due->lte($opens)) {
                continue;
            }
            $events[] = ["before_close_{$minutes}", $due, "Pengingat presensi {$label}",
                "Batas presensi {$label} pukul {$closing}, {$minutes} menit lagi."];
        }

        $events[] = ['closed', $closes->copy(), "Absensi {$label} ditutup", "Waktu absensi {$label} telah berakhir."];
        return $events;
    }
}
