(function () {
    'use strict';
    const cfg = window.AndamKnowledgeDetail || {};
    const bookmark = document.querySelector('[data-ad-knowledge-bookmark]');
    const share = document.querySelector('[data-ad-knowledge-share]');
    const toast = document.querySelector('.ad-knowledge-detail-toast');
    let toastTimer = null;
    function notify(message) {
        if (!toast) return;
        clearTimeout(toastTimer);
        toast.textContent = message;
        toast.hidden = false;
        toastTimer = setTimeout(function () {toast.hidden = true;}, 2800);
    }
    async function toggleBookmark(postId, intent) {
        const body = new URLSearchParams({
            action: 'andam_toggle_bookmark', nonce: cfg.nonce || '',
            post_id: String(postId), intent: intent
        });
        const response = await fetch(cfg.ajaxUrl, {
            method: 'POST', credentials: 'same-origin',
            headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'},
            body: body.toString()
        });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.data?.message || 'Không thể cập nhật Bookmark.');
        return !!data.data.saved;
    }
    function reflectSaved(saved) {
        bookmark.setAttribute('aria-pressed', String(saved));
        bookmark.setAttribute('aria-label', saved ? 'Bỏ lưu bài Kiến thức' : 'Lưu bài Kiến thức');
    }
    if (bookmark) {
        bookmark.addEventListener('click', async function () {
            if (!cfg.loggedIn) { location.href = cfg.loginUrl; return; }
            bookmark.disabled = true;
            try {
                const intent = bookmark.getAttribute('aria-pressed') === 'true' ? 'remove' : 'save';
                const saved = await toggleBookmark(bookmark.dataset.postId, intent);
                reflectSaved(saved);
                notify(saved ? 'Đã lưu bài Kiến thức.' : 'Đã bỏ lưu bài Kiến thức.');
            } catch (error) { notify(error.message || 'Không thể cập nhật Bookmark.'); }
            finally { bookmark.disabled = false; }
        });
        const url = new URL(location.href);
        if (cfg.loggedIn && url.searchParams.get('andam_bookmark_after_login') === bookmark.dataset.postId) {
            url.searchParams.delete('andam_bookmark_after_login');
            history.replaceState(history.state, '', url.toString());
            toggleBookmark(bookmark.dataset.postId, 'save').then(function (saved) {
                reflectSaved(saved);
                notify('Đã lưu bài Kiến thức.');
            }).catch(function () { notify('Ba mẹ hãy nhấn Bookmark để lưu bài viết.'); });
        }
    }
    async function copyLink(url) {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(url);
        } else {
            const field = document.createElement('textarea');
            field.value = url;
            field.style.position = 'fixed'; field.style.opacity = '0';
            document.body.appendChild(field);
            field.select();
            const copied = document.execCommand('copy');
            field.remove();
            if (!copied) throw new Error('Copy failed');
        }
    }
    if (share) share.addEventListener('click', async function () {
        const url = share.dataset.shareUrl || location.href;
        const title = share.dataset.shareTitle || document.title;
        try {
            if (navigator.share) await navigator.share({title, url});
            else { await copyLink(url); notify('Đã sao chép liên kết bài Kiến thức.'); }
        } catch (error) { if (error.name !== 'AbortError') notify('Không thể chia sẻ lúc này.'); }
    });
})();
