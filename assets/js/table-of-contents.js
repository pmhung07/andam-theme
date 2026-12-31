/* 06.12 — ANDAM TOC: only reads the rendered article, never saved content. */
(function () {
    'use strict';

    const scopes = {
        recipe: '.ad-detail-ingredients > h2, .ad-detail-steps .ad-detail-richtext h2, .ad-detail-steps .ad-detail-richtext h3',
        knowledge: '.ad-knowledge-detail-body h2, .ad-knowledge-detail-body h3',
        ingredient: '.ad-ingredient-facts > h2, .ad-ingredient-detail-content h2, .ad-ingredient-detail-content h3, [aria-labelledby="ad-ingredient-related-title"] > h2, .ad-ingredient-faq > h2, .ad-ingredient-faq summary h3, .ad-ingredient-references summary h2',
        equipment: '.ad-article-content h2, .ad-article-content h3'
    };
    const articles = {
        recipe: 'article.ad-detail',
        knowledge: 'article.ad-knowledge-detail',
        ingredient: 'article.ad-ingredient-detail',
        equipment: 'article.ad-article'
    };

    const excluded = [
        '[data-ad-toc-exclude]', '.ad-toc-exclude', '[hidden]', '[aria-hidden="true"]',
        'nav', 'aside', 'footer', '[role="dialog"]',
        '.ad-detail-related', '.ad-detail-equipment', '.ad-knowledge-related',
        '.ad-ingredient-suggestions', '.ad-ingredient-products', '.ad-related-section-label',
        '.wp-block-query', '.wp-block-latest-posts', '.wp-block-rank-math-toc-block',
        '.wp-block-navigation'
    ].join(',');

    function visible(heading) {
        if (heading.closest(excluded) || !heading.getClientRects().length) return false;
        for (let node = heading; node && node !== document.body; node = node.parentElement) {
            const css = window.getComputedStyle(node);
            if (css.display === 'none' || css.visibility === 'hidden' || css.visibility === 'collapse') return false;
            if (node.tagName === 'DETAILS' && !node.open) {
                const summary = Array.from(node.children).find(child => child.tagName === 'SUMMARY');
                if (!summary || !summary.contains(heading)) return false;
            }
        }
        return true;
    }

    function headingText(heading) {
        const copy = heading.cloneNode(true);
        copy.querySelectorAll('[aria-hidden="true"], [hidden], svg, .ad-ingredient-arrow, .screen-reader-text').forEach(node => node.remove());
        return copy.textContent.replace(/\s+/g, ' ').trim();
    }

    function slug(text) {
        return text.toLowerCase().normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd')
            .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'muc';
    }

    function assignAnchors(entries) {
        // Reserve IDs from the entire document, including non-heading elements.
        const first = new Map();
        const used = new Set();
        document.querySelectorAll('[id]').forEach(node => {
            if (!node.id) return;
            used.add(node.id);
            if (!first.has(node.id)) first.set(node.id, node);
        });
        entries.forEach(entry => {
            const heading = entry.heading;
            if (heading.id && first.get(heading.id) === heading) return;
            const base = 'ad-toc-' + slug(entry.label);
            let id = base;
            let suffix = 2;
            while (used.has(id)) id = base + '-' + suffix++;
            heading.id = id;
            used.add(id);
        });
    }

    function init() {
        const toc = document.querySelector('[data-ad-toc]');
        if (!toc || toc.dataset.adTocReady) return;
        const type = toc.dataset.adToc;
        const column = toc.parentElement;
        const main = toc.closest('main.ad-main');
        if (!main || !scopes[type]) return;
        const article = Array.from(column.children).find(node => node.matches(articles[type]));
        if (!article) return;

        const entries = Array.from(article.querySelectorAll(scopes[type]))
            .filter(heading => heading.closest('article') === article && visible(heading))
            .map(heading => ({ heading, label: headingText(heading) }))
            .filter(entry => entry.label);
        if (entries.length < 2) return;

        const toggle = toc.querySelector('.ad-toc-toggle');
        const panel = toc.querySelector('.ad-toc-panel');
        const list = toc.querySelector('.ad-toc-list');
        if (!toggle || !panel || !list) return;

        assignAnchors(entries);
        let lastH2 = null;
        let sublist = null;
        const links = new Map();
        const fragment = document.createDocumentFragment();
        entries.forEach(({ heading, label }) => {
            heading.classList.add('ad-toc-target');
            const li = document.createElement('li');
            const link = document.createElement('a');
            link.href = '#' + encodeURIComponent(heading.id);
            link.textContent = label;
            links.set(link, heading);
            li.appendChild(link);
            if (heading.tagName === 'H2') {
                fragment.appendChild(li);
                lastH2 = li;
                sublist = null;
            } else if (lastH2) {
                if (!sublist) {
                    sublist = document.createElement('ul');
                    sublist.className = 'ad-toc-sublist';
                    lastH2.appendChild(sublist);
                }
                sublist.appendChild(li);
            } else {
                fragment.appendChild(li);
            }
        });
        list.appendChild(fragment);
        toc.dataset.adTocReady = '1';
        main.classList.add('ad-main-has-toc');
        document.documentElement.classList.add('ad-toc-ready');
        toc.hidden = false;

        function measure() {
            main.style.setProperty('--ad-toc-height', Math.ceil(toggle.getBoundingClientRect().height) + 'px');
            const nav = document.querySelector('.ad-mobile-bottom-nav');
            const viewportHeight = window.visualViewport ? window.visualViewport.height : window.innerHeight;
            const bottom = nav && nav.getClientRects().length ? Math.max(0, viewportHeight - nav.getBoundingClientRect().top) : 0;
            main.style.setProperty('--ad-toc-bottom', bottom + 'px');
            if (!panel.hidden) {
                const available = Math.max(0, viewportHeight - toggle.getBoundingClientRect().bottom - bottom - 12);
                toc.style.setProperty('--ad-toc-panel-limit', available + 'px');
            }
        }

        function setOpen(open, restoreFocus) {
            toggle.setAttribute('aria-expanded', String(open));
            panel.hidden = !open;
            if (open) measure();
            if (restoreFocus) toggle.focus({ preventScroll: true });
        }

        toggle.addEventListener('click', () => setOpen(panel.hidden, false));
        panel.addEventListener('click', event => {
            const link = event.target.closest('a');
            const heading = links.get(link);
            if (!heading || event.button !== 0 || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
            // Do not intercept native anchor navigation: preserve URL, Back and Forward.
            setOpen(false, false);
            // A summary remains clickable after navigation; focus the actual heading.
            if (!heading.hasAttribute('tabindex')) {
                heading.setAttribute('tabindex', '-1');
                heading.addEventListener('blur', () => heading.removeAttribute('tabindex'), { once: true });
            }
            heading.focus({ preventScroll: true });
        });
        document.addEventListener('click', event => {
            if (!panel.hidden && !toc.contains(event.target)) setOpen(false, false);
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !panel.hidden) {
                event.preventDefault();
                setOpen(false, true);
            }
        });
        window.addEventListener('resize', measure, { passive: true });
        if ('ResizeObserver' in window) new ResizeObserver(measure).observe(toggle);
        if (window.visualViewport) window.visualViewport.addEventListener('resize', measure, { passive: true });
        measure();

        // Native deep links to JS-generated anchors need an initial adjustment.
        // Only touch fragments that belong to this TOC, not pagination or dialogs.
        if (window.location.hash) {
            const originalHash = window.location.hash;
            let id;
            try { id = decodeURIComponent(originalHash.slice(1)); } catch (_) { return; }
            const target = entries.find(entry => entry.heading.id === id);
            if (target) requestAnimationFrame(() => {
                if (window.location.hash === originalHash && document.getElementById(id) === target.heading) {
                    target.heading.scrollIntoView({ block: 'start', behavior: 'instant' });
                }
            });
        }
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
    else init();
}());
