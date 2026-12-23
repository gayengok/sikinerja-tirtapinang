@php
    $pushEligible = \App\Services\WebPushService::eligible(auth()->user());
    $pushConfigured = $pushEligible && \App\Services\WebPushService::configured();
    $pushRole = auth()->user()->role;
@endphp

@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/components/web-push-settings.css') }}?v={{ filemtime(public_path('css/components/web-push-settings.css')) }}">
    @endpush
    @push('scripts')
        <script src="{{ asset('js/web-push-settings.js') }}?v={{ filemtime(public_path('js/web-push-settings.js')) }}" defer></script>
    @endpush
@endonce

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
            <p>{{ match ($pushRole) {
                'atasan', 'kepala_bagian' => 'Pengingat presensi pribadi dan verifikasi absensi bawahan.',
                'direktur' => 'Pengingat verifikasi absensi Kepala Bagian.',
                'master' => 'Pengaturan pemberitahuan SIKINERJA untuk perangkat ini.',
                default => 'Pengingat jadwal dan hasil verifikasi absensi langsung ke HP.',
            } }}</p>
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
