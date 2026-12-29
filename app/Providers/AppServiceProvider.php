<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Notification failures are logged without blocking business transactions.
        $notify = function (string $method, $model): void {
            try {
                app(\App\Services\NotificationEventService::class)->{$method}($model);
            } catch (\Throwable $e) {
                report($e);
            }
        };
        \App\Models\PengajuanCuti::saved(fn ($model) => $notify('leave', $model));
        \App\Models\PersetujuanCuti::saved(fn ($model) => $notify('leaveDecision', $model));
        \App\Models\LaporanHarian::saved(fn ($model) => $notify('report', $model));
        \App\Models\HasilPenilaian::saved(fn ($model) => $notify('result', $model));
        View::composer('layouts.apps', function ($view) {
            $user = auth()->user();
            $pegawaiNotifications = collect();
            $pegawaiNotificationUnreadCount = 0;

            if ($user?->role === 'pegawai') {
                $pegawaiNotifications = $user->pegawaiNotifications()
                    ->latest()
                    ->limit(20)
                    ->get();

                $pegawaiNotificationUnreadCount = $user->pegawaiNotifications()
                    ->whereNull('dibaca_pada')
                    ->count();
            }

            $view->with(compact(
                'pegawaiNotifications',
                'pegawaiNotificationUnreadCount'
            ));
        });
    }
}
