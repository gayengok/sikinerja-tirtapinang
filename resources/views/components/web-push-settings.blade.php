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
</section>
