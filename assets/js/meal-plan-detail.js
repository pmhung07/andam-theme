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
