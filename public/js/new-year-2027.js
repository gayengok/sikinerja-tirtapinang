(() => {
    'use strict';
    const popup = document.getElementById('ny27-popup');
    if (!popup || typeof popup.showModal !== 'function') return;
    const preview = popup.dataset.preview === '1';
    const login = popup.dataset.login === '1';
    const resumeAfter = 30 * 60 * 1000;
    const root = document.documentElement;
    let timer;
    let awaySince = null;
    let pending = false;

    // The server gates the season; recheck the WIB date for long-lived pages.
    function inSeason() {
        const wib = new Date(Date.now() + 7 * 60 * 60 * 1000).toISOString().slice(0, 10);
        return preview || (wib >= '2026-12-31' && wib <= '2027-01-10');
    }

    const close = () => { clearTimeout(timer); if (popup.open) popup.close(); };
    popup.querySelector('.ny27-close').addEventListener('click', close);
    popup.addEventListener('cancel', close);
    popup.addEventListener('close', () => clearTimeout(timer));

    function show() {
        if (!pending || root.classList.contains('sikinerja-splash-active') || document.visibilityState === 'hidden') return;
        pending = false;
        if (!inSeason() || popup.open) return;
        popup.showModal();
        timer = setTimeout(close, 5000);
    }

    const nav = window.performance && typeof window.performance.getEntriesByType === 'function'
        ? window.performance.getEntriesByType('navigation')[0] : null;
    const navType = nav ? nav.type : ({1:'reload', 2:'back_forward'}[window.performance?.navigation?.type] || 'navigate');
    let sameOrigin = false;
    try { sameOrigin = Boolean(document.referrer) && new URL(document.referrer).origin === window.location.origin; } catch (_) {}
    const fresh = navType !== 'reload' && navType !== 'back_forward';
    // Match the existing splash launch policy, independently of its timing.
    pending = preview || (fresh && (login || !sameOrigin));

    function away() {
        if (awaySince === null) awaySince = Date.now();
        close();
    }
    function resume() {
        if (document.visibilityState === 'hidden') return;
        if (awaySince !== null) {
            const elapsed = Date.now() - awaySince;
            awaySince = null;
            if (elapsed >= resumeAfter && inSeason()) pending = true;
        }
        show();
    }

    document.addEventListener('sikinerja:splash-ended', show);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') away();
        else resume();
    });
    window.addEventListener('blur', away);
    window.addEventListener('focus', resume);
    window.addEventListener('pagehide', () => {
        // Do not replay a short visit from a back/forward cache snapshot.
        pending = false;
        away();
    });
    window.addEventListener('pageshow', event => { if (event.persisted) resume(); });
    show();
})();
