<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f2f5f7">
    <meta name="robots" content="noindex">
    <title>{{ $moduleTitle }} · Pemeliharaan | SIKINERJA</title>
    <link rel="icon" href="{{ asset('img/logo.png') }}">
    <link rel="stylesheet" href="{{ asset('css/module-maintenance.css') }}?v={{ filemtime(public_path('css/module-maintenance.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/components/page-entrance.css') }}?v={{ filemtime(public_path('css/components/page-entrance.css')) }}">
    @include('components.pwa-splash-head')
</head>
<body class="mm-body">
    @include('components.pwa-splash')

    <main class="mm-main sikinerja-page-entrance">
        <section class="mm-card" aria-labelledby="maintenance-title">
            <div class="mm-art" aria-hidden="true">
                <div class="mm-window">
                    <div class="mm-window-top"><i></i><i></i><i></i><span></span></div>
                    <div class="mm-window-content">
                        <div class="mm-window-side"></div>
                        <div class="mm-window-lines"><i></i><i></i><i></i><i></i></div>
                    </div>
                    <div class="mm-window-bottom"><i></i><i></i><i></i></div>
                </div>
                <div class="mm-gear mm-gear-large"><span></span></div>
                <div class="mm-gear mm-gear-small"><span></span></div>

            </div>
            <div class="mm-copy">
                <div class="mm-status"><span></span> Pemeliharaan berlangsung</div>
                <p class="mm-module">{{ $moduleTitle }}</p>
                <h1 id="maintenance-title">Sedang dalam pemeliharaan</h1>
                <p>Fitur ini sementara tidak dapat digunakan. Silakan kembali lagi setelah pembaruan selesai.</p>
                <div class="mm-info"><span class="mm-info-icon" aria-hidden="true">✓</span><div><strong>Fitur lain tetap dapat diakses</strong><p>Anda masih bisa menggunakan presensi dan kembali ke beranda.</p></div></div>
                <div class="mm-actions">
                    <a href="{{ $dashboardUrl }}" class="mm-button mm-primary">Kembali ke Beranda <span aria-hidden="true">→</span></a>
                    <a href="{{ $previousUrl }}" class="mm-button mm-secondary"><span aria-hidden="true">←</span> Kembali ke Halaman Sebelumnya</a>
                </div>
                <a class="mm-attendance" href="{{ $attendanceUrl }}">Buka presensi saya →</a>
            </div>
        </section>
        <p class="mm-footer">Terima kasih atas pengertian Anda.</p>
    </main>
</body>
</html>
