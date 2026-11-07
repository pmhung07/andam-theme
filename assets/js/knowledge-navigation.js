(function () {
    'use strict';
    // Browser native bfcache/scroll restoration remains enabled.
    // Save a one-shot fallback for browser back/forward navigations.
    const prefix = 'andam_knowledge_scroll_v1:';
    const key = prefix + location.href.split('#')[0];
    function remember() {
        try { sessionStorage.setItem(key, String(Math.max(0, Math.round(window.scrollY)))); }
        catch (error) { /* Storage is optional. */ }
    }
    document.addEventListener('click', function (event) {
        const link = event.target.closest('a[href]');
        if (link && !link.hasAttribute('download') && (!link.target || link.target === '_self')) remember();
    });
    window.addEventListener('pagehide', remember);
    const nav = performance.getEntriesByType('navigation')[0];
    const isReturn = nav && nav.type === 'back_forward';
    window.addEventListener('pageshow', function (event) {
        if (!event.persisted && isReturn) {
            try {
                const y = Number(sessionStorage.getItem(key));
                if (Number.isFinite(y) && y > 0) {
                    // Native restoration is preferred; this repairs the position if lost.
                    requestAnimationFrame(function () {
                        requestAnimationFrame(function () {
                            if (Math.abs(window.scrollY - y) > 24) window.scrollTo(0, y);
                        });
                    });
                }
            } catch (error) { /* No action needed. */ }
        }
    });
})();
