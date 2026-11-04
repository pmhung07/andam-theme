(function () {
    'use strict';

    function initialize() {
        const container = document.getElementById(
            'andam-ingredient-admin-rows'
        );

        const search = document.getElementById(
            'andam-ingredient-admin-search'
        );

        if (!container || !search) {
            return;
        }

        function rows() {
            return Array.from(
                container.querySelectorAll(
                    '.andam-ingredient-admin-row'
                )
            );
        }

        function normalize(value) {
            return value.normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/đ/g, 'd')
                .replace(/Đ/g, 'D')
                .toLowerCase();
        }

        function updateButtons() {
            const list = rows();

            list.forEach(function (row, index) {
                const up = row.querySelector(
                    '.andam-ingredient-up'
                );

                const down = row.querySelector(
                    '.andam-ingredient-down'
                );

                up.disabled = index === 0;
                down.disabled = index === list.length - 1;
            });
        }

        search.addEventListener('input', function () {
            const query = normalize(search.value.trim());

            rows().forEach(function (row) {
                const name = row.querySelector(
                    '.andam-ingredient-admin-name'
                ).textContent;

                row.hidden = !normalize(name).includes(query);
            });
        });

        container.addEventListener('click', function (event) {
            const up = event.target.closest(
                '.andam-ingredient-up'
            );

            const down = event.target.closest(
                '.andam-ingredient-down'
            );

            if (!up && !down) {
                return;
            }

            const row = event.target.closest(
                '.andam-ingredient-admin-row'
            );

            if (up && row.previousElementSibling) {
                container.insertBefore(
                    row,
                    row.previousElementSibling
                );
            }

            if (down && row.nextElementSibling) {
                container.insertBefore(
                    row.nextElementSibling,
                    row
                );
            }

            updateButtons();
        });

        updateButtons();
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
