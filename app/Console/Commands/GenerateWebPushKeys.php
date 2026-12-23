<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class GenerateWebPushKeys extends Command
{
    protected $signature = 'web-push:keys';

    protected $description = 'Membuat pasangan kunci VAPID baru untuk konfigurasi Web Push';

    public function handle(): int
    {
        if (! class_exists(VAPID::class)) {
            $this->error('Instal minishlink/web-push terlebih dahulu.');
            return self::FAILURE;
        }

        if (filled(config('webpush.private_key'))) {
            $this->error('Kunci VAPID sudah ada. Jangan menggantinya karena perangkat perlu didaftarkan ulang.');
            return self::FAILURE;
        }

        $keys = VAPID::createVapidKeys();
        $this->line('WEB_PUSH_PUBLIC_KEY='.$keys['publicKey']);
        $this->line('WEB_PUSH_PRIVATE_KEY='.$keys['privateKey']);

        return self::SUCCESS;
    }
}
