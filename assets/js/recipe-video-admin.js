(function ($) {
  'use strict';
  $(function () {
    const input = $('#andam-recipe-video-id');
    const name = $('#andam-recipe-video-name');
    if (!input.length || !window.wp || !wp.media) return;
    let frame;
    $('#andam-recipe-video-pick').on('click', function (event) {
      event.preventDefault();
      if (!frame) {
        frame = wp.media({title: 'Chọn video Công thức', library: {type: 'video'}, button: {text:'Sử dụng video'}, multiple: false});
        frame.on('select', function () {
          const item = frame.state().get('selection').first();
          if (!item) return;
          input.val(item.get('id'));
          name.text(item.get('filename') || 'Đã chọn video');
        });
      }
      frame.open();
    });
    $('#andam-recipe-video-remove').on('click', function (event) {
      event.preventDefault();
      input.val('0');
      name.text('Chưa chọn video');
    });
  });
})(jQuery);
