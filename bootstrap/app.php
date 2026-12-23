<?php

use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->call([
            \App\Models\PeriodePenilaian::class,
            'finalizeExpired'
        ])
            ->dailyAt('00:05')
            ->name('finalize-expired-assessment-periods')
            ->withoutOverlapping();

        $schedule->command('web-push:dispatch --reminders-only')
            ->everyMinute()
            ->timezone('Asia/Jakarta')
            ->withoutOverlapping(15);

        $schedule->command('web-push:dispatch --deliver-only')
            ->everyTenSeconds()
            ->timezone('Asia/Jakarta')
            ->withoutOverlapping(15)
            ->runInBackground();

        $schedule->command('cuti:sinkronisasi')
            ->dailyAt('00:10')
            ->timezone('Asia/Jakarta')
            ->withoutOverlapping();
    })
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {})->create();