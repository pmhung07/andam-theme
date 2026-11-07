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