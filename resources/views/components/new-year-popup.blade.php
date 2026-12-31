@php
    $newYearPreview = app()->environment('local') && request()->query('new_year_preview') === '1';
    $newYearDate = now('Asia/Jakarta')->format('Y-m-d');
    $newYearRole = in_array(auth()->user()?->role, ['pegawai', 'atasan', 'kepala_bagian'], true);
    $newYearLogin = session('sikinerja_splash') === 'login';
    $newYearSeason = $newYearDate >= '2026-12-31' && $newYearDate <= '2027-01-10';
@endphp
@if ($newYearRole && ($newYearPreview || $newYearSeason))
    <link rel="stylesheet" href="{{ asset('css/components/new-year-2027.css') }}?v=3">
    <script src="{{ asset('js/new-year-2027.js') }}?v=3" defer></script>
    <dialog id="ny27-popup" class="ny27-popup" aria-labelledby="ny27-title"
        data-preview="{{ $newYearPreview ? '1' : '0' }}" data-login="{{ $newYearLogin ? '1' : '0' }}">
        <button type="button" class="ny27-close" aria-label="Tutup ucapan Tahun Baru"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        <div class="ny27-logo">
            <img src="{{ asset('img/sikinerja-512.png') }}" alt="Logo PDAM Tirta Pinang">
            <span>PERUMDAM TIRTA PINANG</span>
        </div>
        <div class="ny27-art">
            <img src="{{ asset('img/happy-new-year-2027.webp') }}" alt="Happy New Year 2027" class="ny27-art-image">
            <div class="ny27-flow" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></div>
        </div>
        <h2 id="ny27-title">Selamat Tahun Baru 2027!</h2>
        <p>Semoga semangat baru terus mengalir, membawa kebaikan dan pelayanan terbaik untuk bersama.</p>
        <div class="ny27-timer" aria-hidden="true"><i></i></div>
    </dialog>
@endif
