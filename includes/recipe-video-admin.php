<?php
/** Bài 04.4C — Video tự tải từ Media Library, không đoán meta key cũ. */
defined('ABSPATH') || exit;

function andam_detail_video_id($recipe_id) {
    $id = absint(get_post_meta($recipe_id, 'andam_recipe_video_attachment_id', true));
    if (!$id || get_post_type($id) !== 'attachment') return 0;
    $mime = (string) get_post_mime_type($id);
    return in_array($mime, ['video/mp4','video/webm','video/ogg'], true) ? $id : 0;
}
function andam_detail_video_url($recipe_id) {
    $id = andam_detail_video_id($recipe_id);
    $url = $id ? wp_get_attachment_url($id) : '';
    return $url ? esc_url_raw($url) : '';
}
function andam_detail_video_box_register() {
    add_meta_box('andam-recipe-video', 'Video Công thức (Media Library)',
        'andam_detail_video_box_render', 'recipe', 'side', 'default');
}
add_action('add_meta_boxes_recipe', 'andam_detail_video_box_register');
function andam_detail_video_box_render($post) {
    $id = andam_detail_video_id($post->ID);
    wp_nonce_field('andam_recipe_video_save', 'andam_recipe_video_nonce');
    echo '<p>Chọn file MP4, WebM hoặc Ogg đã tải lên Media Library.</p>';
    echo '<input type="hidden" id="andam-recipe-video-id" name="andam_recipe_video_attachment_id" value="' . esc_attr($id) . '">';
    echo '<p id="andam-recipe-video-name">' . esc_html($id ? basename((string) get_attached_file($id)) : 'Chưa chọn video') . '</p>';
    echo '<p><button type="button" class="button" id="andam-recipe-video-pick">Chọn video</button> ';
    echo '<button type="button" class="button" id="andam-recipe-video-remove">Bỏ video</button></p>';
}
function andam_detail_video_box_save($post_id) {
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id)) return;
    if (!isset($_POST['andam_recipe_video_nonce']) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['andam_recipe_video_nonce'])), 'andam_recipe_video_save') ||
        !current_user_can('edit_post', $post_id)) return;
    $raw = $_POST['andam_recipe_video_attachment_id'] ?? '0';
    $id = is_scalar($raw) ? absint($raw) : 0;
    if (!$id) {
        delete_post_meta($post_id, 'andam_recipe_video_attachment_id');
        return;
    }
    if (get_post_type($id) !== 'attachment' ||
        !in_array(get_post_mime_type($id), ['video/mp4','video/webm','video/ogg'], true)) return;
    update_post_meta($post_id, 'andam_recipe_video_attachment_id', $id);
}
add_action('save_post_recipe', 'andam_detail_video_box_save');
function andam_detail_video_admin_assets($hook) {
    if (!in_array($hook, ['post.php','post-new.php'], true)) return;
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'recipe') return;
    wp_enqueue_media();
    $path = get_template_directory() . '/assets/js/recipe-video-admin.js';
    if (file_exists($path)) wp_enqueue_script('andam-recipe-video-admin',
        get_template_directory_uri() . '/assets/js/recipe-video-admin.js', ['jquery'], (string) filemtime($path), true);
}
add_action('admin_enqueue_scripts', 'andam_detail_video_admin_assets');
function andam_detail_interactions_assets() {
    if (!is_singular('recipe')) return;
    $path = get_template_directory() . '/assets/js/recipe-detail-interactions.js';
    if (file_exists($path)) wp_enqueue_script('andam-detail-interactions',
        get_template_directory_uri() . '/assets/js/recipe-detail-interactions.js', [], (string) filemtime($path), true);
}
add_action('wp_enqueue_scripts', 'andam_detail_interactions_assets', 50);
