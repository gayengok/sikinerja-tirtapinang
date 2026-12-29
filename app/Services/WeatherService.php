<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class WeatherService
{
    public function card(?string $office, string $greeting, ?array $locationOverride = null): array
    {
        $period = match ($greeting) {
            'Selamat pagi' => 'morning',
            'Selamat siang' => 'day',
            'Selamat sore' => 'evening',
            default => 'night',
        };
        $officeConfig = $locationOverride ?? config('weather.offices.'.($office ?? ''));
        $fallback = [
            'period' => $period,
            'condition' => 'unknown',
            'temperature' => null,
            'label' => 'Cuaca belum tersedia',
            'location' => $officeConfig['name'] ?? 'Lokasi kantor belum ditentukan',
            'message' => match ($period) {
                'morning' => 'Awali hari dengan semangat dan energi positif.',
                'day' => 'Tetap semangat dan jaga kesehatan di tengah aktivitas Anda.',
                'evening' => 'Setiap usaha hari ini membawa Anda selangkah lebih maju.',
                default => 'Terima kasih atas dedikasi Anda hari ini.',
            },
        ];

        if (!config('weather.enabled') || !$officeConfig) {
            return $fallback;
        }

        try {
            $lat = $officeConfig['latitude'];
            $lon = $officeConfig['longitude'];
            $location = $officeConfig['name'];
            $key = 'dashboard-weather:v2:'.round($lat, 3).':'.round($lon, 3);
            $current = Cache::remember($key, now()->addMinutes(15), function () use ($lat, $lon) {
                $params = ['latitude' => $lat, 'longitude' => $lon, 'current' => 'temperature_2m,weather_code,is_day', 'timezone' => 'Asia/Jakarta'];
                if (config('weather.api_key')) {
                    $params['apikey'] = config('weather.api_key');
                }
                $data = Http::connectTimeout(1)->timeout(2)->get(config('weather.endpoint'), $params)->throw()->json('current');
                if (!is_array($data) || !is_numeric($data['temperature_2m'] ?? null) || !is_numeric($data['weather_code'] ?? null)) {
                    throw new \RuntimeException('Data cuaca tidak lengkap.');
                }
                return $data;
            });
            $code = (int) $current['weather_code'];
            [$condition, $label] = match (true) {
                $code === 0 => ['clear', 'Cerah'],
                in_array($code, [1, 2], true) => ['cloud', 'Cerah berawan'],
                $code === 3 => ['cloud', 'Mendung'],
                in_array($code, [45, 48], true) => ['fog', 'Berkabut'],
                in_array($code, [51, 53, 55, 56, 57], true) => ['rain', 'Gerimis'],
                in_array($code, [61, 66, 80], true) => ['rain', 'Hujan ringan'],
                in_array($code, [63, 65, 67, 81, 82], true) => ['heavy-rain', 'Hujan deras'],
                in_array($code, [95, 96, 99], true) => ['storm', 'Hujan petir'],
                default => ['unknown', 'Cuaca lainnya'],
            };
            return array_replace($fallback, [
                'condition' => $condition,
                'temperature' => (int) round($current['temperature_2m']),
                'label' => $label,
                'location' => $location,
                'message' => match ($condition) {
                    'clear' => $period === 'night' ? 'Semoga malam yang tenang membawa semangat baru untuk esok hari.' : 'Tetap semangat menikmati cerahnya hari ini.',
                    'cloud' => 'Langit boleh berawan, tetapi semangat Anda tetap bersinar.',
                    'rain', 'heavy-rain' => 'Meski hujan menyapa, tetap semangat dan jaga kesehatan Anda.',
                    'storm', 'fog' => 'Tetap semangat dan utamakan keselamatan dalam beraktivitas.',
                    default => $fallback['message'],
                },
            ]);
        } catch (\Throwable $e) {
            return $fallback;
        }
    }
}
