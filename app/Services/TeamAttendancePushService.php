<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Models\User;
use App\Models\WebPushDelivery;
use App\Models\WebPushReviewCycle;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TeamAttendancePushService
{
    private const REVIEWERS = ['atasan', 'kepala_bagian', 'direktur'];

    public function __construct(
        private readonly TeamVisibilityService $visibility,
        private readonly JadwalShiftOperatorService $shifts,
        private readonly WebPushService $push,
    ) {}

    public function configured(): bool
    {
        return WebPushService::configured() && Schema::hasTable('web_push_review_cycles');
    }

    public function reviewerFor(Pegawai $employee): ?User
    {
        $reviewer = $employee->atasan?->user;

        if (! $reviewer
            || ! $this->isReviewer($reviewer)
            || ! $this->visibility->attendanceEmployeeIds($reviewer)->contains($employee->id)) {
            return null;
        }

        return $reviewer;
    }

    public function recorded(Absensi $attendance, string $kind, Carbon $at, bool $outside): void
    {
        if (! $this->configured() || ! in_array($kind, ['masuk', 'pulang'], true)) {
            return;
        }

        $this->recordEvent($attendance, $kind, $at, $outside);
    }

    public function recordEvent(Absensi $attendance, string $kind, Carbon $at, bool $outside): void
    {
        if (! in_array($kind, ['masuk', 'pulang'], true)) {
            return;
        }

        $attendance->loadMissing('pegawai.atasan.user');
        $employee = $attendance->pegawai;
        $reviewer = $this->reviewerFor($employee);
        if (! $reviewer) {
            return;
        }

        $at = $at->copy()->timezone('Asia/Jakarta');
        $workDate = $attendance->tanggal->toDateString();
        $date = $at->copy()->locale('id')->translatedFormat('d F Y');
        $location = $outside ? 'di luar kantor' : 'di kantor';
        $name = $employee->nama;
        $time = $at->format('H:i:s');
        $schedule = MasterJamKerja::untukPegawaiPadaTanggal($employee, Carbon::parse($workDate,'Asia/Jakarta'), $employee->jenis_pegawai === 'operator' ? $attendance->status : 'hadir');
        $timing = '';
        if (in_array($attendance->status,['izin','sakit','alpa'],true)) {
            $timing = ' Status: '.ucfirst($attendance->status).'.';
        } elseif ($schedule && $kind === 'masuk') {
            $limit = Carbon::parse($workDate,'Asia/Jakarta')->setTimeFromTimeString($schedule->jam_masuk)->addMinutes((int)$schedule->toleransi_menit);
            $timing = $at->gt($limit) ? ' Status: terlambat.' : ' Status: tepat waktu.';
        } elseif ($kind === 'pulang' && $attendance->lemburSelesai()) {
            $timing = ' Status: pulang lembur.';
        } elseif ($schedule && $kind === 'pulang') {
            $end = Carbon::parse($workDate,'Asia/Jakarta')->setTimeFromTimeString($schedule->jam_pulang);
            if ($schedule->isOvernight()) $end->addDay();
            $timing = $at->lt($end) ? ' Status: pulang lebih awal.' : ' Status: pulang sesuai jadwal.';
        }

        $this->push->enqueue(
            $reviewer,
            "team-attendance:{$attendance->id}:{$kind}",
            'team_attendance',
            $workDate,
            'Presensi '.$kind.' bawahan',
            "{$name} telah melakukan absen {$kind} {$location} pada {$date} pukul {$time} WIB.{$timing} Jangan lupa verifikasi.",
            route($this->visibility->routePrefix($reviewer).'.absensi.show', $attendance, false),
            $at->copy()->addHours(6),
            $attendance->id,
        );

        $this->track($reviewer, $workDate, $employee, $attendance->status);
    }

    public function generate(Carbon $now): void
    {
        $now = $now->copy()->timezone('Asia/Jakarta');
        $today = $now->toDateString();

        User::query()->whereIn('role', self::REVIEWERS)
            ->whereHas('pegawai', fn ($query) => $query->where('status', 'aktif'))
            ->with('pegawai')->chunkById(100, function ($users) use ($today) {
                foreach ($users as $reviewer) {
                    $first = $this->pendingQuery($reviewer, $today)->with('pegawai')->first();
                    if ($first) {
                        $this->track($reviewer, $today, $first->pegawai, $first->status);
                    }
                }
            });

        WebPushReviewCycle::query()->whereNull('closed_at')
            ->where('next_due_at', '<=', $now->copy()->timezone(config('app.timezone')))
            ->chunkById(100, function ($cycles) use ($now) {
                foreach ($cycles as $cycle) {
                    $this->processCycle($cycle->id, $now);
                }
            });
    }

    public function pendingCount(User $reviewer, string $date): int
    {
        return $this->pendingQuery($reviewer, $date)->count();
    }

    public function allowedDelivery(User $reviewer, WebPushDelivery $delivery): bool
    {
        if (! $this->isReviewer($reviewer)) {
            return false;
        }

        if ($delivery->kind === 'review_reminder') {
            return $delivery->work_date !== null
                && $this->pendingCount($reviewer, $delivery->work_date->toDateString()) > 0;
        }

        if ($delivery->kind !== 'team_attendance' || ! $delivery->attendance_id || ! $delivery->work_date) {
            return false;
        }

        return Absensi::query()->whereKey($delivery->attendance_id)
            ->whereDate('tanggal', $delivery->work_date->toDateString())
            ->whereIn('pegawai_id', $this->visibility->attendanceEmployeeIds($reviewer))
            ->exists();
    }

    public function deliveryTarget(User $reviewer, WebPushDelivery $delivery): string
    {
        $prefix = $this->visibility->routePrefix($reviewer).'.absensi';

        if ($delivery->kind === 'team_attendance') {
            return route($prefix.'.show', ['absensi' => $delivery->attendance_id], false);
        }

        return route($prefix.'.index', [
            'tahun' => $delivery->work_date->year,
            'bulan' => $delivery->work_date->month,
            'tanggal' => $delivery->work_date->day,
        ], false);
    }

    public function reviewMessage(User $reviewer, string $date, int $count, Carbon $now): string
    {
        $label = match ($reviewer->role) {
            'kepala_bagian' => 'atasan',
            'direktur' => 'kepala bagian',
            default => 'pegawai',
        };
        $day = Carbon::parse($date, 'Asia/Jakarta')->locale('id')->translatedFormat('d F Y');
        $when = $date === $now->copy()->timezone('Asia/Jakarta')->toDateString()
            ? "hari ini ({$day})" : "tanggal {$day}";

        return "Terdapat {$count} data absensi {$label} {$when} yang belum selesai diverifikasi. Mohon segera lakukan verifikasi.";
    }

    public function initialDue(User $reviewer, string $date, Pegawai $employee, string $status): ?Carbon
    {
        $day = Carbon::parse($date, 'Asia/Jakarta')->startOfDay();
        $reviewerStatus = $reviewer->pegawai->jenis_pegawai === 'operator'
            ? $this->shifts->statusPadaTanggal($reviewer->pegawai, $day) : 'hadir';
        $schedule = $reviewerStatus && $reviewerStatus !== 'L'
            ? MasterJamKerja::untukPegawaiPadaTanggal($reviewer->pegawai, $day, $reviewerStatus) : null;

        if (! $schedule) {
            $employeeStatus = $employee->jenis_pegawai === 'operator'
                ? $this->shifts->statusPadaTanggal($employee, $day) ?? $status : 'hadir';
            $schedule = MasterJamKerja::untukPegawaiPadaTanggal($employee, $day, $employeeStatus);
        }

        if (! $schedule || ! $schedule->jam_pulang) {
            return null;
        }

        $due = $day->copy()->setTimeFromTimeString($schedule->jam_pulang);
        if ($schedule->isOvernight()) {
            $due->addDay();
        }

        return $due;
    }

    private function isReviewer(User $user): bool
    {
        return in_array($user->role, self::REVIEWERS, true)
            && $user->pegawai?->status === 'aktif';
    }

    private function pendingQuery(User $reviewer, string $date): Builder
    {
        $ids = $this->isReviewer($reviewer)
            ? $this->visibility->attendanceEmployeeIds($reviewer) : [];

        return Absensi::query()->whereDate('tanggal', $date)
            ->whereIn('pegawai_id', $ids)
            ->where(function (Builder $query) {
                $query->whereNotNull('jam_masuk')->orWhereNotNull('jam_pulang');
            })->where(function (Builder $query) {
                $query->whereNull('status_verifikasi')->orWhere('status_verifikasi', '!=', 'terverifikasi');
            });
    }

    private function track(User $reviewer, string $date, Pegawai $employee, string $status): void
    {
        $cycle = WebPushReviewCycle::where('user_id', $reviewer->id)->whereDate('work_date', $date)->first();
        if ($cycle) {
            $changes = [];
            if ($cycle->closed_at !== null) {
                $changes['closed_at'] = null;
            }
            if ($cycle->last_due_at === null) {
                $due = $this->initialDue($reviewer, $date, $employee, $status);
                if ($due && ! $cycle->next_due_at->equalTo($due)) {
                    $changes['next_due_at'] = $due->copy()->timezone(config('app.timezone'));
                }
            }
            if ($changes) {
                $cycle->update($changes);
            }
            return;
        }

        $due = $this->initialDue($reviewer, $date, $employee, $status);
        if ($due) {
            WebPushReviewCycle::firstOrCreate(
                ['user_id' => $reviewer->id, 'work_date' => $date],
                ['next_due_at' => $due->copy()->timezone(config('app.timezone'))],
            );
        }
    }

    private function processCycle(int $id, Carbon $now): void
    {
        DB::transaction(function () use ($id, $now) {
            $cycle = WebPushReviewCycle::whereKey($id)->lockForUpdate()->first();
            if (! $cycle || $cycle->closed_at || $cycle->next_due_at->gt($now)) {
                return;
            }

            $reviewer = $cycle->user;
            $date = $cycle->work_date->toDateString();
            $count = $reviewer ? $this->pendingCount($reviewer, $date) : 0;
            if (! $count) {
                $cycle->update(['closed_at' => $now->copy()->timezone(config('app.timezone'))]);
                return;
            }

            $slot = $cycle->next_due_at->copy()->timezone('Asia/Jakarta');
            $seconds = max(0, $now->timestamp - $slot->timestamp);
            $slot->addHours(intdiv($seconds, 21600) * 6);
            $next = $slot->copy()->addHours(6);

            $this->push->enqueue(
                $reviewer, "review:{$reviewer->id}:{$date}:{$slot->timestamp}", 'review_reminder', $date,
                'Pengingat verifikasi absensi', $this->reviewMessage($reviewer, $date, $count, $now),
                route($this->visibility->routePrefix($reviewer).'.absensi.index', [
                    'tahun' => $cycle->work_date->year,
                    'bulan' => $cycle->work_date->month,
                    'tanggal' => $cycle->work_date->day,
                ], false),
                $now->copy()->addMinutes(30),
            );

            $cycle->update([
                'last_due_at' => $slot->copy()->timezone(config('app.timezone')),
                'next_due_at' => $next->copy()->timezone(config('app.timezone')),
            ]);
        });
    }
}
