<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ModuleMaintenance
{
    public static function moduleFor(?string $route): ?string
    {
        if (! config('module-maintenance.enabled') || ! $route) {
            return null;
        }

        foreach ([
            'Penilaian Atasan' => ['kepala_bagian.penilaian-atasan.*'],
            'Persetujuan Laporan' => ['kepala_bagian.laporan.*', 'atasan.laporan.*'],
            'Hasil Penilaian' => ['atasan.hasil-penilaian.*'],
            'Penilaian KPI' => ['atasan.penilaian-kpi.create', 'atasan.penilaian-kpi.edit', 'atasan.penilaian-kpi.store', 'atasan.penilaian-kpi.update'],
            'Laporan Harian' => [
                'atasan.laporan-harian.*',
                'kepala_bagian.laporan-harian.create', 'kepala_bagian.laporan-harian.store',
                'kepala_bagian.laporan-harian.edit', 'kepala_bagian.laporan-harian.update',
                'kepala_bagian.laporan-harian.destroy', 'kepala_bagian.laporan-harian.ajukan',
                'pegawai.laporan-harian.create', 'pegawai.laporan-harian.store',
                'pegawai.laporan-harian.edit', 'pegawai.laporan-harian.update',
                'pegawai.laporan-harian.destroy', 'pegawai.laporan-harian.ajukan',
            ],
        ] as $title => $patterns) {
            if (Str::is($patterns, $route)) {
                return $title;
            }
        }

        return null;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route()?->getName();
        $module = self::moduleFor($route);
        $role = $request->user()?->role;

        // Never replace authentication/authorization with a maintenance response.
        if (! $module || ! $role || ! str_starts_with($route, $role.'.')) {
            return $next($request);
        }

        $headers = ['Retry-After' => '300', 'Cache-Control' => 'private, no-store'];
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Fitur sedang dalam pemeliharaan.', 'module' => $module], 503, $headers);
        }

        $dashboardUrl = route($role.'.dashboard');
        $previousUrl = $this->previousPage($request, $dashboardUrl);

        return response()->view('maintenance.module', [
            'moduleTitle' => $module,
            'dashboardUrl' => $dashboardUrl,
            'attendanceUrl' => route($role === 'pegawai' ? 'pegawai.absensi.index' : $role.'.absensi-saya.index'),
            'previousUrl' => $previousUrl,
        ], 503, $headers);
    }

    private function previousPage(Request $request, string $fallback): string
    {
        // Return using a GET link, never retry a write or follow an external referrer.
        $previous = $request->headers->get('referer');
        $parts = $previous ? parse_url($previous) : false;

        if (! $parts || ! isset($parts['scheme'], $parts['host'], $parts['path'])
            || isset($parts['user']) || isset($parts['pass'])) {
            return $fallback;
        }

        $origin = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (strtolower($origin) !== strtolower($request->getSchemeAndHttpHost())
            || $parts['path'] === $request->getPathInfo()) {
            return $fallback;
        }

        return $previous;
    }
}
