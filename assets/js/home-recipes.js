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

        const resetButton = document.getElementById(
            'ad-home-reset'
        );

        const moreLink = document.getElementById(
            'ad-home-more-link'
        );

        const previousButton = document.querySelector(
            '.ad-home-arrow-prev'
        );

        const nextButton = document.querySelector(
            '.ad-home-arrow-next'
        );

        if (
            !form ||
            !results ||
            !moreLink ||
            !window.AndamHome
        ) {
            return;
        }

        let controller = null;
        let activeRequest = 0;

        function ageInputs() {
            return Array.from(
                form.querySelectorAll(
                    'input[name="ad_age"]'
                )
            );
        }

        function ingredientInputs() {
            return Array.from(
                form.querySelectorAll(
                    'input[name="ad_ingredients[]"]'
                )
            );
        }

        function readForm() {
            const params = new URLSearchParams();

            const age = ageInputs().find(function (input) {
                return input.checked;
            });

            if (age) {
                params.set('ad_age', age.value);
            }

            ingredientInputs().forEach(function (input) {
                if (input.checked) {
                    params.append(
                        'ad_ingredients[]',
                        input.value
                    );
                }
            });

            return params;
        }

        function hasFilters(params) {
            return params.has('ad_age') ||
                params.has('ad_ingredients[]');
        }

        function setFormFromParams(params) {
            const age = params.get('ad_age') || '';

            ageInputs().forEach(function (input) {
                input.checked = input.value === age;
            });

            const ingredients = new Set(
                params.getAll('ad_ingredients[]')
            );

            ingredientInputs().forEach(function (input) {
                input.checked = ingredients.has(
                    input.value
                );
            });
        }

        function getStoredState() {
            try {
                return sessionStorage.getItem(
                    STORAGE_KEY
                );
            } catch (error) {
                return null;
            }
        }

        function saveState(params) {
            try {
                sessionStorage.setItem(
                    STORAGE_KEY,
                    params.toString()
                );
            } catch (error) {
                // Không ngăn bộ lọc nếu storage bị tắt.
            }
        }

        function syncUrl(params) {
            const url = new URL(
                window.location.href
            );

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
            if (!AndamHome.archiveUrl) {
                moreLink.removeAttribute('href');
                moreLink.setAttribute(
                    'aria-disabled',
                    'true'
                );
                return;
            }

            const url = new URL(
                AndamHome.archiveUrl,
                window.location.origin
            );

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

        function updateResetButton(params) {
            if (resetButton) {
                resetButton.hidden = !hasFilters(params);
            }
        }

        function carousel() {
            return results.querySelector(
                '.ad-home-carousel'
            );
        }

        function updateCarouselButtons() {
            const track = carousel();

            if (!track || !previousButton || !nextButton) {
                if (previousButton) {
                    previousButton.hidden = true;
                }

                if (nextButton) {
                    nextButton.hidden = true;
                }

                return;
            }

            const overflow = (
                track.scrollWidth >
                track.clientWidth + 2
            );

            const desktop = window.matchMedia(
                '(min-width: 901px)'
            ).matches;

            previousButton.hidden = !overflow || !desktop;
            nextButton.hidden = !overflow || !desktop;

            previousButton.disabled = track.scrollLeft <= 2;

            nextButton.disabled = (
                track.scrollLeft +
                track.clientWidth >=
                track.scrollWidth - 2
            );
        }

        function moveCarousel(direction) {
            const track = carousel();

            if (!track) {
                return;
            }

            const card = track.querySelector(
                '.ad-home-recipe-card'
            );

            if (!card) {
                return;
            }

            const amount = card.getBoundingClientRect().width + 18;

            track.scrollBy({
                left: amount * direction,
                behavior: 'smooth'
            });
        }

        async function updateResults() {
            const params = readForm();

            saveState(params);
            syncUrl(params);
            updateMoreLink(params);
            updateResetButton(params);

            if (controller) {
                controller.abort();
            }

            const currentController = new AbortController();
            controller = currentController;

            const requestId = ++activeRequest;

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
                        signal: currentController.signal
                    }
                );

                if (!response.ok) {
                    throw new Error(
                        'HTTP ' + response.status
                    );
                }

                const payload = await response.json();

                if (!payload.success || !payload.data) {
                    throw new Error(
                        'Dữ liệu trả về không hợp lệ.'
                    );
                }

                if (requestId !== activeRequest) {
                    return;
                }

                results.innerHTML = payload.data.html;

                const track = carousel();

                if (track) {
                    track.addEventListener(
                        'scroll',
                        updateCarouselButtons,
                        { passive: true }
                    );
                }

                updateCarouselButtons();

            } catch (error) {
                if (
                    error.name === 'AbortError' ||
                    requestId !== activeRequest
                ) {
                    return;
                }

                results.innerHTML =
                    '<div class="ad-empty">' +
                    'Không thể cập nhật Công thức. ' +
                    'Ba mẹ hãy thử lại hoặc tải lại trang.' +
                    '</div>';

                updateCarouselButtons();

            } finally {
                if (requestId === activeRequest) {
                    results.setAttribute(
                        'aria-busy',
                        'false'
                    );
                }
            }
        }

        /**
         * Chỉ một checkbox Tháng tuổi được chọn.
         * Checkbox cho phép nhấn lần nữa để bỏ chọn.
         */
        form.addEventListener('change', function (event) {
            const input = event.target;

            if (
                input.matches('input[name="ad_age"]') &&
                input.checked
            ) {
                ageInputs().forEach(function (other) {
                    if (other !== input) {
                        other.checked = false;
                    }
                });
            }

            updateResults();
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            updateResults();
        });

        if (resetButton) {
            resetButton.addEventListener('click', function () {
                ageInputs().forEach(function (input) {
                    input.checked = false;
                });

                ingredientInputs().forEach(function (input) {
                    input.checked = false;
                });

                updateResults();
            });
        }

        if (previousButton) {
            previousButton.addEventListener(
                'click',
                function () {
                    moveCarousel(-1);
                }
            );
        }

        if (nextButton) {
            nextButton.addEventListener(
                'click',
                function () {
                    moveCarousel(1);
                }
            );
        }

        window.addEventListener(
            'resize',
            updateCarouselButtons,
            { passive: true }
        );

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                const params = new URLSearchParams(
                    window.location.search
                );

                setFormFromParams(params);
                updateResults();
            }
        });

        /**
         * Ưu tiên URL, sau đó mới dùng Session.
         */
        const urlParams = new URLSearchParams(
            window.location.search
        );

        const hasUrlFilters = [
            'ad_age',
            'ad_ingredients[]'
        ].some(function (key) {
            return urlParams.has(key);
        });

        let needsRefresh = false;

        if (!hasUrlFilters) {
            const stored = getStoredState();

            if (stored) {
                setFormFromParams(
                    new URLSearchParams(stored)
                );

                needsRefresh = true;
            }
        }

        const initial = readForm();

        updateMoreLink(initial);
        updateResetButton(initial);

        const initialTrack = carousel();

        if (initialTrack) {
            initialTrack.addEventListener(
                'scroll',
                updateCarouselButtons,
                { passive: true }
            );
        }

        updateCarouselButtons();

        if (needsRefresh) {
            updateResults();
        } else {
            saveState(initial);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            initialize
        );
    } else {
        initialize();
    }
})();
