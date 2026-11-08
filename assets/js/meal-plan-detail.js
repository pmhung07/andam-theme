(function(){
  'use strict';
  function init(){
    const nav=document.querySelector('.ad-meal-detail-days');
    if(!nav) return;
    const tabs=Array.from(nav.querySelectorAll('[role="tab"]'));
    const panels=Array.from(document.querySelectorAll('.ad-meal-detail-panel'));
    if(!tabs.length) return;
    function activate(day,updateUrl){
      const tab=tabs.find(el=>el.dataset.day===String(day));
      if(!tab) return;
      tabs.forEach(el=>{
        const active=el===tab;
        el.setAttribute('aria-selected',String(active));
        el.tabIndex=active?0:-1;
      });
      panels.forEach(panel=>{ panel.hidden=panel.id!==tab.getAttribute('aria-controls'); });
      if(updateUrl){
        const url=new URL(window.location.href);
        url.searchParams.set('ad_day',String(day));
        window.history.pushState({andamMealDay:day},'',url.toString());
      }
    }
    // Trang quay lại từ Công thức/Kiến thức giữ URL ngày và vị trí cuộn.
    const scrollKey='andam_meal_scroll_v1:'+window.location.pathname;
    function remember(){
      try { sessionStorage.setItem(scrollKey,JSON.stringify({day:nav.querySelector('[aria-selected="true"]')?.dataset.day||'',y:Math.round(window.scrollY)})); }
      catch(e){}
    }
    document.addEventListener('click',event=>{
      const link=event.target.closest('a[href]');
      if(link&&(!link.target||link.target==='_self')&&!link.hasAttribute('download'))remember();
    });
    window.addEventListener('pagehide',remember);
    window.addEventListener('pageshow',event=>{
      const navigation=performance.getEntriesByType('navigation')[0];
      if(event.persisted||!navigation||navigation.type!=='back_forward')return;
      try{
        const data=JSON.parse(sessionStorage.getItem(scrollKey)||'null');
        if(!data||!Number.isFinite(data.y))return;
        // URL ad_day luôn là nguồn chính xác cho ngày đang chọn.
        requestAnimationFrame(()=>requestAnimationFrame(()=>{
          if(Math.abs(window.scrollY-data.y)>30)window.scrollTo(0,data.y);
        }));
      }catch(e){}
    });
    nav.addEventListener('click',event=>{
      const tab=event.target.closest('[role="tab"]');
      if(tab&&nav.contains(tab)) activate(tab.dataset.day,true);
    });
    nav.addEventListener('keydown',event=>{
      if(!['ArrowRight','ArrowLeft','Home','End'].includes(event.key))return;
      const current=tabs.findIndex(tab=>tab===document.activeElement);
      if(current<0)return;
      event.preventDefault();
      let next=current;
      if(event.key==='ArrowRight')next=(current+1)%tabs.length;
      if(event.key==='ArrowLeft')next=(current-1+tabs.length)%tabs.length;
      if(event.key==='Home')next=0;
      if(event.key==='End')next=tabs.length-1;
      activate(tabs[next].dataset.day,true);tabs[next].focus();
    });
    window.addEventListener('popstate',()=>{
      const params=new URLSearchParams(window.location.search);
      const value=params.get('ad_day');
      const found=tabs.find(tab=>tab.dataset.day===value);
      activate(found?value:tabs[0].dataset.day,false);
    });
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);
  else init();
})();

(function(){
  'use strict';
  function setup(){
    const config=window.AndamMealDetail;
    const bookmark=document.querySelector('[data-andam-meal-bookmark]');
    const share=document.querySelector('[data-andam-meal-share]');
    const toast=document.querySelector('.ad-meal-toast');
    let toastTimer;
    function notify(msg){ if(!toast)return;toast.textContent=msg;toast.hidden=false;clearTimeout(toastTimer);toastTimer=setTimeout(()=>{toast.hidden=true;},2600); }
    async function updateBookmark(intent){
      if(!config||!config.ajaxUrl||!config.nonce)throw Error('Chưa có cấu hình Bookmark.');
      const payload=new URLSearchParams({action:'andam_toggle_bookmark',nonce:config.nonce,post_id:bookmark.dataset.postId,intent:intent});
      const response=await fetch(config.ajaxUrl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:payload.toString()});
      const result=await response.json();
      if(!response.ok||!result.success)throw Error(result.data?.message||'Không thể cập nhật Bookmark.');
      bookmark.setAttribute('aria-pressed',String(!!result.data.saved));
      return !!result.data.saved;
    }
    if(bookmark){
      bookmark.addEventListener('click',async()=>{
        if(!config?.loggedIn){location.href=config?.loginUrl||'/ca-nhan/';return;}
        bookmark.disabled=true;
        try{const saved=await updateBookmark(bookmark.getAttribute('aria-pressed')==='true'?'remove':'save');notify(saved?'Đã lưu Thực đơn yêu thích.':'Đã bỏ lưu Thực đơn.');}
        catch(error){notify(error.message||'Không thể cập nhật Bookmark.');}
        finally{bookmark.disabled=false;}
      });
      const url=new URL(location.href);
      if(config?.loggedIn&&url.searchParams.get('andam_bookmark_after_login')===bookmark.dataset.postId){
        url.searchParams.delete('andam_bookmark_after_login');
        history.replaceState(history.state,'',url);
        updateBookmark('save').then(()=>notify('Đã lưu Thực đơn yêu thích.')).catch(()=>notify('Vui lòng nhấn Bookmark để lưu.'));
      }
    }
    if(share)share.addEventListener('click',async()=>{
      const url=share.dataset.url||location.href;const title=share.dataset.title||document.title;
      try{
        if(navigator.share)await navigator.share({title,url});
        else if(navigator.clipboard&&window.isSecureContext){await navigator.clipboard.writeText(url);notify('Đã sao chép liên kết Thực đơn.');}
        else{const input=document.createElement('textarea');input.value=url;input.style.position='fixed';input.style.opacity='0';document.body.appendChild(input);input.select();const ok=document.execCommand('copy');input.remove();notify(ok?'Đã sao chép liên kết Thực đơn.':'Không thể tự động sao chép.');}
      }catch(error){if(error.name!=='AbortError')notify('Không thể chia sẻ lúc này.');}
    });
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',setup);else setup();
})();
