<?php

namespace App\Console\Commands;

use App\Services\AttendancePushReminderService;
use App\Services\WebPushService;
use App\Services\TeamAttendancePushService;
use Illuminate\Console\Command;

class DispatchWebPush extends Command
{
    protected $signature = 'web-push:dispatch
        {--reminders-only : Hanya siapkan pengingat dari jadwal presensi}
        {--deliver-only : Hanya kirim notifikasi dalam antrean}
        {--weather-only : Hanya siapkan informasi cuaca, terpisah dari pengingat presensi}';

    protected $description = 'Menyiapkan dan mengirim notifikasi presensi ke perangkat yang sudah berlangganan';

    public function handle(AttendancePushReminderService $reminders, WebPushService $push, TeamAttendancePushService $team): int
    {
        if (! WebPushService::configured()) {
            $this->info('Web Push belum diaktifkan atau belum dikonfigurasi.');
            return self::SUCCESS;
        }

        if (count(array_filter([
            $this->option('reminders-only'), $this->option('deliver-only'), $this->option('weather-only'),
        ])) > 1) {
            $this->error('Pilih salah satu mode pengiriman.');
            return self::INVALID;
        }

        $now = now();
        if ($this->option('weather-only')) {
            app(\App\Services\AdditionalPushReminderService::class)->generate($now, true);
            return self::SUCCESS;
        }

        if (! $this->option('deliver-only')) {
            // Prioritize presensi and review. Failure in one generator must not
            // prevent other reminders from being queued.
            foreach ([
                fn () => $reminders->generate($now),
                fn () => $team->configured() ? $team->generate($now) : null,
                fn () => app(\App\Services\DailyPushService::class)->generate($now),
                fn () => app(\App\Services\AdditionalPushReminderService::class)->generate($now),
                fn () => app(\App\Services\NotificationEventService::class)->finalPeriods($now),
            ] as $task) {
                try { $task(); } catch (\Throwable $e) { report($e); }
            }
        }

        if (! $this->option('reminders-only')) {
            $push->dispatch($reminders, $team);
        }

        return self::SUCCESS;
    }
}
