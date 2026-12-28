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
        {--deliver-only : Hanya kirim notifikasi dalam antrean}';

    protected $description = 'Menyiapkan dan mengirim notifikasi presensi ke perangkat yang sudah berlangganan';

    public function handle(AttendancePushReminderService $reminders, WebPushService $push, TeamAttendancePushService $team): int
    {
        if (! WebPushService::configured()) {
            $this->info('Web Push belum diaktifkan atau belum dikonfigurasi.');
            return self::SUCCESS;
        }

        if ($this->option('reminders-only') && $this->option('deliver-only')) {
            $this->error('Pilih salah satu mode pengiriman.');
            return self::INVALID;
        }

        if (! $this->option('deliver-only')) {
            $now = now();
            $reminders->generate($now);
            app(\App\Services\AdditionalPushReminderService::class)->generate($now);
            if ($team->configured()) {
                $team->generate($now);
            }
        }

        if (! $this->option('reminders-only')) {
            $push->dispatch($reminders, $team);
        }

        return self::SUCCESS;
    }
}
