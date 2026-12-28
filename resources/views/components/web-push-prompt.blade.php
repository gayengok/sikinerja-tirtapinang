@auth
    @if (\App\Services\WebPushService::eligible(auth()->user()) && \App\Services\WebPushService::configured())
        <dialog class="web-push-prompt" id="webPushPrompt"
            aria-labelledby="webPushPromptTitle" aria-describedby="webPushPromptDescription"
            data-configured="1"
            data-prompt-token="{{ hash_hmac('sha256', session()->getId(), (string) config('app.key')) }}"
            data-public-key="{{ config('webpush.public_key') }}"
            data-worker="{{ asset('sikinerja-sw.js') }}"
            data-csrf="{{ csrf_token() }}"
            data-status="{{ route('web-push.status', [], false) }}"
            data-subscribe="{{ route('web-push.subscribe', [], false) }}"
            data-unsubscribe="{{ route('web-push.unsubscribe', [], false) }}">
            <div class="web-push-prompt-icon" aria-hidden="true">
                <i class="fa-regular fa-bell"></i>
            </div>
            <h2 id="webPushPromptTitle">Aktifkan Notifikasi</h2>
            <p id="webPushPromptDescription">Aktifkan pengingat absensi, informasi persetujuan, cuaca dan motivasi harian di perangkatmu.</p>
            <p class="web-push-prompt-status" data-push-feedback role="status" aria-live="polite" hidden></p>
            <div class="web-push-prompt-actions">
                <button type="button" class="web-push-prompt-primary" data-push-allow>Izinkan Notifikasi</button>
                <button type="button" class="web-push-prompt-secondary" data-push-later hidden>Mengerti</button>
            </div>
        </dialog>
    @endif
@endauth
