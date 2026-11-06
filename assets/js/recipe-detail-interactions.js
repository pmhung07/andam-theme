(function () {
  'use strict';
  const modal = document.querySelector('[data-ad-video-modal]');
  const open = document.querySelector('[data-ad-video-open]');
  const player = modal ? modal.querySelector('video') : null;
  let focusBefore = null;
  let previousOverflow = '';

  function closeVideo() {
    if (!modal || modal.hidden) return;
    if (player) {
      player.pause();
      player.removeAttribute('src');
      player.load();
    }
    modal.hidden = true;
    document.body.style.overflow = previousOverflow;
    if (focusBefore && typeof focusBefore.focus === 'function') focusBefore.focus();
  }
  if (open && modal && player) {
    open.addEventListener('click', function () {
      focusBefore = document.activeElement;
      previousOverflow = document.body.style.overflow;
      player.src = player.dataset.adVideoSrc || '';
      modal.hidden = false;
      document.body.style.overflow = 'hidden';
      modal.querySelector('[data-ad-video-close]').focus();
      const result = player.play();
      if (result && typeof result.catch === 'function') result.catch(function () {});
    });
    modal.addEventListener('click', function (event) {
      if (event.target.closest('[data-ad-video-close]')) closeVideo();
    });
    document.addEventListener('keydown', function (event) {
      if (modal.hidden) return;
      if (event.key === 'Escape') closeVideo();
      if (event.key === 'Tab') {
        const focusables = Array.from(modal.querySelectorAll('button:not([disabled]),video[controls]'));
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
})();
