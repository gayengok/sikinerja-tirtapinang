(function () {
    'use strict';
    const root = document.documentElement;
    const context = document.currentScript?.dataset || {};
    const authenticated = context.authenticated === '1';
    const authEvent = (authenticated && context.splashEvent === 'login')
        || (!authenticated && context.splashEvent === 'logout');
    const local = ['localhost', '127.0.0.1', '[::1]'].includes(location.hostname)
        || (location.hostname || '').endsWith('.test');
    const preview = local && new URLSearchParams(location.search || '').get('splash_preview') === '1';
    const navigation = window.performance && typeof performance.getEntriesByType === 'function'
        ? performance.getEntriesByType('navigation')[0] : null;
    const navigationType = navigation ? navigation.type : (
        window.performance && performance.navigation
            ? ({1: 'reload', 2: 'back_forward'}[performance.navigation.type] || 'navigate')
            : 'navigate'
    );

    // The server marks successful authentication transitions once. Otherwise
    // only an authenticated direct/cold launch gets the greeting.
    let sameOrigin = false;
    try {
        sameOrigin = Boolean(document.referrer) && new URL(document.referrer).origin === location.origin;
    } catch (_) {}
    const freshNavigation = navigationType !== 'reload' && navigationType !== 'back_forward';
    if (!preview && (!freshNavigation || (!authEvent && (!authenticated || sameOrigin)))) return;

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    root.classList.add('sikinerja-splash-active');
    if (preview) root.classList.add('sikinerja-splash-preview');
    let finishing = false;
    let safety;
    let minimum;
    let exit;

    function clear(notify = true) {
        clearTimeout(safety);
        clearTimeout(minimum);
        clearTimeout(exit);
        root.classList.remove('sikinerja-splash-active', 'sikinerja-splash-exit', 'sikinerja-splash-preview');
        finishing = true;
        if (notify) document.dispatchEvent(new Event('sikinerja:splash-ended'));
    }

    function dismiss() {
        if (finishing) return;
        finishing = true;
        clearTimeout(safety);
        clearTimeout(minimum);
        if (reduced) return clear();
        root.classList.add('sikinerja-splash-exit');
        exit = setTimeout(clear, 400);
    }

    function ready() {
        if (finishing) return;
        clearTimeout(safety);
        safety = setTimeout(dismiss, 4300);
        // Wait for the overlay to have had a paint opportunity. Measuring from the
        // head script alone could make fast fades invisible on desktop/slow CSS.
        const afterPaint = () => {
            if (!finishing) minimum = setTimeout(dismiss, 3400);
        };
        if (typeof window.requestAnimationFrame === 'function') {
            window.requestAnimationFrame(() => window.requestAnimationFrame(afterPaint));
        } else {
            afterPaint();
        }
    }

    safety = setTimeout(dismiss, 5000);
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', ready, { once: true });
    } else {
        ready();
    }
    // Do not store a splash overlay in a back/forward cache snapshot.
    window.addEventListener('pagehide', () => clear(false), { once: true });
    window.addEventListener('pageshow', event => { if (event.persisted) clear(false); });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') dismiss();
    });
})();
