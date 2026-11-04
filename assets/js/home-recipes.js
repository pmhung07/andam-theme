(function () {
    'use strict';

    const STORAGE_KEY = 'andam_recipe_filters_v1';

    function initialize() {
        const form = document.getElementById(
            'ad-home-filter-form'
        );

        const results = document.getElementById(
            'ad-home-results'
        );

        const changeButton = document.getElementById(
            'ad-home-change-filters'
        );

        const resetButton = document.getElementById(
            'ad-home-reset'
        );

        const moreLink = document.getElementById(
            'ad-home-more-link'
        );

        if (
            !form ||
            !results ||
            !window.AndamHome
        ) {
            return;
        }

        let requestController = null;

        function readForm() {
            const data = new FormData(form);
            const params = new URLSearchParams();

            ['ad_age', 'ad_meal', 'ad_texture'].forEach(
                function (key) {
                    const value = data.get(key);

                    if (value) {
                        params.set(key, value);
                    }
                }
            );

            data.getAll('ad_ingredients[]').forEach(
                function (value) {
                    if (value) {
                        params.append(
                            'ad_ingredients[]',
                            value
                        );
                    }
                }
            );

            return params;
        }

        function hasFilters(params) {
            return Array.from(params.keys()).length > 0;
        }

        function setFormFromParams(params) {
            ['ad_age', 'ad_meal', 'ad_texture'].forEach(
                function (key) {
                    const select = form.elements.namedItem(key);

                    if (select) {
                        select.value = params.get(key) || '';
                    }
                }
            );

            const selected = new Set(
                params.getAll('ad_ingredients[]')
            );

            form.querySelectorAll(
                'input[name="ad_ingredients[]"]'
            ).forEach(function (checkbox) {
                checkbox.checked = selected.has(checkbox.value);
            });
        }

        function saveState(params) {
            try {
                sessionStorage.setItem(
                    STORAGE_KEY,
                    params.toString()
                );
            } catch (error) {
                // Vẫn hoạt động nếu storage bị vô hiệu.
            }
        }

        function loadState() {
            try {
                return sessionStorage.getItem(
                    STORAGE_KEY
                );
            } catch (error) {
                return null;
            }
        }

        function syncUrl(params) {
            const url = new URL(window.location.href);

            [
                'ad_age',
                'ad_meal',
                'ad_texture',
                'ad_ingredients[]'
            ].forEach(function (key) {
                url.searchParams.delete(key);
            });

            params.forEach(function (value, key) {
                url.searchParams.append(key, value);
            });

            history.replaceState(
                history.state,
                '',
                url.toString()
            );
        }

        function updateMoreLink(params) {
            const base = AndamHome.archiveUrl;

            if (!base) {
                moreLink.setAttribute('aria-disabled', 'true');
                return;
            }

            const url = new URL(base, window.location.origin);

            [
                'ad_age',
                'ad_meal',
                'ad_texture',
                'ad_ingredients[]'
            ].forEach(function (key) {
                url.searchParams.delete(key);
            });

            params.forEach(function (value, key) {
                url.searchParams.append(key, value);
            });

            moreLink.href = url.toString();
            moreLink.removeAttribute('aria-disabled');
        }

        function setFormVisible(visible) {
            form.hidden = !visible;
            changeButton.hidden = !hasFilters(readForm());

            changeButton.setAttribute(
                'aria-expanded',
                String(visible)
            );
        }

        async function updateResults(collapse) {
            const params = readForm();

            saveState(params);
            syncUrl(params);
            updateMoreLink(params);

            if (requestController) {
                requestController.abort();
            }

            requestController = new AbortController();

            results.setAttribute('aria-busy', 'true');

            const body = new URLSearchParams(params);
            body.set('action', 'andam_home_recipes');
            body.set('nonce', AndamHome.nonce);

            try {
                const response = await fetch(
                    AndamHome.ajaxUrl,
                    {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type':
                                'application/x-www-form-urlencoded;charset=UTF-8'
                        },
                        body: body.toString(),
                        signal: requestController.signal
                    }
                );

                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                const payload = await response.json();

                if (!payload.success || !payload.data) {
                    throw new Error('Không thể tải Công thức.');
                }

                results.innerHTML = payload.data.html;

                if (collapse) {
                    setFormVisible(!payload.data.filtered);
                }

            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                results.innerHTML =
                    '<div class="ad-empty">' +
                    'Không thể cập nhật Công thức. ' +
                    'Ba mẹ có thể tải lại trang để thử lại.' +
                    '</div>';

            } finally {
                // Chỉ request hiện tại được bỏ trạng thái loading.
                if (
                    requestController &&
                    !requestController.signal.aborted
                ) {
                    results.setAttribute('aria-busy', 'false');
                }
            }
        }

        // Thay đổi tiêu chí: cập nhật ngay.
        form.addEventListener('change', function () {
            updateResults(false);
        });

        // Nhấn nút xem: không reload nếu JS hoạt động.
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            updateResults(true);
        });

        if (resetButton) {
            resetButton.addEventListener('click', function () {
                form.reset();
                updateResults(false);
                setFormVisible(true);
            });
        }

        if (changeButton) {
            changeButton.addEventListener('click', function () {
                setFormVisible(form.hidden);
            });
        }

        // Nếu URL có bộ lọc thì URL được ưu tiên.
        // Nếu không, khôi phục từ sessionStorage.
        const urlParams = new URLSearchParams(
            window.location.search
        );

        const filterKeys = [
            'ad_age',
            'ad_meal',
            'ad_texture',
            'ad_ingredients[]'
        ];

        const hasUrlFilters = filterKeys.some(
            function (key) {
                return urlParams.has(key);
            }
        );

        if (!hasUrlFilters) {
            const stored = loadState();

            if (stored) {
                setFormFromParams(
                    new URLSearchParams(stored)
                );
            }
        }

        const initial = readForm();

        updateMoreLink(initial);

        if (
            !hasUrlFilters &&
            hasFilters(initial)
        ) {
            updateResults(true);
        } else {
            saveState(initial);
            setFormVisible(!hasFilters(initial));
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize);
    } else {
        initialize();
    }
})();
