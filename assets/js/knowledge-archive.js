(function () {
    'use strict';
    function boot() {
        const form = document.getElementById('ad-knowledge-search-form');
        const search = document.getElementById('ad-knowledge-search');
        const results = document.getElementById('ad-knowledge-results');
        const topics = document.querySelector('.ad-knowledge-topics');
        if (!form || !search || !results || !window.AndamKnowledgeArchive) return;
        let topicId = new URL(location.href).searchParams.get('ad_topic') || '';
        let controller = null;
        let timer = null;
        let seq = 0;
        function updateSelectedTopic() {
            if (!topics) return;
            topics.querySelectorAll('[data-topic]').forEach(function (node) {
                if (node.dataset.topic === (topicId || '0')) node.setAttribute('aria-current', 'true');
                else node.removeAttribute('aria-current');
            });
        }
        function urlFor(page) {
            const url = new URL(location.href);
            url.searchParams.delete('ad_knowledge_search');
            url.searchParams.delete('ad_topic');
            url.searchParams.delete('ad_kpage');
            if (search.value.trim()) url.searchParams.set('ad_knowledge_search', search.value.trim());
            if (topicId && topicId !== '0') url.searchParams.set('ad_topic', topicId);
            if (page > 1) url.searchParams.set('ad_kpage', String(page));
            return url;
        }
        async function update(page, pushHistory) {
            page = page || 1;
            if (controller) controller.abort();
            const mine = new AbortController();
            controller = mine;
            const id = ++seq;
            results.setAttribute('aria-busy', 'true');
            const url = urlFor(page);
            if (pushHistory) history.pushState({}, '', url.toString());
            const body = new URLSearchParams({
                action: 'andam_knowledge_archive', nonce: AndamKnowledgeArchive.nonce,
                ad_knowledge_search: search.value.trim(), ad_topic: topicId, ad_kpage: String(page)
            });
            try {
                const response = await fetch(AndamKnowledgeArchive.ajaxUrl, {
                    method: 'POST', credentials: 'same-origin',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'},
                    body: body.toString(), signal: mine.signal
                });
                if (!response.ok) throw new Error('HTTP ' + response.status);
                const data = await response.json();
                if (!data.success || !data.data || typeof data.data.html !== 'string') throw new Error('Invalid response');
                if (id === seq) results.innerHTML = data.data.html;
            } catch (error) {
                if (error.name !== 'AbortError' && id === seq) {
                    results.innerHTML = '<p class="ad-knowledge-empty">Không thể tải Kiến thức. Ba mẹ hãy tải lại trang để thử lại.</p>';
                }
            } finally {
                if (id === seq) results.setAttribute('aria-busy', 'false');
            }
        }
        search.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () { update(1, true); }, 300);
        });
        form.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(timer); update(1, true); });
        if (topics) topics.addEventListener('click', function (e) {
            const a = e.target.closest('a[data-topic]');
            if (!a) return;
            e.preventDefault();
            topicId = a.dataset.topic === '0' ? '' : a.dataset.topic;
            updateSelectedTopic();
            update(1, true);
        });
        results.addEventListener('click', function (e) {
            const a = e.target.closest('a[data-page]');
            if (!a) return;
            e.preventDefault();
            update(Number(a.dataset.page) || 1, true);
            document.getElementById('ad-knowledge-heading')?.scrollIntoView({behavior: 'smooth'});
        });
        window.addEventListener('popstate', function () {
            const params = new URL(location.href).searchParams;
            search.value = params.get('ad_knowledge_search') || '';
            topicId = params.get('ad_topic') || '';
            updateSelectedTopic();
            update(Number(params.get('ad_kpage')) || 1, false);
        });
        updateSelectedTopic();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
    else boot();
})();
