(function(){
'use strict';
const cfg=window.AndamPersonal, list=document.querySelector('.ad-personal-saved-list');
const toast=document.querySelector('.ad-personal-toast');
if(!cfg || !list) return;
list.addEventListener('click',async function(event){
 const btn=event.target.closest('[data-andam-remove-bookmark]');if(!btn)return;
 btn.disabled=true;
 const body=new URLSearchParams({action:'andam_toggle_bookmark', nonce:cfg.nonce,post_id:btn.dataset.postId,intent:'remove'});
 try{
   const response=await fetch(cfg.ajaxUrl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:body.toString()});
   const result=await response.json();if(!response.ok||!result.success)throw new Error('Lỗi xóa');
   btn.closest('[data-saved-item]').remove();
   if(toast){toast.textContent='Đã bỏ lưu nội dung.';toast.hidden=false;setTimeout(()=>toast.hidden=true,2200);}
   if(!list.querySelector('[data-saved-item]'))window.location.reload();
 }catch(e){btn.disabled=false; if(toast){toast.textContent='Không thể bỏ lưu, hãy thử lại.';toast.hidden=false;}}
});
})();
/* Giữ popup +N giống thẻ danh sách Công thức. */
(function(){'use strict';
 const list=document.querySelector('.ad-personal-saved-list');if(!list)return;
 let dialog=null,origin=null;
 function close(){if(dialog)dialog.remove();if(origin)origin.setAttribute('aria-expanded','false');dialog=null;origin=null;}
 list.addEventListener('click',e=>{
  const button=e.target.closest('.ad-ra-ingredient-more');if(!button)return;e.preventDefault();
  if(button===origin){close();return;}close();const template=button.parentElement.querySelector('.ad-ra-ingredient-template');if(!template)return;
  dialog=document.createElement('div');dialog.className='ad-ra-ingredient-popover';dialog.setAttribute('role','dialog');dialog.setAttribute('aria-label','Các nguyên liệu trong công thức');
  dialog.innerHTML='<button class="ad-ra-ingredient-close" type="button" aria-label="Đóng">×</button><div class="ad-ra-ingredient-popover-body"></div>';
  dialog.querySelector('.ad-ra-ingredient-popover-body').innerHTML=template.innerHTML;document.body.appendChild(dialog);origin=button;button.setAttribute('aria-expanded','true');
  const r=button.getBoundingClientRect(),width=Math.min(340,window.innerWidth-24);
  dialog.style.width=width+'px';dialog.style.left=Math.max(12,Math.min(r.left,window.innerWidth-width-12))+'px';dialog.style.top=Math.max(12,Math.min(r.bottom+8,window.innerHeight-dialog.offsetHeight-12))+'px';
  dialog.querySelector('.ad-ra-ingredient-close').addEventListener('click',close);
 });
 document.addEventListener('pointerdown',e=>{if(dialog&&!dialog.contains(e.target)&&!e.target.closest('.ad-ra-ingredient-more'))close();});
 document.addEventListener('keydown',e=>{if(e.key==='Escape')close();});window.addEventListener('scroll',close,{passive:true});
})();
