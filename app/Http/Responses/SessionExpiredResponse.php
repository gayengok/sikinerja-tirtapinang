<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class SessionExpiredResponse
{
    public static function handle(Response $response, Request $request): Response
    {
        if ($response->getStatusCode() !== 419) {
            return $response;
        }

        // Background requests (including push status and weather) must not
        // sign out a newer session just because another tab has a stale token.
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Sesi halaman kedaluwarsa. Muat ulang aplikasi sebelum mencoba lagi.',
            ], 419, ['Cache-Control' => 'no-store, private']);
        }

        $reset = $request->hasSession() && ! $request->isMethodSafe()
            && self::isSameOriginNavigation($request);

        if ($reset) {
            // End only this browser's authentication. Do not change the global
            // remember token or delete push subscriptions upon passive expiry.
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->view('errors.419', [
            'autoRedirect' => $reset,
            'loginUrl' => route('login', [], false),
        ], 419, ['Cache-Control' => 'no-store, private, max-age=0']);
    }

    private static function isSameOriginNavigation(Request $request): bool
    {
        $mode = $request->headers->get('Sec-Fetch-Mode');
        $site = $request->headers->get('Sec-Fetch-Site');

        if (($mode && $mode !== 'navigate') || ($site && $site !== 'same-origin')) {
            return false;
        }

        // A cross-origin forged POST must not become a forced-logout trigger.
        $confirmed = $site === 'same-origin';
        foreach (['Origin', 'Referer'] as $header) {
            $value = $request->headers->get($header);
            if (! $value) {
                continue;
            }
            $url = parse_url($value);
            if (! is_array($url) || ! isset($url['scheme'], $url['host'])
                || isset($url['user']) || isset($url['pass'])) {
                return false;
            }
            $origin = $url['scheme'].'://'.$url['host'].(isset($url['port']) ? ':'.$url['port'] : '');
            if (strtolower($origin) !== strtolower($request->getSchemeAndHttpHost())) {
                return false;
            }
            $confirmed = true;
        }

        return $confirmed;
    }
}
