@php
    $pushEligible = \App\Services\WebPushService::eligible(auth()->user());
    $pushConfigured = $pushEligible && \App\Services\WebPushService::configured();
@endphp



<section class="profile-options-card web-push-settings"
    data-configured="{{ $pushConfigured ? '1' : '0' }}"
    data-public-key="{{ $pushConfigured ? config('webpush.public_key') : '' }}"
    data-worker="{{ asset('sikinerja-sw.js') }}"
    data-csrf="{{ csrf_token() }}"
    data-status="{{ route('web-push.status', [], false) }}"
    data-subscribe="{{ route('web-push.subscribe', [], false) }}"
    data-unsubscribe="{{ route('web-push.unsubscribe', [], false) }}">
    <div class="web-push-heading">
        <span class="web-push-icon"><i class="fa-regular fa-bell" aria-hidden="true"></i></span>
        <div>
            <strong>Notifikasi &amp; Preferensi Presensi</strong>
            <p>Terima pemberitahuan langsung di perangkat Anda.</p>
        </div>
    </div>
    <div class="web-push-preference">
        <label for="webPushPreference">Notifikasi perangkat</label>
        <input type="checkbox" id="webPushPreference" class="web-push-switch" role="switch"
            aria-describedby="webPushMessage" disabled>
    </div>
    <p class="web-push-device-status" id="webPushMessage" role="status" aria-live="polite"
        @if ($pushConfigured) hidden @endif>
        {{ ! $pushEligible ? 'Hubungkan akun dengan data pegawai aktif untuk mendapatkan notifikasi.' : 'Notifikasi perangkat belum dikonfigurasi oleh admin.' }}
    </p>
    @if (\App\Services\WebPushService::personalAttendanceEligible(auth()->user()))
    <div class="web-push-preference" style="margin-top:12px">
        <label for="weatherPushLocation">Cuaca sesuai lokasi perangkat</label>
        <input type="checkbox" id="weatherPushLocation" class="web-push-switch" role="switch"
            data-account="{{ auth()->id() }}" data-url="{{ route('web-push.weather-location',[],false) }}" data-csrf="{{ csrf_token() }}">
    </div>
    <p class="web-push-device-status" id="weatherPushLocationHint">Opsional. Jika aktif, lokasi perkiraan saat dashboard dibuka digunakan maksimal dua jam untuk notifikasi cuaca. Jika tidak tersedia, cuaca kantor digunakan.</p>
    @endif
</section>
