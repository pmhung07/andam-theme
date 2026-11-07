<?php
/** 04.4C.1 — Video từ URL YouTube hoặc Facebook, không tải video lên server. */
defined('ABSPATH') || exit;

function andam_detail_validate_video_url($url) {
    $url = trim((string) $url);
    if ($url === '') return '';
    if (!wp_http_validate_url($url)) return '';
    $parts = wp_parse_url($url);
    if (!is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https') return '';
    $host = strtolower($parts['host'] ?? '');
    $allowed = ['youtube.com','www.youtube.com','m.youtube.com','youtu.be',
        'www.youtube-nocookie.com','facebook.com','www.facebook.com',
        'm.facebook.com','web.facebook.com','fb.watch','www.fb.watch'];
    return in_array($host, $allowed, true) ? esc_url_raw($url) : '';
}
function andam_detail_video_url($recipe_id) {
    return andam_detail_validate_video_url(get_post_meta($recipe_id, 'andam_recipe_video_url', true));
}
function andam_detail_video_embed($url) {
    $url = andam_detail_validate_video_url($url);
    if (!$url) return ['kind' => '', 'src' => '', 'original' => ''];
    $parts = wp_parse_url($url);
    $host = strtolower($parts['host'] ?? '');
    $path = trim($parts['path'] ?? '', '/');
    if (in_array($host, ['youtube.com','www.youtube.com','m.youtube.com','youtu.be','www.youtube-nocookie.com'], true)) {
        $id = '';
        if ($host === 'youtu.be') {
            $id = explode('/', $path)[0];
        } elseif (preg_match('~^(?:shorts|embed|live)/([A-Za-z0-9_-]{11})~', $path, $m)) {
            $id = $m[1];
        } elseif ($path === 'watch') {
            parse_str($parts['query'] ?? '', $q);
            $id = isset($q['v']) && is_string($q['v']) ? $q['v'] : '';
        }
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
            return ['kind'=>'youtube', 'src'=>'https://www.youtube-nocookie.com/embed/' . $id . '?autoplay=1&rel=0', 'original'=>$url];
        }
    }
    // Facebook chỉ nhúng khi nền tảng cho phép. Luôn cung cấp link gốc làm fallback.
    if (in_array($host, ['facebook.com','www.facebook.com','m.facebook.com','web.facebook.com'], true)) {
        return ['kind'=>'facebook','src'=>'https://www.facebook.com/plugins/video.php?href=' . rawurlencode($url) . '&show_text=false', 'original'=>$url];
    }
    return ['kind'=>'external','src'=>'','original'=>$url];
}
function andam_detail_video_box_register() {
    add_meta_box('andam-recipe-video-url', 'Đường dẫn video Công thức', 'andam_detail_video_box_render', 'recipe', 'side', 'default');
}
add_action('add_meta_boxes_recipe', 'andam_detail_video_box_register');
function andam_detail_video_box_render($post) {
    wp_nonce_field('andam_recipe_video_url_save', 'andam_recipe_video_url_nonce');
    $value = get_post_meta($post->ID, 'andam_recipe_video_url', true);
    echo '<p>Nhập URL HTTPS YouTube, YouTube Shorts hoặc Facebook Reels/video.</p>';
    echo '<input type="url" name="andam_recipe_video_url" style="width:100%" placeholder="https://..." value="' . esc_attr($value) . '">';
    echo '<p class="description">Một số Facebook Reels có thể hạn chế nhúng. Khi đó ba mẹ vẫn mở được video gốc.</p>';
}
function andam_detail_video_box_save($post_id) {
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id) || !current_user_can('edit_post', $post_id)) return;
    if (!isset($_POST['andam_recipe_video_url_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['andam_recipe_video_url_nonce'])), 'andam_recipe_video_url_save')) return;
    $raw = $_POST['andam_recipe_video_url'] ?? '';
    if (!is_string($raw)) return;
    $raw = trim(wp_unslash($raw));
    if ($raw === '') {
        delete_post_meta($post_id, 'andam_recipe_video_url');
        return;
    }
    $url = andam_detail_validate_video_url($raw);
    if ($url) update_post_meta($post_id, 'andam_recipe_video_url', $url);
}
add_action('save_post_recipe', 'andam_detail_video_box_save');
function andam_detail_interactions_assets() {
    if (!is_singular('recipe')) return;
    $path = get_template_directory() . '/assets/js/recipe-detail-interactions.js';
    if (file_exists($path)) wp_enqueue_script('andam-detail-interactions', get_template_directory_uri() . '/assets/js/recipe-detail-interactions.js', [], (string) filemtime($path), true);
}
add_action('wp_enqueue_scripts', 'andam_detail_interactions_assets', 50);
