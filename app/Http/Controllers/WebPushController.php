<?php

namespace App\Http\Controllers;

use App\Models\WebPushDelivery;
use App\Models\WebPushSubscription;
use App\Services\WebPushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WebPushController extends Controller
{
    public function status(Request $request)
    {
        $user = $this->user($request);
        $endpoint = $request->validate(['endpoint' => ['nullable', 'string', 'max:2048']])['endpoint'] ?? null;
        $deviceHash = $this->deviceHash($request);

        return response()->json([
            'enabled' => (bool) $user->web_push_enabled,
            'registered' => $endpoint && $deviceHash
                ? WebPushSubscription::where('user_id', $user->id)->where('device_hash', $deviceHash)
                    ->where('endpoint_hash', hash('sha256', $endpoint))->exists()
                : false,
        ]);
    }

    public function subscribe(Request $request)
    {
        $user = $this->user($request);
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:2048', 'url:https'],
            'keys.p256dh' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+={0,2}$/'],
            'keys.auth' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9_-]+={0,2}$/'],
        ]);

        $endpoint = $data['endpoint'];
        if (! WebPushService::allowedEndpoint($endpoint)
            || ! $this->keyLength($data['keys']['p256dh'], 65)
            || ! $this->keyLength($data['keys']['auth'], 16)) {
            throw ValidationException::withMessages(['endpoint' => 'Layanan push atau kunci perangkat tidak valid.']);
        }

        $device = $request->cookie('sikinerja_push_device') ?: Str::random(48);
        $deviceHash = hash('sha256', $device);
        $endpointHash = hash('sha256', $endpoint);

        DB::transaction(function () use ($user, $data, $endpoint, $endpointHash, $deviceHash) {
            $existing = WebPushSubscription::where('endpoint_hash', $endpointHash)->lockForUpdate()->first();
            if ($existing && $existing->user_id !== $user->id && $existing->device_hash !== $deviceHash) {
                throw ValidationException::withMessages(['endpoint' => 'Perangkat terhubung ke akun lain. Nonaktifkan langganan pada browser, lalu izinkan kembali.']);
            }

            if ($existing && ($existing->user_id !== $user->id || $existing->device_hash !== $deviceHash)) {
                $existing->delete();
                $existing = null;
            }

            WebPushSubscription::where('device_hash', $deviceHash)->where('endpoint_hash', '!=', $endpointHash)->delete();

            ($existing ?? new WebPushSubscription())->fill([
                'user_id' => $user->id,
                'device_hash' => $deviceHash,
                'endpoint_hash' => $endpointHash,
                'endpoint' => $endpoint,
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
            ])->save();

            if (! $user->web_push_enabled) {
                $user->forceFill(['web_push_enabled' => true])->save();
            }
        });

        Cookie::queue(cookie('sikinerja_push_device', $device, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'lax'));

        return response()->json(['registered' => true, 'enabled' => (bool) $user->web_push_enabled]);
    }

    public function preference(Request $request)
    {
        $user = $this->user($request);
        $enabled = $request->validate(['enabled' => ['required', 'boolean']])['enabled'];

        DB::transaction(function () use ($user, $enabled) {
            $user->forceFill(['web_push_enabled' => $enabled])->save();
            if (! $enabled) {
                WebPushDelivery::whereIn('subscription_id', WebPushSubscription::where('user_id', $user->id)->select('id'))
                    ->where('status', 'pending')->update(['status' => 'cancelled']);
            }
        });

        return response()->json(['enabled' => (bool) $user->web_push_enabled]);
    }

    public function unsubscribe(Request $request)
    {
        $user = $this->user($request);
        $deviceHash = $this->deviceHash($request);
        if ($deviceHash) {
            WebPushSubscription::where('user_id', $user->id)->where('device_hash', $deviceHash)->delete();
        }

        return response()->json(['registered' => false]);
    }

    public function test(Request $request)
    {
        $user = $this->user($request);
        $deviceHash = $this->deviceHash($request);
        $subscription = $deviceHash ? WebPushSubscription::where('user_id', $user->id)->where('device_hash', $deviceHash)->first() : null;
        abort_unless($subscription && $user->web_push_enabled, 422, 'Aktifkan notifikasi perangkat terlebih dahulu.');

        $eventKey = hash('sha256', 'test:'.$subscription->id.':'.now()->format('Y-m-d H:i'));
        DB::table('web_push_deliveries')->insertOrIgnore([
            'subscription_id' => $subscription->id,
            'event_key' => $eventKey,
            'kind' => 'test',
            'title' => 'Uji notifikasi SIKINERJA',
            'body' => 'Notifikasi perangkat berhasil diterima.',
            'url' => route(
                WebPushService::personalAttendanceEligible($user) ? WebPushService::attendanceRoute($user).'.index' : 'profile.index',
                [], false
            ),
            'available_at' => now(),
            'expires_at' => now()->addMinutes(5),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['queued' => true]);
    }

    public static function detachDevice(Request $request, bool $otherAccountsOnly = false): void
    {
        $device = $request->cookie('sikinerja_push_device');
        if (! $device || ! $request->user()) {
            return;
        }

        WebPushSubscription::where('device_hash', hash('sha256', $device))
            ->where('user_id', $otherAccountsOnly ? '!=' : '=', $request->user()->id)->delete();
    }

    private function user(Request $request)
    {
        abort_unless(WebPushService::eligible($request->user()), 403);
        abort_unless(WebPushService::configured(), 503, 'Web Push belum dikonfigurasi.');
        return $request->user();
    }

    private function deviceHash(Request $request): ?string
    {
        $device = $request->cookie('sikinerja_push_device');
        return $device ? hash('sha256', $device) : null;
    }

    private function keyLength(string $key, int $length): bool
    {
        $decoded = base64_decode(strtr($key, '-_', '+/'), true);
        return $decoded !== false && strlen($decoded) === $length;
    }
}
