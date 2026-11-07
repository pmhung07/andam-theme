<?php
/** 04.5A — Bookmark theo WP user và bảng nghiệp vụ đã có. */
defined('ABSPATH') || exit;
function andam_bookmark_table() {
    if (!function_exists('andam_db_table_names')) return '';
    $tables = andam_db_table_names();
    $table = $tables['bookmarks'] ?? '';
    return is_string($table) && preg_match('/^[A-Za-z0-9_]+$/', $table) ? $table : '';
}
function andam_bookmark_table_ready() {
    global $wpdb;
    $table = andam_bookmark_table();
    if (!$table) return false;
    $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
    if ($found !== $table) return false;
    $cols = $wpdb->get_col("SHOW COLUMNS FROM {$table}");
    return is_array($cols) && !array_diff(['user_id','post_id'], $cols);
}
function andam_bookmark_is_saved($user_id, $post_id) {
    global $wpdb;
    if (!$user_id || !$post_id || !andam_bookmark_table_ready()) return false;
    $table = andam_bookmark_table();
    return (bool) $wpdb->get_var($wpdb->prepare("SELECT 1 FROM {$table} WHERE user_id=%d AND post_id=%d LIMIT 1", $user_id, $post_id));
}
function andam_bookmark_ajax() {
    check_ajax_referer('andam_bookmarks_action', 'nonce');
    if (!is_user_logged_in()) wp_send_json_error(['message'=>'Ba mẹ cần đăng nhập để lưu nội dung.'], 401);
    if (!andam_bookmark_table_ready()) wp_send_json_error(['message'=>'Bảng Bookmark chưa đúng cấu trúc user_id/post_id.'], 500);
    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    $intent = isset($_POST['intent']) && is_string($_POST['intent']) ? sanitize_key(wp_unslash($_POST['intent'])) : '';
    if (!in_array($intent, ['save','remove'], true)) wp_send_json_error(['message'=>'Thao tác không hợp lệ.'], 400);
    if (!in_array(get_post_type($post_id), ['recipe','meal_plan','knowledge'], true) || get_post_status($post_id) !== 'publish') {
        wp_send_json_error(['message'=>'Nội dung không hợp lệ.'], 400);
    }
    global $wpdb;
    $table = andam_bookmark_table();
    $user_id = get_current_user_id();
    $saved = andam_bookmark_is_saved($user_id, $post_id);
    if ($intent === 'save' && !$saved) {
        $ok = $wpdb->insert($table, ['user_id'=>$user_id,'post_id'=>$post_id], ['%d','%d']);
        if ($ok === false) wp_send_json_error(['message'=>'Không thể lưu Bookmark.'], 500);
    }
    if ($intent === 'remove' && $saved) {
        $ok = $wpdb->delete($table, ['user_id'=>$user_id,'post_id'=>$post_id], ['%d','%d']);
        if ($ok === false) wp_send_json_error(['message'=>'Không thể bỏ lưu Bookmark.'], 500);
    }
    wp_send_json_success(['saved'=>$intent === 'save']);
}
add_action('wp_ajax_andam_toggle_bookmark', 'andam_bookmark_ajax');
function andam_bookmark_login_page_url($post_id) {
    $page = get_page_by_path('ca-nhan');
    $personal = $page && $page->post_status === 'publish' ? get_permalink($page) : home_url('/ca-nhan/');
    $target = get_permalink($post_id);
    return add_query_arg(['redirect_to'=>$target,'bookmark_id'=>$post_id], $personal);
}
function andam_bookmark_assets() {
    if (!is_singular('recipe')) return;
    wp_localize_script('andam-detail-interactions', 'AndamBookmark', [
        'ajaxUrl'=>admin_url('admin-ajax.php'),
        'nonce'=>wp_create_nonce('andam_bookmarks_action'),
        'loggedIn'=>is_user_logged_in(),
        'loginUrl'=>andam_bookmark_login_page_url(get_queried_object_id()),
    ]);
}
add_action('wp_enqueue_scripts', 'andam_bookmark_assets', 60);
function andam_bookmark_get_posts($user_id, $post_type) {
    if (!$user_id || !andam_bookmark_table_ready()) return [];
    global $wpdb;
    $table = andam_bookmark_table();
    $rows = $wpdb->get_col($wpdb->prepare(
        "SELECT p.ID FROM {$table} AS b INNER JOIN {$wpdb->posts} AS p ON p.ID=b.post_id WHERE b.user_id=%d AND p.post_type=%s AND p.post_status='publish' ORDER BY b.id DESC LIMIT 120",
        $user_id, $post_type
    ));
    return array_values(array_unique(array_map('absint', (array) $rows)));
}
function andam_bookmark_nocache_personal() {
    if (is_page('ca-nhan')) nocache_headers();
}
add_action('template_redirect', 'andam_bookmark_nocache_personal');
function andam_bookmark_personal_assets() {
    if (!is_page('ca-nhan')) return;
    $file = 'assets/css/personal.css'; $path=get_template_directory().'/'.$file;
    if (file_exists($path)) wp_enqueue_style('andam-personal',get_template_directory_uri().'/'.$file, ['andam-theme'], (string) filemtime($path));
    $js = 'assets/js/personal.js';$jpath=get_template_directory().'/'.$js;
    if (file_exists($jpath)) {
        wp_enqueue_script('andam-personal',get_template_directory_uri().'/'.$js, [], (string)filemtime($jpath),true);
        wp_localize_script('andam-personal','AndamPersonal',[
            'ajaxUrl'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('andam_bookmarks_action')]);
    }
}
add_action('wp_enqueue_scripts', 'andam_bookmark_personal_assets', 65);
