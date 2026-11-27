(function () {
    'use strict';

    const KEY = 'andam_recipe_filters_v1';
    const config = window.AndamDetailSuggestions;
    const container = document.getElementById('ad-detail-suggestions');

    if (!config || !container) return;

    let stored = '';
    try {
        stored = sessionStorage.getItem(KEY) || '';
    } catch (_) {
        // SessionStorage không khả dụng: giữ gợi ý mặc định render từ PHP.
        return;
    }

    const raw = new URLSearchParams(stored);
    const filters = new URLSearchParams();
    const age = raw.get('ad_age');
    if (age && (/^[1-9]\d*$/.test(age) || /^age-(?:6|7|8|9|10-11)$/.test(age))) {
        filters.set('ad_age', age);
    }

    [
        ['ad_meal[]', 'ad_meal'],
        ['ad_texture[]', 'ad_texture'],
        ['ad_ingredients[]', 'ad_ingredients']
    ].forEach(function (keys) {
        const values = new Set(
            raw.getAll(keys[0]).concat(raw.getAll(keys[1]))
        );
        values.forEach(function (value) {
            if (/^[1-9]\d*$/.test(value)) {
                filters.append(keys[0], value);
            }
        });
    });

    if (!filters.toString()) return;

    const body = new URLSearchParams(filters);
    body.set('action', 'andam_detail_suggestions');
    body.set('recipe_id', String(config.recipeId));
    body.set('nonce', config.nonce);

    fetch(config.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
        },
        body: body.toString()
    }).then(function (response) {
        if (!response.ok) throw new Error('HTTP ' + response.status);
        return response.json();
    }).then(function (payload) {
        if (!payload.success || !payload.data || typeof payload.data.html !== 'string') {
            return;
        }
        // HTML được render từ endpoint PHP của chính website.
        container.innerHTML = payload.data.html;
    }).catch(function () {
        // Không xóa gợi ý mặc định nếu request bị lỗi.
    });
})();
