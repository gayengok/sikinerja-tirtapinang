(() => {
    const root = document.querySelector('.web-push-settings');
    if (!root || root.dataset.configured !== '1') return;

    const toggle = root.querySelector('#webPushPreference');
    const message = root.querySelector('.web-push-device-status');
    let registration;
    let active = false;
    let serverRegistered = false;
    let busy = false;
    let checked = false;

    const supported = window.isSecureContext && 'serviceWorker' in navigator
        && 'PushManager' in window && 'Notification' in window;

    function display(text = '') {
        toggle.checked = active;
        toggle.disabled = busy || !registration || !checked;
        toggle.setAttribute('aria-busy', busy ? 'true' : 'false');
        message.hidden = !text;
        message.textContent = text;
    }

    async function request(path, method = 'POST', body = {}) {
        const response = await fetch(root.dataset[path], {
            method,
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': root.dataset.csrf,
            },
            body: JSON.stringify(body),
        });
        if (!response.ok) {
            const data = await response.json().catch(() => ({}));
            const text = response.status === 429 ? 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.'
                : Object.values(data.errors || {}).flat()[0] || data.message || 'Permintaan belum berhasil. Coba lagi.';
            throw new Error(text);
        }
        return response.json();
    }

    function publicKey() {
        const key = root.dataset.publicKey;
        const padded = key + '='.repeat((4 - key.length % 4) % 4);
        return Uint8Array.from(atob(padded.replace(/-/g, '+').replace(/_/g, '/')), c => c.charCodeAt(0));
    }

    async function refresh() {
        if (!supported) {
            display('Gunakan HTTPS dan browser yang mendukung Web Push. Di iPhone, buka SIKINERJA dari Layar Utama.');
            return;
        }
        busy = true;
        display();
        try {
            await navigator.serviceWorker.register(root.dataset.worker, { scope: '/' });
            registration = await Promise.race([
                navigator.serviceWorker.ready,
                new Promise((_, reject) => setTimeout(() => reject(new Error('Service worker belum siap. Muat ulang halaman.')), 12000)),
            ]);
            const subscription = await registration.pushManager.getSubscription();
            const data = await request('status', 'POST', { endpoint: subscription?.endpoint || null });
            serverRegistered = !!data.registered;
            active = !!(data.enabled && serverRegistered && Notification.permission === 'granted');
            checked = true;
            busy = false;
            display(Notification.permission === 'denied' ? 'Izin notifikasi diblokir. Aktifkan kembali melalui pengaturan browser atau HP.' : '');
        } catch (error) {
            busy = false;
            display(error.message || 'Pengaturan perangkat belum dapat diperiksa. Muat ulang halaman.');
        }
    }

    toggle.addEventListener('change', async () => {
        if (busy || !registration || !checked) return;
        const turnOn = toggle.checked;
        busy = true;
        display();
        let feedback = '';

        try {
            if (!turnOn) {
                await request('unsubscribe', 'DELETE');
                serverRegistered = false;
                active = false;
                const subscription = await registration.pushManager.getSubscription();
                if (subscription) await subscription.unsubscribe().catch(() => {});
            } else {
                const permission = Notification.permission === 'granted'
                    ? 'granted' : await Notification.requestPermission();
                if (permission !== 'granted') {
                    feedback = permission === 'denied'
                        ? 'Izin notifikasi diblokir. Aktifkan kembali melalui pengaturan browser atau HP.'
                        : 'Izinkan notifikasi untuk mengaktifkan switch pada perangkat ini.';
                } else {
                    let subscription = await registration.pushManager.getSubscription();
                    const key = publicKey();
                    if (subscription) {
                        const existing = new Uint8Array(subscription.options.applicationServerKey || []);
                        if (existing.length && (existing.length !== key.length || existing.some((byte, i) => byte !== key[i]))) {
                            await subscription.unsubscribe();
                            subscription = null;
                            serverRegistered = false;
                        }
                    }
                    const created = !subscription;
                    subscription ||= await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key });
                    try {
                        const data = await request('subscribe', 'POST', subscription.toJSON());
                        serverRegistered = !!data.registered;
                        active = !!(data.registered && data.enabled);
                    } catch (error) {
                        if (created || !serverRegistered) await subscription.unsubscribe().catch(() => {});
                        throw error;
                    }
                }
            }
        } catch (error) {
            feedback = error.message || 'Pengaturan notifikasi belum berhasil.';
        } finally {
            busy = false;
            display(feedback);
        }
    });

    refresh();
})();
