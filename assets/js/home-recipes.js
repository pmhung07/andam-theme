/**
 * ĂN DẶM — Bài 04.3D
 * Đồng bộ Session giữa Trang chủ và Trang Công thức.
 *
 * Trang chủ CHỈ cập nhật tháng tuổi và các nguyên liệu đang có chip.
 * Bữa ăn, kết cấu và các nguyên liệu không có chip trên Trang chủ
 * được giữ lại trong Session để trả về Trang Công thức.
 */
(function () {
    'use strict';

    const STORAGE_KEY = 'andam_recipe_filters_v1';
    const FORM_KEYS = ['ad_age', 'ad_meal[]', 'ad_texture[]', 'ad_ingredients[]'];

    function initialize() {
        const form = document.getElementById('ad-home-filter-form');
        const results = document.getElementById('ad-home-results');
        const resetButton = document.getElementById('ad-home-reset');
        const moreLink = document.getElementById('ad-home-more-link');
        const summary = document.getElementById('ad-home-session-summary');
        const summaryChips = document.getElementById('ad-home-session-chips');
        const summaryNote = document.getElementById('ad-home-session-note');
        const summaryLink = document.getElementById('ad-home-session-link');
        const previousButton = document.querySelector('.ad-home-arrow-prev');
        const nextButton = document.querySelector('.ad-home-arrow-next');
        if (!form || !results || !moreLink || !window.AndamHome) return;

        let controller = null;
        let requestCounter = 0;
        let summaryMode = false; // Chỉ bật khi quay lại/reload với Session đã có.
        const ageInputs = () => Array.from(form.querySelectorAll('input[name="ad_age"]'));
        const ingredientInputs = () => Array.from(form.querySelectorAll('input[name="ad_ingredients[]"]'));
        const carousel = () => results.querySelector('.ad-home-carousel');

        function canonicalAge(value) {
            if (!value) return '';
            const match = ageInputs().find((input) => input.value === value ||
                (input.dataset.legacyTermIds || '').split(',').includes(value));
            return match ? match.value : '';
        }

        function normalize(params) {
            const clean = new URLSearchParams();
            const age = params.get('ad_age');
            const validAge = canonicalAge(age);
            if (validAge) clean.set('ad_age', validAge);
            [['ad_meal[]', 'ad_meal'], ['ad_texture[]', 'ad_texture'], ['ad_ingredients[]', 'ad_ingredients']]
                .forEach(([canonical, legacy]) => {
                    const selected = new Set([...params.getAll(canonical), ...params.getAll(legacy)]);
                    selected.forEach((value) => {
                        if (/^\d+$/.test(value) && Number(value) > 0) clean.append(canonical, value);
                    });
                });
            return clean;
        }

        function readStored() {
            try {
                return normalize(new URLSearchParams(sessionStorage.getItem(STORAGE_KEY) || ''));
            } catch (_) {
                return new URLSearchParams();
            }
        }

        function saveStored(params) {
            try {
                sessionStorage.setItem(STORAGE_KEY, normalize(params).toString());
            } catch (_) {
                // SessionStorage không khả dụng: chức năng lọc vẫn chạy.
            }
        }

        function readVisible() {
            const params = new URLSearchParams();
            const age = ageInputs().find((input) => input.checked);
            if (age) params.set('ad_age', age.value);
            ingredientInputs().forEach((input) => {
                if (input.checked) params.append('ad_ingredients[]', input.value);
            });
            return params;
        }

        function setVisible(params) {
            const age = canonicalAge(params.get('ad_age'));
            ageInputs().forEach((input) => { input.checked = input.value === age; });
            const selected = new Set([...params.getAll('ad_ingredients[]'), ...params.getAll('ad_ingredients')]);
            ingredientInputs().forEach((input) => { input.checked = selected.has(input.value); });
        }

        function hasVisible(params) {
            return params.has('ad_age') || params.has('ad_ingredients[]');
        }

        // Giữ Bữa ăn, Kết cấu, và Nguyên liệu không thuộc nhóm chip Trang chủ.
        function mergeWithStored(visible) {
            const previous = readStored();
            const combined = new URLSearchParams();
            const age = visible.get('ad_age');
            if (age) combined.set('ad_age', age);
            ['ad_meal[]', 'ad_texture[]'].forEach((key) => {
                previous.getAll(key).forEach((id) => combined.append(key, id));
            });
            const available = new Set(ingredientInputs().map((input) => input.value));
            const ingredientIds = new Set(previous.getAll('ad_ingredients[]').filter((id) => !available.has(id)));
            visible.getAll('ad_ingredients[]').forEach((id) => ingredientIds.add(id));
            ingredientIds.forEach((id) => combined.append('ad_ingredients[]', id));
            return normalize(combined);
        }

        function syncHomeUrl(visible) {
            const url = new URL(window.location.href);
            // Trang chủ không ghi các tiêu chí chi tiết lên URL của chính nó.
            [...FORM_KEYS, 'ad_meal', 'ad_texture', 'ad_ingredients'].forEach((key) => url.searchParams.delete(key));
            visible.forEach((value, key) => url.searchParams.append(key, value));
            history.replaceState(history.state, '', url.toString());
        }

        function updateMoreLink(full) {
            if (!AndamHome.archiveUrl) {
                moreLink.removeAttribute('href');
                moreLink.setAttribute('aria-disabled', 'true');
                return;
            }
            const url = new URL(AndamHome.archiveUrl, window.location.origin);
            [...FORM_KEYS, 'ad_meal', 'ad_texture', 'ad_ingredients'].forEach((key) => url.searchParams.delete(key));
            full.forEach((value, key) => url.searchParams.append(key, value));
            moreLink.href = url.toString();
            if (summaryLink) summaryLink.href = moreLink.href;
            moreLink.removeAttribute('aria-disabled');
        }

        function updateCarouselButtons() {
            const track = carousel();
            if (!previousButton || !nextButton || !track) {
                if (previousButton) previousButton.hidden = true;
                if (nextButton) nextButton.hidden = true;
                return;
            }
            const overflow = track.scrollWidth > track.clientWidth + 2;
            const desktop = window.matchMedia('(min-width: 901px)').matches;
            previousButton.hidden = !overflow || !desktop;
            nextButton.hidden = !overflow || !desktop;
            previousButton.disabled = track.scrollLeft <= 2;
            nextButton.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
        }

        function wireCarousel() {
            const track = carousel();
            if (track) track.addEventListener('scroll', updateCarouselButtons, { passive: true });
            updateCarouselButtons();
        }

        async function updateResults(options = {}) {
            const visible = readVisible();
            const full = options.clearAll ? new URLSearchParams() : mergeWithStored(visible);
            saveStored(full);
            syncHomeUrl(visible);
            updateMoreLink(full);
            if (resetButton) resetButton.hidden = summaryMode || (!hasVisible(visible) && !full.toString());

            if (controller) controller.abort();
            const currentController = new AbortController();
            controller = currentController;
            const current = ++requestCounter;
            results.setAttribute('aria-busy', 'true');

            // Trang chủ chỉ lọc theo 2 nhóm đang hiển thị, không dùng các tiêu chí ẩn.
            const body = new URLSearchParams(visible);
            body.set('action', 'andam_home_recipes');
            body.set('nonce', AndamHome.nonce);
            body.set('ad_full_filters', full.toString());
            try {
                const response = await fetch(AndamHome.ajaxUrl, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                    body: body.toString(), signal: currentController.signal,
                });
                if (!response.ok) throw new Error('HTTP ' + response.status);
                const payload = await response.json();
                if (!payload.success || !payload.data || typeof payload.data.html !== 'string') {
                    throw new Error('Dữ liệu Công thức không hợp lệ.');
                }
                if (current !== requestCounter) return;
                results.innerHTML = payload.data.html;
                if (!payload.data.hasResults && full.toString()) {
                    const empty = document.createElement('div');
                    empty.className = 'ad-empty ad-home-session-empty';
                    empty.append(document.createTextNode(
                        'Không tìm thấy Công thức phù hợp. Ba mẹ hãy khám phá thêm nhiều công thức khác với bộ lọc hoàn chỉnh '
                    ));
                    const link = document.createElement('a');
                    link.href = moreLink.getAttribute('href') || '#';
                    link.textContent = 'tại đây';
                    empty.append(link, document.createTextNode('.'));
                    results.replaceChildren(empty);
                }
                if (summary && summaryChips && summaryNote) {
                    form.hidden = summaryMode;
                    summary.hidden = !summaryMode;
                    if (resetButton) resetButton.hidden = summaryMode || !full.toString();
                    if (summaryMode) {
                        summaryChips.innerHTML = payload.data.summaryHtml || '';
                        // Có kết quả: lời dẫn dưới nhãn. Rỗng: lời dẫn nằm trong Empty State.
                        summaryNote.hidden = !payload.data.hasResults;
                    } else {
                        summaryNote.hidden = true;
                    }
                }
                wireCarousel();
            } catch (error) {
                if (error.name === 'AbortError' || current !== requestCounter) return;
                // Không xóa mất thẻ Công thức cũ khi mạng lỗi.
                const old = results.querySelector('.ad-home-sync-error');
                if (old) old.remove();
                const message = document.createElement('p');
                message.className = 'ad-home-sync-error ad-empty';
                message.textContent = 'Không thể cập nhật Công thức. Ba mẹ hãy thử lại.';
                results.prepend(message);
                updateCarouselButtons();
            } finally {
                if (current === requestCounter) results.setAttribute('aria-busy', 'false');
            }
        }

        form.addEventListener('change', (event) => {
            const input = event.target;
            if (!(input instanceof HTMLInputElement)) return;
            if (input.name === 'ad_age' && input.checked) {
                ageInputs().forEach((other) => { if (other !== input) other.checked = false; });
            }
            updateResults();
        });
        form.addEventListener('submit', (event) => { event.preventDefault(); updateResults(); });
        if (resetButton) resetButton.addEventListener('click', () => {
            form.querySelectorAll('input[type="checkbox"]').forEach((input) => { input.checked = false; });
            updateResults({ clearAll: true });
        });
        if (previousButton) previousButton.addEventListener('click', () => {
            const track = carousel();
            const card = track && track.querySelector('.ad-home-recipe-card');
            if (track && card) track.scrollBy({ left: -(card.getBoundingClientRect().width + 18), behavior: 'smooth' });
        });
        if (nextButton) nextButton.addEventListener('click', () => {
            const track = carousel();
            const card = track && track.querySelector('.ad-home-recipe-card');
            if (track && card) track.scrollBy({ left: card.getBoundingClientRect().width + 18, behavior: 'smooth' });
        });
        window.addEventListener('resize', updateCarouselButtons, { passive: true });

        function restoreFromSession() {
            const state = readStored();
            setVisible(state);
            summaryMode = Boolean(state.toString());
            if (summary) summary.hidden = !summaryMode;
            form.hidden = summaryMode;
            updateResults();
        }
        window.addEventListener('pageshow', (event) => {
            if (event.persisted) restoreFromSession();
        });

        // URL được ưu tiên cho hai nhóm đang hiển thị; các nhóm chi tiết vẫn giữ trong Session.
        const urlParams = new URLSearchParams(window.location.search);
        const explicit = ['ad_age', 'ad_ingredients[]', 'ad_ingredients'].some((key) => urlParams.has(key));
        if (!explicit) setVisible(readStored());
        const visible = readVisible();
        const full = mergeWithStored(visible);
        // Chỉ khóa bộ lọc ở lần MỞ trang với Session/URL có tiêu chí.
        // Lượt đầu tiên của khách mới vẫn thao tác các chip như bình thường.
        summaryMode = Boolean(full.toString());
        if (summary) summary.hidden = !summaryMode;
        form.hidden = summaryMode;
        saveStored(full);
        updateMoreLink(full);
        if (resetButton) resetButton.hidden = summaryMode || (!hasVisible(visible) && !full.toString());
        wireCarousel();
        // Làm mới để hiển thị nhãn đầy đủ (kể cả tiêu chí chi tiết ẩn trên Trang chủ).
        if (summaryMode) updateResults();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize);
    } else {
        initialize();
    }
})();
