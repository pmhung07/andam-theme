(function () {
    'use strict';

    function initializeNavigation() {
        const toggle = document.querySelector(
            '.ad-menu-toggle'
        );

        const navigation = document.getElementById(
            'ad-primary-navigation'
        );

        if (!toggle || !navigation) {
            return;
        }

        function closeMenu() {
            navigation.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
        }

        toggle.addEventListener('click', function () {
            const expanded = toggle.getAttribute(
                'aria-expanded'
            ) === 'true';

            toggle.setAttribute(
                'aria-expanded',
                String(!expanded)
            );

            navigation.classList.toggle(
                'is-open',
                !expanded
            );
        });

        navigation.addEventListener('click', function (event) {
            if (event.target.closest('a')) {
                closeMenu();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeMenu();
            }
        });

        document.addEventListener('click', function (event) {
            if (
                !navigation.contains(event.target) &&
                !toggle.contains(event.target)
            ) {
                closeMenu();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            initializeNavigation
        );
    } else {
        initializeNavigation();
    }
})();
