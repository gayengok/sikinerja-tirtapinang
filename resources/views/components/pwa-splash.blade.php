<div id="sikinerjaAppSplash" class="sikinerja-app-splash" hidden aria-hidden="true">
    <div class="sikinerja-splash-inner">
        <div class="sikinerja-splash-logo">
            <span class="sikinerja-splash-orbit"></span>
            <div class="sikinerja-splash-mark">
                <img src="{{ asset('img/sikinerja-512.png') }}" width="152" height="152" alt="">
            </div>
        </div>
        <strong>SIKINERJA</strong>
        <span class="sikinerja-splash-brand">PDAM TIRTA PINANG</span>
        <span class="sikinerja-splash-greeting">{{ session('sikinerja_splash') === 'logout' ? 'Sampai jumpa kembali!' : 'Selamat datang di SIKINERJA' }}</span>
        <div class="sikinerja-splash-progress"><i></i></div>
    </div>
</div>
