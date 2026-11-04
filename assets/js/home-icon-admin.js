(function ($) {
    'use strict';
    $(document).on('click', '.andam-icon-choose', function (e) {
        e.preventDefault();
        const field = $(this).closest('.andam-icon-field');
        const frame = wp.media({ title: 'Chọn icon', button: { text: 'Sử dụng ảnh' }, library: { type: 'image' }, multiple: false });
        frame.on('select', function () {
            const image = frame.state().get('selection').first().toJSON();
            const source = image.sizes && image.sizes.thumbnail ? image.sizes.thumbnail.url : image.url;
            field.find('input[type=hidden]').val(image.id);
            field.find('.andam-icon-preview').empty().append($('<img>', { src: source, alt: '', css: { width: '56px', height: '56px', objectFit: 'contain' } }));
        });
        frame.open();
    });
    $(document).on('click', '.andam-icon-remove', function (e) {
        e.preventDefault();
        const field = $(this).closest('.andam-icon-field');
        field.find('input[type=hidden]').val('0');
        field.find('.andam-icon-preview').empty();
    });
})(jQuery);
