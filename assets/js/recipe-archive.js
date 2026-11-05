(function () {
    'use strict';
    const STORAGE_KEY = 'andam_recipe_filters_v1';
    const form = document.getElementById('ad-ra-form');
    const results = document.getElementById('ad-ra-results');
    if (!form || !results || !window.AndamRecipeArchive) return;

    const api = window.AndamRecipeArchive;
    const panels = Array.from(form.querySelectorAll('.ad-ra-dropdown'));
    let openPanel = null;
    let snapshot = null;
    let controller = null;
    let activeRequest = 0;

    const inputs = (name) => Array.from(form.querySelectorAll('input[name="' + name + '"]'));
    const ages = () => inputs('ad_age');

    function readState() {
        const params = new URLSearchParams();
        const age = ages().find((input) => input.checked);
        if (age) params.set('ad_age', age.value);
        ['ad_meal[]', 'ad_texture[]', 'ad_ingredients[]'].forEach((name) => {
            inputs(name).forEach((input) => {
                if (input.checked) params.append(name, input.value);
            });
        });
        return params;
    }

    function setFromParams(params) {
        const age = params.get('ad_age');
        ages().forEach((input) => { input.checked = input.value === age; });
        ['ad_meal[]', 'ad_texture[]', 'ad_ingredients[]'].forEach((name) => {
            const legacyName = name.slice(0, -2);
            const selected = new Set([...params.getAll(name), ...params.getAll(legacyName)]);
            inputs(name).forEach((input) => { input.checked = selected.has(input.value); });
        });
        updateCounts();
    }

    function canonicalUrl(params, page = 1) {
        const url = new URL(api.archiveUrl, window.location.origin);
        params.forEach((value, key) => url.searchParams.append(key, value));
        if (page > 1) url.searchParams.set('ad_page', String(page));
        return url;
    }

    function persist(params) {
        try { sessionStorage.setItem(STORAGE_KEY, params.toString()); } catch (_) {}
    }

    function updateCounts() {
        panels.forEach((panel) => {
            const count = panel.querySelectorAll('input[type="checkbox"]:checked').length;
            const badge = panel.querySelector('.ad-ra-trigger-count');
            if (badge) { badge.textContent = String(count); badge.hidden = count === 0; }
        });
    }

    function hidePanel(panel) {
        panel.querySelector('.ad-ra-dropdown-panel').hidden = true;
        panel.querySelector('.ad-ra-dropdown-trigger').setAttribute('aria-expanded', 'false');
        panel.classList.remove('is-open');
    }

    function cancelPanel() {
        if (!openPanel) return;
        if (snapshot) {
            openPanel.querySelectorAll('input[type="checkbox"]').forEach((input) => {
                input.checked = snapshot.has(input.value);
            });
        }
        hidePanel(openPanel);
        openPanel = null;
        snapshot = null;
        updateCounts();
    }

    function openDropdown(panel) {
        if (openPanel === panel) { cancelPanel(); return; }
        cancelPanel();
        openPanel = panel;
        snapshot = new Set(Array.from(panel.querySelectorAll('input[type="checkbox"]:checked'), (input) => input.value));
        panel.querySelector('.ad-ra-dropdown-panel').hidden = false;
        panel.querySelector('.ad-ra-dropdown-trigger').setAttribute('aria-expanded', 'true');
        panel.classList.add('is-open');
    }

    async function updateResults(params = readState(), page = 1, historyMode = 'push') {
        persist(params);
        if (controller) controller.abort();
        controller = new AbortController();
        const requestId = ++activeRequest;
        results.setAttribute('aria-busy', 'true');
        const body = new URLSearchParams(params);
        body.set('action', 'andam_recipe_archive');
        body.set('nonce', api.nonce);
        body.set('page_number', String(page));
        try {
            const response = await fetch(api.ajaxUrl, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                body: body.toString(), signal: controller.signal,
            });
            if (!response.ok) throw new Error('HTTP ' + response.status);
            const payload = await response.json();
            if (!payload.success || !payload.data || typeof payload.data.html !== 'string') throw new Error('Dữ liệu không hợp lệ');
            if (requestId !== activeRequest) return;
            results.innerHTML = payload.data.html;
            const url = canonicalUrl(params, page);
            if (historyMode === 'push') history.pushState({ andamRecipeArchive: true }, '', url);
            else if (historyMode === 'replace') history.replaceState({ andamRecipeArchive: true }, '', url);
        } catch (error) {
            if (error.name === 'AbortError' || requestId !== activeRequest) return;
            // Preserve existing results; offer real server GET fallback.
            const notice = document.createElement('p');
            notice.className = 'ad-ra-error';
            notice.textContent = 'Không tải được kết quả. Bạn có thể tải lại trang để thử lại.';
            const oldNotice = results.querySelector('.ad-ra-error');
            if (oldNotice) oldNotice.remove();
            results.prepend(notice);
        } finally {
            if (requestId === activeRequest) results.setAttribute('aria-busy', 'false');
        }
    }

    panels.forEach((panel) => {
        panel.querySelector('.ad-ra-dropdown-trigger').addEventListener('click', () => openDropdown(panel));
        panel.querySelector('.ad-ra-panel-cancel').addEventListener('click', cancelPanel);
        panel.querySelector('.ad-ra-panel-done').addEventListener('click', () => {
            hidePanel(panel);
            openPanel = null;
            snapshot = null;
            updateCounts();
            updateResults();
        });
    });

    form.addEventListener('change', (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement)) return;
        if (input.name === 'ad_age') {
            if (input.checked) ages().forEach((other) => { if (other !== input) other.checked = false; });
            cancelPanel();
            updateResults();
        } else if (input.name === 'ad_meal[]') {
            cancelPanel();
            updateResults();
        } else if (openPanel) {
            // Changes inside dropdown are only committed by 'Xong'.
            updateCounts();
        }
    });

    form.addEventListener('submit', (event) => { event.preventDefault(); cancelPanel(); updateResults(); });
    document.addEventListener('pointerdown', (event) => {
        if (openPanel && !openPanel.contains(event.target)) cancelPanel();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && openPanel) {
            const button = openPanel.querySelector('.ad-ra-dropdown-trigger');
            cancelPanel();
            button.focus();
        }
    });

    results.addEventListener('click', (event) => {
        const chip = event.target.closest('[data-remove-kind]');
        if (chip) {
            const kind = chip.dataset.removeKind;
            const id = chip.dataset.removeId;
            const name = kind === 'ingredients' ? 'ad_ingredients[]' : kind === 'meal' ? 'ad_meal[]' : kind === 'texture' ? 'ad_texture[]' : 'ad_age';
            inputs(name).forEach((input) => { if (input.value === id) input.checked = false; });
            cancelPanel();
            updateCounts();
            updateResults();
            return;
        }
        const link = event.target.closest('.ad-ra-pagination a');
        if (!link) return;
        const target = new URL(link.href);
        const match = target.pathname.match(/\/page\/(\d+)\/?$/);
        const page = Number(target.searchParams.get('ad_page') || (match && match[1]) || 1);
        event.preventDefault();
        updateResults(readState(), page);
        results.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    const reset = form.querySelector('.ad-ra-clear-all');
    if (reset) reset.addEventListener('click', (event) => {
        event.preventDefault();
        cancelPanel();
        form.querySelectorAll('input[type="checkbox"]').forEach((input) => { input.checked = false; });
        updateCounts();
        updateResults();
    });

    window.addEventListener('popstate', () => {
        cancelPanel();
        const params = new URLSearchParams(window.location.search);
        setFromParams(params);
        const page = Number(params.get('ad_page') || (window.location.pathname.match(/\/page\/(\d+)\/?$/) || [])[1] || 1);
        updateResults(readState(), page, 'none');
    });

    // URL is authoritative; restore session only if no filter parameters were provided.
    const urlParams = new URLSearchParams(window.location.search);
    const specified = ['ad_age', 'ad_meal', 'ad_meal[]', 'ad_texture', 'ad_texture[]', 'ad_ingredients[]', 'ad_ingredients']
        .some((key) => urlParams.has(key));
    if (!specified) {
        let stored = null;
        try { stored = sessionStorage.getItem(STORAGE_KEY); } catch (_) {}
        if (stored) {
            const params = new URLSearchParams(stored);
            setFromParams(params);
            updateResults(readState(), 1, 'replace');
        }
    } else {
        setFromParams(urlParams);
        persist(readState());
    }
    updateCounts();
})();
