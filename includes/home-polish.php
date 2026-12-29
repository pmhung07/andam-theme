<?php
/** Bài 04.2E: icon hình ảnh do Admin chọn, không sửa plugin andam-core. */
defined('ABSPATH') || exit;

function andam_polish_icon_settings() {
    $data = get_option('andam_home_icons', []);
    return is_array($data) ? $data : [];
}
function andam_polish_icon_id($key) {
    $data = andam_polish_icon_settings();
    return absint($data[$key] ?? 0);
}
function andam_polish_image($id, $class = '', $size = 'thumbnail') {
    $id = absint($id);
    if (!$id || !wp_attachment_is_image($id)) return '';
    return wp_get_attachment_image($id, $size, false, [
        'class' => $class, 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async'
    ]);
}
function andam_polish_icon($key, $class = 'ad-custom-icon') {
    return andam_polish_image(andam_polish_icon_id($key), $class);
}
function andam_polish_ingredient_icon($ingredient_id) {
    $id = function_exists('andam_entity_post_icon_id')
        ? andam_entity_post_icon_id($ingredient_id)
        : andam_polish_icon_id('ingredient_' . absint($ingredient_id));
    return andam_polish_image($id, 'ad-ingredient-icon');
}
function andam_polish_ingredient_label($ingredient_id, $name) {
    echo andam_polish_ingredient_icon($ingredient_id); // wp_get_attachment_image escapes attrs.
    echo '<span>' . esc_html($name) . '</span>';
}
function andam_polish_admin_menu() {
    add_theme_page('Icon Trang chủ', 'Icon Trang chủ', 'manage_options', 'andam-home-icons', 'andam_polish_admin_page');
}
add_action('admin_menu', 'andam_polish_admin_menu');

function andam_polish_icon_field($key, $label, $settings) {
    $id = absint($settings[$key] ?? 0);
    echo '<tr><th scope="row">' . esc_html($label) . '</th><td>';
    echo '<div class="andam-icon-field">';
    echo '<input type="hidden" name="icons[' . esc_attr($key) . ']" value="' . esc_attr((string)$id) . '">';
    echo '<span class="andam-icon-preview">' . andam_polish_image($id, '', 'thumbnail') . '</span> ';
    echo '<button type="button" class="button andam-icon-choose">Chọn ảnh</button> ';
    echo '<button type="button" class="button andam-icon-remove">Bỏ ảnh</button>';
    echo '</div></td></tr>';
}
function andam_polish_admin_page() {
    if (!current_user_can('manage_options')) wp_die('Không có quyền truy cập.');
    $settings = andam_polish_icon_settings();
    echo '<div class="wrap"><h1>Icon Trang chủ ĂN DẶM</h1>';
    echo '<p>Trang này chỉ quản lý icon của ba ô Chuẩn bị và thanh điều hướng Mobile. Icon Tháng tuổi, nhóm taxonomy, Nguyên liệu và Dụng cụ được quản lý trực tiếp ở trang sửa từng mục trong andam-core.</p>';
    if (isset($_GET['saved']) && $_GET['saved'] === '1') echo '<div class="notice notice-success"><p>Đã lưu icon Trang chủ.</p></div>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    echo '<input type="hidden" name="action" value="andam_home_save_icons">';
    wp_nonce_field('andam_home_save_icons');
    echo '<h2>Icon chung và ba ô Chuẩn bị</h2><table class="form-table">';
    andam_polish_icon_field('prep_spoon', 'Dụng cụ hỗ trợ bé ăn', $settings);
    andam_polish_icon_field('prep_blender', 'Chế biến và bảo quản', $settings);
    andam_polish_icon_field('prep_jar', 'Nguyên liệu cần có', $settings);
    echo '</table><h2>Icon mở/đóng danh sách Chuẩn bị</h2><table class="form-table">';
    andam_polish_icon_field('prep_expand', 'Mở mục — mũi tên xuống', $settings);
    andam_polish_icon_field('prep_collapse', 'Thu gọn mục — dấu trừ', $settings);
    echo '</table><h2>Icon cố định trong thẻ Công thức</h2><table class="form-table">';
    andam_polish_icon_field('recipe_meta_age', 'Tháng tuổi trong thẻ Công thức', $settings);
    andam_polish_icon_field('recipe_meta_meal', 'Bữa ăn trong thẻ Công thức', $settings);
    andam_polish_icon_field('recipe_meta_texture', 'Kết cấu trong thẻ Công thức', $settings);
    andam_polish_icon_field('recipe_product_link', 'Nút tham khảo sản phẩm dùng chung', $settings);
    echo '</table><h2>Icon Thông tin nhanh Nguyên liệu</h2><table class="form-table">';
    foreach (['start_age'=>'Độ tuổi bắt đầu sử dụng', 'nutrition_highlights'=>'Dinh dưỡng nổi bật', 'allergy_notice'=>'Thông tin dị ứng', 'cooking_methods'=>'Cách chế biến phổ biến'] as $key => $label) {
        andam_polish_icon_field('ingredient_fact_' . $key, $label, $settings);
    }
    echo '</table><h2>Icon thanh điều hướng Mobile</h2><table class="form-table">';
    foreach (['nav_home' => 'Trang chủ', 'nav_equipment' => 'Đồ dùng', 'nav_recipe' => 'Công thức', 'nav_calendar' => 'Thực đơn', 'nav_knowledge' => 'Kiến thức', 'nav_user' => 'Cá nhân'] as $key => $label) { andam_polish_icon_field($key, $label, $settings); }
    echo '</table><h2>Icon hành động dùng chung toàn website</h2><table class="form-table">';
    andam_polish_icon_field('action_bookmark', 'Bookmark mặc định', $settings);
    andam_polish_icon_field('action_bookmark_active', 'Bookmark đã lưu', $settings);
    andam_polish_icon_field('action_share', 'Chia sẻ', $settings);
    echo '</table>';
    submit_button('Lưu icon Trang chủ');
    echo '</form></div>';
}
function andam_polish_save_icons() {
    if (!current_user_can('manage_options')) wp_die('Không có quyền lưu.');
    check_admin_referer('andam_home_save_icons');
    $raw = isset($_POST['icons']) ? wp_unslash($_POST['icons']) : [];
    if (!is_array($raw)) wp_die('Dữ liệu không hợp lệ.');
    $allowed = ['prep_spoon', 'prep_blender', 'prep_jar', 'prep_expand', 'prep_collapse', 'recipe_product_link', 'nav_home', 'nav_equipment', 'nav_recipe', 'nav_calendar', 'nav_knowledge', 'nav_user', 'recipe_meta_age', 'recipe_meta_meal', 'recipe_meta_texture', 'action_bookmark', 'action_bookmark_active', 'action_share', 'ingredient_fact_start_age', 'ingredient_fact_nutrition_highlights', 'ingredient_fact_allergy_notice', 'ingredient_fact_cooking_methods'];
    $settings = andam_polish_icon_settings();
    foreach ($allowed as $key) {
        if (!array_key_exists($key, $raw)) continue;
        $value = $raw[$key];
        if (!is_scalar($value)) wp_die('Attachment ID không hợp lệ.');
        $id = absint($value);
        if ($id && !wp_attachment_is_image($id)) wp_die('Ảnh không hợp lệ ở trường ' . esc_html($key));
        if ($id) $settings[$key] = $id;
        else unset($settings[$key]);
    }
    update_option('andam_home_icons', $settings, false);
    wp_safe_redirect(add_query_arg('saved', '1', admin_url('themes.php?page=andam-home-icons')));
    exit;
}
add_action('admin_post_andam_home_save_icons', 'andam_polish_save_icons');
function andam_polish_admin_assets($hook) {
    if ($hook !== 'appearance_page_andam-home-icons') return;
    wp_enqueue_media();
    $file = '/assets/js/home-icon-admin.js';
    wp_enqueue_script('andam-home-icon-admin', get_template_directory_uri() . $file, ['jquery'], (string) filemtime(get_template_directory() . $file), true);
}
add_action('admin_enqueue_scripts', 'andam_polish_admin_assets');
function andam_polish_enqueue() {
    $file = '/assets/css/home-polish.css';
    $path = get_template_directory() . $file;
    if (!file_exists($path)) return;
    // Chạy cuối để đè CSS nền và CSS trang chủ trước đây.
    wp_enqueue_style('andam-home-polish', get_template_directory_uri() . $file, ['andam-home-layout'], (string) filemtime($path));
    if (is_front_page()) {
        $script = '/assets/js/home-popover.js';
        $script_path = get_template_directory() . $script;
        if (file_exists($script_path)) wp_enqueue_script('andam-home-popover', get_template_directory_uri() . $script, [], (string) filemtime($script_path), true);
    }
}
add_action('wp_enqueue_scripts', 'andam_polish_enqueue', 50);

/** Đè bố cục chip Tháng tuổi và ô Thực đơn sau CSS 04.2E. */
function andam_polish_042f_enqueue() {
    if (!is_front_page()) return;
    $file = '/assets/css/home-042f.css';
    $path = get_template_directory() . $file;
    if (!file_exists($path)) return;
    wp_enqueue_style(
        'andam-home-042f',
        get_template_directory_uri() . $file,
        ['andam-home-polish'],
        (string) filemtime($path)
    );
}
add_action('wp_enqueue_scripts', 'andam_polish_042f_enqueue', 60);

/** Dùng chung icon điều khiển; trạng thái lấy từ aria-pressed, không phụ thuộc module. */
function andam_action_icon($kind) {
    $fallback = $kind === 'share'
        ? '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 4l7 7-7 7M20 11H9a5 5 0 0 0-5 5v3"/></svg>'
        : '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18l-7-5-7 5z"/></svg>';
    if ($kind === 'share') {
        $icon = andam_polish_icon('action_share', 'ad-action-image');
        return $icon ?: $fallback;
    }
    $normal = andam_polish_icon('action_bookmark', 'ad-action-image ad-action-default');
    $active = andam_polish_icon('action_bookmark_active', 'ad-action-image ad-action-active');
    if (!$normal && !$active) return $fallback;
    return '<span class="ad-action-icon-pair">' . ($normal ?: $fallback) . ($active ?: ($normal ?: $fallback)) . '</span>';
}

/** Trang Cá nhân tái sử dụng đúng CSS thẻ Công thức, Thực đơn và Kiến thức. */
function andam_personal_archive_card_styles() {
    if (!is_page('ca-nhan')) return;
    foreach (['recipe-archive.css', 'meal-plan-archive.css', 'knowledge-archive.css'] as $file) {
        $relative = '/assets/css/' . $file;
        $path = get_template_directory() . $relative;
        if (!file_exists($path)) continue;
        wp_enqueue_style('andam-personal-card-' . sanitize_title($file), get_template_directory_uri() . $relative,
            ['andam-personal'], (string) filemtime($path));
    }
}
add_action('wp_enqueue_scripts', 'andam_personal_archive_card_styles', 98);
