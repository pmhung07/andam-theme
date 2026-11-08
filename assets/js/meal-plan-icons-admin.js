(function($){
 'use strict';
 $(document).on('click','.ad-meal-icon-choose',function(event){
   event.preventDefault();
   const field=$(this).closest('.ad-meal-icon-field');
   const frame=wp.media({title:'Chọn icon Thực đơn',button:{text:'Dùng ảnh này'},library:{type:'image'},multiple:false});
   frame.on('select',function(){
     const item=frame.state().get('selection').first().toJSON();
     field.find('input[type="hidden"]').val(item.id);
     const url=(item.sizes&&item.sizes.thumbnail?item.sizes.thumbnail.url:item.url);
     field.find('.ad-meal-icon-preview').empty().append($('<img>',{src:url,alt:'',style:'max-width:55px;max-height:55px;object-fit:contain;'}));
   });
   frame.open();
 });
 $(document).on('click','.ad-meal-icon-remove',function(event){
   event.preventDefault();
   const field=$(this).closest('.ad-meal-icon-field');
   field.find('input[type="hidden"]').val('0');
   field.find('.ad-meal-icon-preview').empty();
 });
})(jQuery);
