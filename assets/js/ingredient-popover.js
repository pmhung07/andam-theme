/* 06.9 Shared +N popover for Home, Archive, Related and Saved Recipes. */
(function () {
  'use strict';
  const cfg = window.AndamIngredientPopover;
  if (!cfg || !cfg.ajaxUrl) return;
  const STORE = 'andam_ingredient_popup_back_v1';
  let active = null, origin = null, selectedId = 0, controller = null, mode = 'list';
  const shell = document.createElement('div');
  shell.className = 'ad-ip-dialog'; shell.hidden = true;
  shell.setAttribute('role','dialog'); shell.setAttribute('aria-label','Nguyên liệu trong công thức');
  shell.innerHTML = '<button type="button" class="ad-ip-close" aria-label="Đóng">×</button><div class="ad-ip-content"></div>';
  document.body.appendChild(shell);
  const body = shell.querySelector('.ad-ip-content');

  function clearSaved() { try { sessionStorage.removeItem(STORE); } catch (e) {} }
  function remember() {
    if (!origin) return;
    const selector = mode === 'direct' ? '[data-ad-ingredient-preview]' : '.ad-ra-ingredient-more, .ad-home-recipe-extra';
    const all = [...document.querySelectorAll(selector)];
    try { sessionStorage.setItem(STORE, JSON.stringify({path: location.pathname + location.search, mode, index: all.indexOf(origin), recipeId: origin.dataset.adRecipeId || '', selected: selectedId, time: Date.now()})); } catch (e) {}
  }
  function close(restoreFocus, forget) {
    if (controller) controller.abort(); controller = null;
    shell.hidden = true;
    if (origin) {origin.setAttribute('aria-expanded', 'false'); if (restoreFocus && origin.isConnected) origin.focus();}
    active = null; origin = null; selectedId = 0; mode = 'list';
    if (forget !== false) clearSaved();
  }
  function extract(button) {
    const template = button.parentElement.querySelector('.ad-ra-ingredient-template') || document.getElementById(button.getAttribute('aria-controls'));
    if (!template) return [];
    const nodes = template.querySelectorAll('[data-ad-ingredient-id]');
    return [...nodes].map(node => ({id: Number(node.dataset.adIngredientId), icon: node.querySelector('img,svg') ? node.querySelector('img,svg').cloneNode(true) : null, name: node.textContent.trim()})).filter(x=>x.id>0);
  }
  function position() {
    if (shell.hidden || !origin) return;
    const width = Math.min(440, Math.max(240, innerWidth-24));
    shell.style.width = width+'px';
    const r = origin.getBoundingClientRect(), h = shell.offsetHeight;
    const left = Math.max(12,Math.min(r.left + r.width/2 - width/2,innerWidth-width-12));
    const roomAbove = r.top - 12, roomBelow = innerHeight - r.bottom - 12;
    const top = roomBelow >= Math.min(h,240) || roomBelow >= roomAbove ? r.bottom+9 : r.top-h-9;
    shell.style.left = Math.round(left)+'px';
    shell.style.top = Math.max(12, Math.min(Math.round(top),Math.max(12,innerHeight-h-12)))+'px';
  }
  function newButton(text, cls) { const el = document.createElement('button'); el.type='button';el.className=cls;el.textContent=text;return el; }
  function renderList() {
    if (!active) return;
    selectedId=0; body.replaceChildren();
    const heading=document.createElement('div');heading.className='ad-ip-heading';heading.textContent='Nguyên liệu trong công thức';body.appendChild(heading);
    const tags=document.createElement('div');tags.className='ad-ip-tags';
    active.forEach(item=>{
      const tag=newButton('', 'ad-ip-tag');tag.dataset.ingredientId=String(item.id);
      const label=document.createElement('span');label.className='ad-ip-tag-label';label.textContent=item.name;tag.appendChild(label);
      if(item.icon){const icon=document.createElement('span');icon.className='ad-ip-icon';icon.appendChild(item.icon.cloneNode(true));tag.prepend(icon);}
      tags.appendChild(tag);
    });
    body.appendChild(tags);position();
  }
  async function renderDetail(id) {
    if (!active || !active.some(x=>x.id===id)) return;
    selectedId=id;
    if(controller)controller.abort(); controller=new AbortController();
    body.replaceChildren();
    const head=document.createElement('div');head.className='ad-ip-detail-head';
    if (mode === 'list') { const back=newButton('‹','ad-ip-back');back.setAttribute('aria-label','Quay lại danh sách nguyên liệu');back.addEventListener('click',renderList);head.appendChild(back); }
    const name=document.createElement('span'); name.className='ad-ip-detail-title';name.textContent='Đang tải nguyên liệu…';head.appendChild(name);body.appendChild(head);
    const summary=document.createElement('div');summary.className='ad-ip-excerpt';body.appendChild(summary);
    try {
      const url=new URL(cfg.ajaxUrl,location.href);url.searchParams.set('action','andam_ingredient_preview');url.searchParams.set('ingredient_id',String(id));
      const response=await fetch(url.href,{credentials:'same-origin',signal:controller.signal});
      const json=await response.json();if(!response.ok || !json.success)throw Error('Không thể tải thông tin nguyên liệu.');
      if(selectedId!==id||shell.hidden)return;
      const data=json.data;
      name.textContent=data.title;
      if(data.icon){const icon=document.createElement('span');icon.className='ad-ip-detail-icon';icon.innerHTML=data.icon;head.insertBefore(icon,name);}
      summary.textContent=data.excerpt || 'Chưa có mô tả ngắn cho nguyên liệu này.';
      const link=document.createElement('a');link.className='ad-ip-detail-link';link.href=data.url;
      link.textContent='Chi tiết '+(data.meta_title||data.title);
      link.addEventListener('click',()=>remember());body.appendChild(link);
    } catch (error) {
      if(error.name==='AbortError')return;
      summary.textContent='Không thể tải nội dung lúc này. Vui lòng thử lại.';
    }
    position();
  }
  function open(button,restoreId) {
    const items=extract(button);if(!items.length)return;
    close(false,false);mode='list';origin=button;active=items;origin.setAttribute('aria-expanded','true');
    shell.hidden=false;renderList();
    if(restoreId && items.some(x=>x.id===restoreId))renderDetail(restoreId);
    else shell.querySelector('.ad-ip-close').focus();
  }
  function openDirect(button, id) {
    if (!id) return;
    close(false,false);
    mode='direct'; origin=button; active=[{id}]; selectedId=id;
    origin.setAttribute('aria-expanded','true');
    shell.hidden=false;
    renderDetail(id);
  }
  // Capture before the old page-specific handlers. One component owns every popup.
  document.addEventListener('click',event=>{
    const direct=event.target.closest('[data-ad-ingredient-preview]');
    if(direct){
      event.preventDefault();event.stopImmediatePropagation();
      if(direct===origin){close(true);}else{openDirect(direct,Number(direct.dataset.adIngredientPreview));}
      return;
    }
    const trigger=event.target.closest('.ad-ra-ingredient-more,.ad-home-recipe-extra');
    if(trigger){event.preventDefault();event.stopImmediatePropagation(); if(trigger===origin)close(true);else open(trigger);return;}
    if(shell.hidden)return;
    const tag=event.target.closest('.ad-ip-tag');
    if(tag && shell.contains(tag)){event.preventDefault();event.stopImmediatePropagation();renderDetail(Number(tag.dataset.ingredientId));return;}
    if(event.target.closest('.ad-ip-close')){event.preventDefault();event.stopImmediatePropagation();close(true);return;}
    if(!shell.contains(event.target)){close(false);}
  },true);
  document.addEventListener('keydown',event=>{if(event.key==='Escape'&&!shell.hidden){event.preventDefault();event.stopImmediatePropagation();close(true);}},true);
  window.addEventListener('resize',position);
  window.addEventListener('scroll',()=>{if(!shell.hidden)position();},{passive:true});
  window.addEventListener('pageshow',()=>{
    let saved;try{saved=JSON.parse(sessionStorage.getItem(STORE)||'null');}catch(e){return;}
    if(!saved||Date.now()-saved.time>1800000){clearSaved();return;}
    if(saved.path!==location.pathname+location.search)return;
    const selector=saved.mode==='direct'?'[data-ad-ingredient-preview]':'.ad-ra-ingredient-more,.ad-home-recipe-extra';
    const triggers=[...document.querySelectorAll(selector)];
    const findTrigger=()=>saved.mode==='direct'?triggers[saved.index]:triggers.find(t=>saved.recipeId && t.dataset.adRecipeId===saved.recipeId) || (!saved.recipeId ? triggers[saved.index] : null);
    const trigger=findTrigger();
    if(trigger){if(saved.mode==='direct')openDirect(trigger,Number(saved.selected));else open(trigger,saved.selected);return;}
    // Results on Home / Archive can arrive after AJAX; restore when the matching recipe appears.
    const observer=new MutationObserver(()=>{
      const updated=[...document.querySelectorAll(selector)];
      const found=saved.mode==='direct'?updated[saved.index]:updated.find(t=>saved.recipeId && t.dataset.adRecipeId===saved.recipeId) || (!saved.recipeId ? updated[saved.index] : null);
      if(found){observer.disconnect();if(saved.mode==='direct')openDirect(found,Number(saved.selected));else open(found,saved.selected);}
    });
    observer.observe(document.body,{childList:true,subtree:true});
    setTimeout(()=>observer.disconnect(),10000);
  });
})();
