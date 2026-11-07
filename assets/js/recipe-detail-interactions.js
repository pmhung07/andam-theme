(function () {
  'use strict';
  const modal = document.querySelector('[data-ad-video-modal]');
  const open = document.querySelector('[data-ad-video-open]');
  const frame = modal ? modal.querySelector('[data-ad-video-iframe]') : null;
  let focusBefore = null;
  let previousOverflow = '';

  function closeVideo() {
    if (!modal || modal.hidden) return;
    if (frame) frame.removeAttribute('src');
    modal.hidden = true;
    document.body.style.overflow = previousOverflow;
    if (focusBefore && typeof focusBefore.focus === 'function') focusBefore.focus();
  }
  if (open && modal) {
    open.addEventListener('click', function () {
      focusBefore = document.activeElement;
      previousOverflow = document.body.style.overflow;
      if (frame) frame.src = frame.dataset.adVideoSrc || '';
      modal.hidden = false;
      document.body.style.overflow = 'hidden';
      modal.querySelector('[data-ad-video-close]').focus();
    });
    modal.addEventListener('click', function (event) {
      if (event.target.closest('[data-ad-video-close]')) closeVideo();
    });
    document.addEventListener('keydown', function (event) {
      if (modal.hidden) return;
      if (event.key === 'Escape') closeVideo();
      if (event.key === 'Tab') {
        const focusables = Array.from(modal.querySelectorAll('button:not([disabled]),a[href]'));
        if (!focusables.length) return;
        const first = focusables[0], last = focusables[focusables.length - 1];
        if (event.shiftKey && document.activeElement === first) {event.preventDefault();last.focus();}
        else if (!event.shiftKey && document.activeElement === last) {event.preventDefault();first.focus();}
      }
    });
  }

  // Popup +N của thẻ Công thức liên quan; hoạt động cả sau khi AJAX render lại.
  const related = document.getElementById('ad-detail-suggestions');
  if (related) {
    const popover = document.createElement('div');
    popover.className = 'ad-ra-ingredient-popover';
    popover.hidden = true;
    popover.setAttribute('role', 'dialog');
    popover.setAttribute('aria-label', 'Danh sách nguyên liệu Công thức');
    popover.innerHTML = '<button type="button" class="ad-ra-ingredient-close" aria-label="Đóng">×</button><div class="ad-ra-ingredient-popover-body"></div>';
    document.body.appendChild(popover);
    let trigger = null;
    function closePopover(restoreFocus) {
      if (popover.hidden) return;
      popover.hidden = true;
      if (trigger) {
        trigger.setAttribute('aria-expanded', 'false');
        if (restoreFocus && trigger.isConnected) trigger.focus();
      }
      trigger = null;
    }
    related.addEventListener('click', function (event) {
      const button = event.target.closest('.ad-ra-ingredient-more');
      if (!button) return;
      event.preventDefault();
      const template = button.parentElement.querySelector('.ad-ra-ingredient-template');
      if (!template) return;
      closePopover(false);
      trigger = button;
      trigger.setAttribute('aria-expanded', 'true');
      popover.querySelector('.ad-ra-ingredient-popover-body').innerHTML = template.innerHTML;
      popover.hidden = false;
      const rect = button.getBoundingClientRect();
      const width = Math.min(window.innerWidth - 36, 450);
      popover.style.left = Math.max(18, Math.min(rect.left, window.innerWidth - width - 18)) + 'px';
      popover.style.top = Math.max(18, Math.min(rect.bottom + 8, window.innerHeight - popover.offsetHeight - 18)) + 'px';
      popover.querySelector('.ad-ra-ingredient-close').focus();
    });
    popover.querySelector('.ad-ra-ingredient-close').addEventListener('click', function () {closePopover(true);});
    document.addEventListener('pointerdown', function (event) {
      if (!popover.hidden && !popover.contains(event.target) && !event.target.closest('.ad-ra-ingredient-more')) closePopover(false);
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && !popover.hidden) closePopover(true);
    });
  }

  const share = document.querySelector('[data-ad-share]');
  const toast = document.querySelector('.ad-detail-toast');
  function notify(message) {
    if (!toast) return;
    toast.textContent = message;
    toast.hidden = false;
    window.setTimeout(function () {toast.hidden = true;}, 2500);
  }
  if (share) {
    share.addEventListener('click', async function () {
      const url = share.dataset.adShareUrl || window.location.href;
      const title = share.dataset.adShareTitle || document.title;
      try {
        if (navigator.share) {
          await navigator.share({title: title, url: url});
        } else if (navigator.clipboard && window.isSecureContext) {
          await navigator.clipboard.writeText(url);
          notify('Đã sao chép liên kết Công thức.');
        } else {
          const field = document.createElement('textarea');
          field.value = url;
          field.style.position = 'fixed';
          field.style.opacity = '0';
          document.body.appendChild(field);
          field.select();
          const ok = document.execCommand('copy');
          field.remove();
          notify(ok ? 'Đã sao chép liên kết Công thức.' : 'Không thể tự động sao chép.');
        }
      } catch (error) {
        if (error.name !== 'AbortError') notify('Không thể chia sẻ lúc này.');
      }
    });
  }
  // Bookmark: lưu theo tài khoản. Chưa đăng nhập => Trang Cá nhân.
  const bookmark = document.querySelector('[data-andam-bookmark]');
  const bookmarkCfg = window.AndamBookmark;
  async function sendBookmark(postId, desiredAction) {
    if (!bookmarkCfg || !bookmarkCfg.ajaxUrl || !bookmarkCfg.nonce) return false;
    const body = new URLSearchParams({action:'andam_toggle_bookmark', nonce:bookmarkCfg.nonce,
      post_id:String(postId), intent:desiredAction});
    const response = await fetch(bookmarkCfg.ajaxUrl, {method:'POST',credentials:'same-origin',
      headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:body.toString()});
    const json = await response.json();
    if (!response.ok || !json.success) throw new Error(json.data && json.data.message || 'Không lưu được');
    return !!json.data.saved;
  }
  if (bookmark && bookmarkCfg) {
    bookmark.addEventListener('click', async function () {
      if (!bookmarkCfg.loggedIn) {
        window.location.href = bookmarkCfg.loginUrl;
        return;
      }
      bookmark.disabled = true;
      try {
        const saved = await sendBookmark(bookmark.dataset.postId, bookmark.getAttribute('aria-pressed') === 'true' ? 'remove' : 'save');
        bookmark.setAttribute('aria-pressed', String(saved));
        notify(saved ? 'Đã lưu Công thức yêu thích.' : 'Đã bỏ lưu Công thức.');
      } catch (e) { notify(e.message || 'Không thể cập nhật Bookmark.'); }
      finally {bookmark.disabled = false;}
    });
    // Người dùng đã bấm Bookmark trước khi đăng nhập: hoàn tất sau khi quay lại.
    const url = new URL(window.location.href);
    if (bookmarkCfg.loggedIn && url.searchParams.get('andam_bookmark_after_login') === bookmark.dataset.postId) {
      url.searchParams.delete('andam_bookmark_after_login');
      history.replaceState(history.state, '', url);
      sendBookmark(bookmark.dataset.postId, 'save').then(function (saved) {
        bookmark.setAttribute('aria-pressed', String(saved));
        notify('Đã lưu Công thức yêu thích.');
      }).catch(function () {notify('Vui lòng nhấn Bookmark để lưu Công thức.');});
    }
  }

})();
