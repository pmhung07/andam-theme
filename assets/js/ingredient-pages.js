/* Sử dụng popover +N giống Trang Công thức, không yêu cầu AJAX filter của archive. */
(function(){'use strict';
 const root=document.querySelector('.ad-ingredient-recipe-list');if(!root)return;
 let popover=null,trigger=null;
 function close(){if(popover)popover.remove();popover=null;if(trigger)trigger.setAttribute('aria-expanded','false');trigger=null;}
 root.addEventListener('click',function(e){const button=e.target.closest('.ad-ra-ingredient-more');if(!button)return;e.preventDefault();
  if(trigger===button){close();return;}close();const template=button.parentElement.querySelector('.ad-ra-ingredient-template');if(!template)return;
  popover=document.createElement('div');popover.className='ad-ra-ingredient-popover';popover.setAttribute('role','dialog');popover.setAttribute('aria-label','Nguyên liệu trong công thức');
  popover.innerHTML='<button type="button" class="ad-ra-ingredient-close" aria-label="Đóng">×</button><div class="ad-ra-ingredient-popover-body"></div>';
  popover.querySelector('.ad-ra-ingredient-popover-body').innerHTML=template.innerHTML;document.body.appendChild(popover);trigger=button;button.setAttribute('aria-expanded','true');
  const rect=button.getBoundingClientRect(), width=Math.min(350,window.innerWidth-24);
  popover.style.position='fixed';popover.style.zIndex='1000';popover.style.width=width+'px';popover.style.left=Math.max(12,Math.min(rect.left,window.innerWidth-width-12))+'px';popover.style.top=Math.min(rect.bottom+8,window.innerHeight-popover.offsetHeight-12)+'px';
  popover.querySelector('button').addEventListener('click',close);
 });
 document.addEventListener('pointerdown',e=>{if(popover&&!popover.contains(e.target)&&!e.target.closest('.ad-ra-ingredient-more'))close();});
 document.addEventListener('keydown',e=>{if(e.key==='Escape')close();});window.addEventListener('scroll',close,{passive:true});
})();
