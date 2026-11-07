(function () {
    'use strict';
    function boot() {
        const form = document.getElementById('ad-knowledge-search-form');
        const search = document.getElementById('ad-knowledge-search');
        const results = document.getElementById('ad-knowledge-results');
        if (!form || !search || !results || !window.AndamKnowledgeArchive) return;
        let timer = null;
        let controller = null;
        let sequence = 0;
        function currentUrl(page) {
            const url = new URL(window.location.href);
            url.searchParams.delete('ad_topic');
            url.searchParams.delete('ad_knowledge_search');
            url.searchParams.delete('ad_kpage');
            const keyword = search.value.trim();
            if (keyword) url.searchParams.set('ad_knowledge_search', keyword);
            if (page > 1) url.searchParams.set('ad_kpage', String(page));
            return url;
        }
        async function update(page, pushHistory) {
            page = Math.max(1, page || 1);
            if (controller) controller.abort();
            const mine = new AbortController();
            controller = mine;
            const id = ++sequence;
            const url = currentUrl(page);
            if (pushHistory) history.pushState({}, '', url.toString());
            results.setAttribute('aria-busy', 'true');
            const body = new URLSearchParams({
                action: 'andam_knowledge_archive',
                nonce: AndamKnowledgeArchive.nonce,
                ad_knowledge_search: search.value.trim(),
                ad_kpage: String(page)
            });
            try {
                const response = await fetch(AndamKnowledgeArchive.ajaxUrl, {
                    method: 'POST', credentials: 'same-origin',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'},
                    body: body.toString(), signal: mine.signal
                });
                if (!response.ok) throw new Error('HTTP ' + response.status);
                const payload = await response.json();
                if (!payload.success || !payload.data || typeof payload.data.html !== 'string') {
                    throw new Error('Invalid response');
                }
                if (id === sequence) results.innerHTML = payload.data.html;
            } catch (error) {
                if (error.name !== 'AbortError' && id === sequence) {
                    results.innerHTML = '<p class="ad-knowledge-empty">Không thể tải Kiến thức. Ba mẹ hãy tải lại trang để thử lại.</p>';
                }
            } finally {
                if (id === sequence) results.setAttribute('aria-busy', 'false');
            }
        }
        search.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () { update(1, true); }, 300);
        });
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            clearTimeout(timer);
            update(1, true);
        });
        results.addEventListener('click', function (event) {
            const link = event.target.closest('a[data-page]');
            if (!link) return;
            event.preventDefault();
            update(Number(link.dataset.page) || 1, true);
            results.scrollIntoView({behavior: 'auto', block: 'start'});
        });
        window.addEventListener('popstate', function () {
            const params = new URL(window.location.href).searchParams;
            search.value = params.get('ad_knowledge_search') || '';
            update(Number(params.get('ad_kpage')) || 1, false);
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
    else boot();
})();
