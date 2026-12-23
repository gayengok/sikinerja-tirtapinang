self.addEventListener('push', event => {
    let payload = {};
    try { payload = event.data ? event.data.json() : {}; } catch {}
    event.waitUntil(self.registration.showNotification(payload.title || 'SIKINERJA', {
        body: payload.body || 'Anda memiliki pemberitahuan SIKINERJA.',
        icon: '/img/sikinerja-192.png',
        tag: payload.tag || 'sikinerja',
        data: { url: payload.url || '/' },
    }));
});

self.addEventListener('notificationclick', event => {
    event.notification.close();
    event.waitUntil((async () => {
        let target;
        try {
            target = new URL(event.notification.data?.url || '/', self.location.origin);
        } catch {
            target = new URL('/', self.location.origin);
        }
        if (target.origin !== self.location.origin) target = new URL('/', self.location.origin);

        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        const same = windows.find(client => client.url === target.href);
        if (same) return same.focus();
        const existing = windows.find(client => new URL(client.url).origin === target.origin);
        if (existing && 'navigate' in existing) {
            const navigated = await existing.navigate(target.href);
            if (navigated) return navigated.focus();
        }
        return self.clients.openWindow(target.href);
    })());
});
