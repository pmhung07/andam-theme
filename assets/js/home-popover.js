(function () {
    'use strict';
    let current = null;
    let trigger = null;
    let parent = null;

    function closePopover(returnFocus) {
        if (!current) return;
        current.hidden = true;
        current.style.left = '';
        current.style.top = '';
        if (parent && parent.isConnected) parent.appendChild(current);
        else current.remove();
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
        if (returnFocus && trigger && trigger.isConnected) trigger.focus();
        current = null; trigger = null; parent = null;
    }
    function openPopover(button) {
        const box = document.getElementById(button.getAttribute('aria-controls'));
        if (!box) return;
        closePopover(false);
        current = box;
        trigger = button;
        parent = box.parentElement;
        document.body.appendChild(box);
        box.hidden = false;
        button.setAttribute('aria-expanded', 'true');
        const width = Math.min(320, window.innerWidth - 24);
        box.style.width = width + 'px';
        // Popup được đưa ra body để không bị overflow của carousel cắt mất.
        const rect = button.getBoundingClientRect();
        const boxHeight = box.getBoundingClientRect().height;
        const left = Math.max(12, Math.min(window.innerWidth - width - 12, rect.left + rect.width / 2 - width / 2));
        const top = rect.top >= boxHeight + 18 ? rect.top - boxHeight - 12 : Math.min(window.innerHeight - boxHeight - 12, rect.bottom + 12);
        box.style.left = Math.round(left) + 'px';
        box.style.top = Math.max(12, Math.round(top)) + 'px';
        const close = box.querySelector('.ad-home-popover-close');
        if (close) close.focus();
    }
    document.addEventListener('click', function (event) {
        const button = event.target.closest('.ad-home-recipe-extra');
        if (button) {
            event.preventDefault();
            if (trigger === button) closePopover(true);
            else openPopover(button);
            return;
        }
        if (event.target.closest('.ad-home-popover-close')) { closePopover(true); return; }
        if (current && !current.contains(event.target)) closePopover(false);
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && current) {
            event.preventDefault();
            closePopover(true);
        }
    });
    // Khi vuốt trang hoặc card, popup đóng để không nằm lệch vị trí.
    window.addEventListener('scroll', function () { closePopover(false); }, { passive: true });
    document.addEventListener('scroll', function (event) {
        if (current && event.target.closest && event.target.closest('.ad-home-carousel')) closePopover(false);
    }, true);
    window.addEventListener('resize', function () { closePopover(false); });
    const watchResults = function () {
        const results = document.getElementById('ad-home-results');
        if (!results || !window.MutationObserver) return;
        new MutationObserver(function () {
            if (trigger && !trigger.isConnected) closePopover(false);
        }).observe(results, { childList: true, subtree: true });
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', watchResults);
    else watchResults();
})();
