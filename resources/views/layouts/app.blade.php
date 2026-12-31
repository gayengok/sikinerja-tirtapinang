<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0875ad">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    @include('components.pwa-splash-head')

    <title>@yield('title', 'Dashboard') - {{ config('app.name', 'SIKINERJA') }}</title>

    <link rel="icon" type="image/png" href="{{ asset('img/logo.png') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/sikinerja-192.png') }}">
    <link rel="stylesheet" href="{{ asset('css/pwa-install.css') }}">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link
        href="{{ asset('css/sikinerja.css') }}?v={{ file_exists(public_path('css/sikinerja.css')) ? md5_file(public_path('css/sikinerja.css')) : now()->timestamp }}"
        rel="stylesheet">

    <link
        href="{{ asset('css/components/notification-modal.css') }}?v={{ file_exists(public_path('css/components/notification-modal.css')) ? filemtime(public_path('css/components/notification-modal.css')) : now()->timestamp }}"
        rel="stylesheet">

    <link
        href="{{ asset('css/components/navbar-capsule.css') }}?v={{ file_exists(public_path('css/components/navbar-capsule.css')) ? md5_file(public_path('css/components/navbar-capsule.css')) : now()->timestamp }}"
        rel="stylesheet">

    <link
        href="{{ asset('css/components/bottom-nav-glass.css') }}?v={{ file_exists(public_path('css/components/bottom-nav-glass.css')) ? filemtime(public_path('css/components/bottom-nav-glass.css')) : now()->timestamp }}"
        rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/components/web-push-settings.css') }}?v={{ filemtime(public_path('css/components/web-push-settings.css')) }}">
    @stack('styles')

    <link
        href="{{ asset('css/master/pegawai-form-show-responsive.css') }}?v={{ file_exists(public_path('css/master/pegawai-form-show-responsive.css')) ? filemtime(public_path('css/master/pegawai-form-show-responsive.css')) : now()->timestamp }}"
        rel="stylesheet">

    <link
        href="{{ asset('css/master/periode-penilaian.css') }}?v={{ file_exists(public_path('css/master/periode-penilaian.css')) ? filemtime(public_path('css/master/periode-penilaian.css')) : now()->timestamp }}"
        rel="stylesheet">

    <link
        href="{{ asset('css/master/master-kpi.css') }}?v={{ file_exists(public_path('css/master/master-kpi.css')) ? filemtime(public_path('css/master/master-kpi.css')) : now()->timestamp }}"
        rel="stylesheet">

    <link
        rel="stylesheet">

    <link
        href="{{ asset('css/master/template-laporan.css') }}?v={{ file_exists(public_path('css/master/template-laporan.css')) ? filemtime(public_path('css/master/template-laporan.css')) : now()->timestamp }}"
        rel="stylesheet">

    <link
        href="{{ asset('css/master/jam-kerja.css') }}?v={{ file_exists(public_path('css/master/jam-kerja.css')) ? filemtime(public_path('css/master/jam-kerja.css')) : now()->timestamp }}"
        rel="stylesheet">

    <link
        href="{{ asset('css/master/jenis-potongan.css') }}?v={{ file_exists(public_path('css/master/jenis-potongan.css')) ? filemtime(public_path('css/master/jenis-potongan.css')) : now()->timestamp }}"
        rel="stylesheet">

    <link
        href="{{ asset('css/master/jenis-potongan-form.css') }}?v={{ file_exists(public_path('css/master/jenis-potongan-form.css')) ? filemtime(public_path('css/master/jenis-potongan-form.css')) : now()->timestamp }}"
        rel="stylesheet">

    <link
        href="{{ asset('css/master/navbar-admin.css') }}?v={{ file_exists(public_path('css/master/navbar-admin.css')) ? filemtime(public_path('css/master/navbar-admin.css')) : now()->timestamp }}"
        rel="stylesheet">

    @if (auth()->user()?->role === 'master')
        <link
            href="{{ asset('css/admin-desktop-layout.css') }}?v={{ file_exists(public_path('css/admin-desktop-layout.css')) ? md5_file(public_path('css/admin-desktop-layout.css')) : now()->timestamp }}"
            rel="stylesheet">
    @endif
    <link rel="stylesheet" href="{{ asset('css/components/page-entrance.css') }}?v={{ filemtime(public_path('css/components/page-entrance.css')) }}">
</head>

<body data-role="{{ auth()->user()->role ?? 'guest' }}"
    class="mobile-only-mode role-{{ auth()->user()->role ?? 'guest' }} {{ in_array(auth()->user()?->role, ['kepala_bagian', 'direktur'], true) ? 'role-atasan' : '' }} {{ request()->routeIs('atasan.absensi.*', 'atasan.absensi-saya.*', 'kepala_bagian.absensi.*') ? 'desktop-atasan-attendance' : '' }}">
    @include('components.pwa-splash')
    @include('components.new-year-popup')


    <script>
        (function() {
            try {
                const body = document.body;
                const role = body.dataset.role || 'guest';
                const isMobile = window.matchMedia('(max-width: 767.98px)').matches;
                const key = 'sikinerja-sidebar-state:' + role;
                const state = localStorage.getItem(key);

                if (!isMobile && state === 'collapsed') {
                    body.classList.add('sidebar-collapsed');
                    body.classList.add('sikinerja-nav-collapsed');
                }
            } catch (error) {
                console.warn('Status sidebar tidak dapat dipulihkan.');
            }
        })();
    </script>

    <div class="mobile-app-shell">

        @include('components.navbar')

        <main class="main-content sikinerja-page-entrance" id="mainContent">

            @include('components.alerts')

            @yield('content')

            @include('components.footer')

        </main>

        @include('components.bottom-nav')

    </div>

    @include('components.sidebar')

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    @include('components.notification-modal')
    @include('components.pwa-install')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script
        src="{{ asset('js/sikinerja.js') }}?v={{ file_exists(public_path('js/sikinerja.js')) ? filemtime(public_path('js/sikinerja.js')) : '1' }}">
    </script>

    @if (auth()->user()?->role === 'master' && file_exists(public_path('js/admin-navbar-fixed.js')))
        <script src="{{ asset('js/admin-navbar-fixed.js') }}?v={{ filemtime(public_path('js/admin-navbar-fixed.js')) }}">
        </script>
    @endif

    <script
        src="{{ asset('js/components/notification-modal.js') }}?v={{ file_exists(public_path('js/components/notification-modal.js')) ? filemtime(public_path('js/components/notification-modal.js')) : '1' }}">
    </script>
    <script src="{{ asset('js/pwa-install.js') }}?v={{ filemtime(public_path('js/pwa-install.js')) }}" defer></script>

    @include('components.web-push-prompt')
    <script src="{{ asset('js/web-push-settings.js') }}?v={{ filemtime(public_path('js/web-push-settings.js')) }}" defer></script>
    @stack('scripts')

</body>

</html>
