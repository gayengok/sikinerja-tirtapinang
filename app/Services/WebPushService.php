<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\User;
use App\Models\WebPushDelivery;
use App\Models\WebPushSubscription;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class WebPushService
{
    public static function configured(): bool
    {
        return config('webpush.enabled')
            && filled(config('webpush.public_key'))
            && filled(config('webpush.private_key'))
            && filled(config('webpush.subject'))
            && class_exists(WebPush::class);
    }

    public static function eligible(User $user): bool
    {
        return $user->role === 'master'
            || (in_array($user->role, ['pegawai', 'atasan', 'kepala_bagian', 'direktur'], true)
                && $user->pegawai?->status === 'aktif');
    }

    public static function personalAttendanceEligible(User $user): bool
    {
        return in_array($user->role, ['pegawai', 'atasan', 'kepala_bagian', 'direktur'], true)
            && self::eligible($user);
    }

    public static function allowedEndpoint(string $endpoint): bool
    {
        $parts = parse_url($endpoint);
        if (! $parts || ($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['fragment']) || ($parts['port'] ?? 443) !== 443
            || empty($parts['path'])) {
            return false;
        }
        $host = strtolower($parts['host'] ?? '');

        return in_array($host, ['fcm.googleapis.com', 'updates.push.services.mozilla.com', 'push.services.mozilla.com', 'web.push.apple.com'], true)
            || str_ends_with($host, '.push.apple.com')
            || str_ends_with($host, '.notify.windows.com');
    }

    public static function attendanceRoute(User $user): string
    {
        return match ($user->role) {
            'atasan' => 'atasan.absensi-saya',
            'kepala_bagian' => 'kepala_bagian.absensi-saya',
            'direktur' => 'direktur.absensi-saya',
            default => 'pegawai.absensi',
        };
    }

    public function verified(Absensi $absensi): void
    {
        if (! self::configured()) {
            return;
        }

        $user = $absensi->pegawai->user;
        if (! $user || ! self::personalAttendanceEligible($user) || ! $user->web_push_enabled) {
            return;
        }

        $date = $absensi->tanggal->copy()->locale('id')->translatedFormat('d F Y');
        $time = $absensi->diverifikasi_pada->copy()->timezone('Asia/Jakarta');
        $this->enqueue(
            $user,
            'verified:'.$absensi->id.':'.$time->timestamp,
            'verified',
            $absensi->tanggal->toDateString(),
            'Absensi terverifikasi',
            "Absensi tanggal {$date} sudah diverifikasi pukul ".$time->format('H:i:s').' WIB.',
            route(self::attendanceRoute($user).'.show', $absensi, false),
            now()->addDay(),
            $absensi->id,
        );
    }

    public function enqueue(User $user, string $event, string $kind, string $date, string $title, string $body, string $url, Carbon $expiry, ?int $attendanceId = null): void
    {
        if (! $user->web_push_enabled || !self::eligible($user) || !app(NotificationPolicy::class)->allows($user,$kind) || $expiry->lte(now())) {
            return;
        }

        $ids = WebPushSubscription::query()->where('user_id', $user->id)->pluck('id');
        foreach ($ids as $id) {
            DB::table('web_push_deliveries')->insertOrIgnore(array_merge([
                'subscription_id' => $id,
                'event_key' => hash('sha256', $event),
                'kind' => $kind,
                'work_date' => $date,
                'title' => $title,
                'body' => $body,
                'url' => $url,
                'available_at' => now(),
                'expires_at' => $expiry->copy()->timezone(config('app.timezone')),
                'status' => 'pending',
                'attempts' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ], $attendanceId === null ? [] : ['attendance_id' => $attendanceId]));
        }
    }

    public function dispatch(AttendancePushReminderService $reminders, TeamAttendancePushService $team): void
    {
        $sender = new WebPush([
            'VAPID' => [
                'subject' => config('webpush.subject'),
                'publicKey' => config('webpush.public_key'),
                'privateKey' => config('webpush.private_key'),
            ],
        ], [], 5, ['allow_redirects' => false]);

        WebPushDelivery::query()->where('status', 'processing')
            ->where('updated_at', '<', now()->subMinutes(15))->update(['status' => 'failed']);
        WebPushDelivery::query()->where('status', 'pending')
            ->where('expires_at', '<=', now())->update(['status' => 'expired']);

        $sender->setReuseVAPIDHeaders(true);
        $pending = WebPushDelivery::query()->where('status', 'pending')
            ->where('available_at', '<=', now())->where('expires_at', '>', now())
            ->orderBy('expires_at')->orderBy('id')->limit(500)->get();
        $queued = [];

        foreach ($pending as $delivery) {
            $claimed = WebPushDelivery::query()->whereKey($delivery->id)->where('status', 'pending')
                ->update(['status' => 'processing', 'attempts' => DB::raw('attempts + 1')]);
            if (! $claimed) {
                continue;
            }

            try {
                $delivery->refresh();
                $subscription = $delivery->subscription;
                $user = $subscription?->user;
                if (! $user || ! self::eligible($user) || ! $user->web_push_enabled
                    || ! app(NotificationPolicy::class)->allows($user,$delivery->kind)
                    || ! self::allowedEndpoint($subscription->endpoint)
                    || $delivery->expires_at->lte(now())
                    || (in_array($delivery->kind, ['masuk', 'pulang', 'verified'], true) && ! self::personalAttendanceEligible($user))
                    || (in_array($delivery->kind, ['masuk', 'pulang'], true) && ! $reminders->stillNeeded($user->pegawai, $delivery->work_date->toDateString(), $delivery->kind))) {
                    $delivery->update(['status' => 'cancelled']);
                    continue;
                }

                if ($delivery->kind === 'team_missing' &&
                    ! app(DailyPushService::class)->missingStillNeeded($user, $delivery)) {
                    $delivery->update(['status' => 'cancelled']);
                    continue;
                }

                if ($delivery->kind === 'verified' && $delivery->attendance_id &&
                    !Absensi::whereKey($delivery->attendance_id)->where('pegawai_id',$user->pegawai?->id)->where('status_verifikasi','terverifikasi')->exists()) {
                    $delivery->update(['status'=>'cancelled']);
                    continue;
                }
                if ($delivery->kind === 'overtime' && (! $delivery->attendance_id
                    || !($record = Absensi::find($delivery->attendance_id))
                    || $record->pegawai_id !== $user->pegawai?->id
                    || !$record->lemburAktifPada(Carbon::now('Asia/Jakarta')))) {
                    $delivery->update(['status'=>'cancelled']);
                    continue;
                }
                $body = $delivery->body;
                $url = $delivery->url;
                if (in_array($delivery->kind, ['team_attendance', 'review_reminder'], true)) {
                    if (! $team->allowedDelivery($user, $delivery)) {
                        $delivery->update(['status' => 'cancelled']);
                        continue;
                    }

                    $url = $team->deliveryTarget($user, $delivery);
                    if ($delivery->kind === 'review_reminder') {
                        $date = $delivery->work_date->toDateString();
                        $count = $team->pendingCount($user, $date);
                        if (! $count) {
                            $delivery->update(['status' => 'cancelled']);
                            continue;
                        }
                        $body = $team->reviewMessage($user, $date, $count, now());
                    } elseif (Absensi::whereKey($delivery->attendance_id)->where('status_verifikasi', 'terverifikasi')->exists()) {
                        $body = str_replace(' Jangan lupa verifikasi.', '', $body);
                    }
                }

                $topic = substr($delivery->event_key, 0, 32);
                $sender->queueNotification(Subscription::create([
                    'endpoint' => $subscription->endpoint,
                    'keys' => ['p256dh' => $subscription->public_key, 'auth' => $subscription->auth_token],
                    'contentEncoding' => 'aes128gcm',
                ]), json_encode([
                    'title' => $delivery->title,
                    'body' => $body,
                    'url' => $url,
                    'tag' => $delivery->event_key,
                ], JSON_THROW_ON_ERROR), [
                    'TTL' => max(1, (int) now()->diffInSeconds($delivery->expires_at)),
                    'urgency' => 'high',
                    'topic' => $topic,
                ]);

                $queued[$subscription->endpoint.'|'.$topic] = $delivery;
            } catch (\Throwable) {
                $this->retry($delivery);
            }
        }

        try {
            foreach ($sender->flush(100) as $report) {
                $request = $report->getRequest();
                $key = (string) $request->getUri().'|'.$request->getHeaderLine('Topic');
                $delivery = $queued[$key] ?? null;
                if (! $delivery) {
                    continue;
                }
                unset($queued[$key]);

                if ($report->isSuccess()) {
                    $delivery->update(['status' => 'sent']);
                } elseif ($report->isSubscriptionExpired()) {
                    $delivery->subscription?->delete();
                } else {
                    $this->retry($delivery);
                }
            }
        } catch (\Throwable) {
        }

        foreach ($queued as $delivery) {
            $delivery->update(['status' => 'failed']);
        }

        WebPushDelivery::query()->where('expires_at', '<', now()->subDays(7))->delete();
    }

    private function retry(WebPushDelivery $delivery): void
    {
        $next = now()->addMinute();
        $delivery->update([
            'status' => $delivery->attempts < 3 && $next->lt($delivery->expires_at) ? 'pending' : 'failed',
            'available_at' => $next,
        ]);
    }
}
