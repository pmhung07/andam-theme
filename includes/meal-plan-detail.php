<?php
/**
 * ĂN DẶM — Bài 04.7B: Thực đơn chi tiết (chỉ đọc).
 * Không thay đổi database hoặc module lưu Thực đơn trong plugin.
 */
defined('ABSPATH') || exit;

function andam_meal_detail_table($key) {
    if (!function_exists('andam_db_table_names')) return '';
    $tables = andam_db_table_names();
    $table = $tables[$key] ?? '';
    return is_string($table) && preg_match('/^[A-Za-z0-9_]+$/', $table) ? $table : '';
}

function andam_meal_detail_columns($table) {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    if (!$table || !preg_match('/^[A-Za-z0-9_]+$/', $table)) return [];
    global $wpdb;
    $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
    if ($exists !== $table) return $cache[$table] = [];
    $rows = $wpdb->get_col("SHOW COLUMNS FROM `{$table}`", 0);
    return $cache[$table] = (is_array($rows) && $wpdb->last_error === '' ? $rows : []);
}

function andam_meal_detail_ready($key, $required) {
    $table = andam_meal_detail_table($key);
    return $table && !array_diff($required, andam_meal_detail_columns($table)) ? $table : '';
}

/** Lấy ngày/bữa/món từ đúng quan hệ nghiệp vụ và thứ tự biên tập. */
function andam_meal_detail_days($post_id) {
    global $wpdb;
    $days_table = andam_meal_detail_ready('meal_days', ['id','meal_plan_id','day_number']);
    $slots_table = andam_meal_detail_ready('meal_slots', ['id','meal_day_id','label','sort_order']);
    $items_table = andam_meal_detail_ready('meal_items', ['id','meal_slot_id','object_type','object_id','sort_order']);
    if (!$days_table || !$slots_table || !$items_table) return [];

    $days = $wpdb->get_results($wpdb->prepare(
        "SELECT id,day_number FROM `{$days_table}` WHERE meal_plan_id = %d ORDER BY day_number ASC,id ASC", $post_id
    ), ARRAY_A);
    if (!is_array($days) || $wpdb->last_error) return [];

    foreach ($days as &$day) {
        $day['slots'] = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM `{$slots_table}` WHERE meal_day_id=%d ORDER BY sort_order ASC,id ASC", (int)$day['id']
        ), ARRAY_A);
        if (!is_array($day['slots']) || $wpdb->last_error) $day['slots'] = [];
        foreach ($day['slots'] as &$slot) {
            $slot['items'] = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM `{$items_table}` WHERE meal_slot_id=%d ORDER BY sort_order ASC,id ASC", (int)$slot['id']
            ), ARRAY_A);
            if (!is_array($slot['items']) || $wpdb->last_error) $slot['items'] = [];
        }
        unset($slot);
    }
    unset($day);
    return $days;
}

function andam_meal_detail_day_knowledge($day_id) {
    global $wpdb;
    $table = andam_meal_detail_ready('meal_day_knowledge', ['meal_day_id','knowledge_id']);
    if (!$table) return [];
    $columns = andam_meal_detail_columns($table);
    $order = in_array('sort_order', $columns, true) ? 'sort_order ASC,' : '';
    $ids = $wpdb->get_col($wpdb->prepare(
        "SELECT knowledge_id FROM `{$table}` WHERE meal_day_id=%d ORDER BY {$order} knowledge_id ASC", $day_id
    ));
    if (!is_array($ids) || $wpdb->last_error) return [];
    return array_values(array_unique(array_map('absint', $ids)));
}

function andam_meal_detail_item_object($item) {
    $kind = (string)($item['object_type'] ?? '');
    // Món 'custom' không có bài CPT đích.
    if (!in_array($kind, ['recipe','ingredient'], true)) return null;
    $id = absint($item['object_id'] ?? 0);
    return $id && get_post_type($id) === $kind && get_post_status($id) === 'publish' ? get_post($id) : null;
}

function andam_meal_detail_item_image($item, $post) {
    $image_id = absint($item['image_id'] ?? 0);
    if ($image_id && wp_attachment_is_image($image_id)) {
        return wp_get_attachment_image($image_id, 'thumbnail', false, ['loading'=>'lazy','decoding'=>'async','alt'=>'']);
    }
    if ($post && has_post_thumbnail($post->ID)) {
        return get_the_post_thumbnail($post->ID, 'thumbnail', ['loading'=>'lazy','decoding'=>'async','alt'=>'']);
    }
    if ($post && function_exists('andam_entity_post_icon_id')) {
        $id = absint(andam_entity_post_icon_id($post->ID));
        if ($id) return wp_get_attachment_image($id, 'thumbnail', false, ['alt'=>'','loading'=>'lazy']);
    }
    return '<span class="ad-meal-detail-item-fallback" aria-hidden="true">🍽</span>';
}

/** Ưu tiên Affiliate của món ăn kèm (nếu có) — không tạo URL ngoài dữ liệu. */
function andam_meal_detail_item_affiliate($item, $post) {
    if (!$post || !function_exists('andam_detail_affiliate_product')) return null;
    if ($post->post_type !== 'ingredient') return null;
    return andam_detail_affiliate_product($post->ID);
}

function andam_meal_detail_icon($key, $fallback) {
    $settings = get_option('andam_meal_detail_icons', []);
    $id = is_array($settings) ? absint($settings[$key] ?? 0) : 0;
    if ($id && wp_attachment_is_image($id)) {
        return wp_get_attachment_image($id, 'thumbnail', false, ['class'=>'ad-meal-detail-icon-image','alt'=>'','loading'=>'lazy']);
    }
    if (function_exists('andam_ui_icon') && $fallback === 'calendar') return andam_ui_icon('calendar');
    return '<span aria-hidden="true" class="ad-meal-detail-icon-fallback">' . esc_html($fallback === 'utensils' ? '🍴' : '▦') . '</span>';
}

/** Tránh các bài Kiến thức xuất hiện hai lần trong cùng Ngày. */
function andam_meal_detail_knowledge_for_day($day) {
    $seen = [];
    // Knowledge gắn trên món được hiển thị trực tiếp dưới món; không lặp lại cuối ngày.
    foreach ($day['slots'] as $slot) {
        foreach ($slot['items'] as $item) {
            $id = absint($item['knowledge_id'] ?? 0);
            if ($id && get_post_type($id) === 'knowledge' && get_post_status($id) === 'publish') $seen[$id] = true;
        }
    }
    $result = [];
    foreach (andam_meal_detail_day_knowledge((int)$day['id']) as $id) {
        if (isset($seen[$id]) || get_post_type($id) !== 'knowledge' || get_post_status($id) !== 'publish') continue;
        $result[] = $id;
        $seen[$id] = true;
    }
    return $result;
}

/** Thẻ Kiến thức dùng chung của module Kiến thức, nếu đã có. */
function andam_meal_detail_render_knowledge($post_id) {
    $url = get_permalink($post_id);
    if (function_exists('andam_knowledge_render_card')) {
        andam_knowledge_render_card($post_id);
        return;
    }
    ?>
    <article class="ad-meal-detail-knowledge-card">
        <h3><a href="<?php echo esc_url($url); ?>"><?php echo esc_html(get_the_title($post_id)); ?></a></h3>
        <?php $excerpt = get_the_excerpt($post_id); if ($excerpt !== '') : ?>
            <p><?php echo esc_html(wp_trim_words($excerpt, 23, '…')); ?></p>
        <?php endif; ?>
        <?php if (function_exists('andam_knowledge_detail_render_tags')) andam_knowledge_detail_render_tags($post_id); ?>
    </article>
    <?php
}

/** Icon tùy chỉnh cho hai vị trí thuộc Thực đơn: menu riêng của module. */
function andam_meal_detail_icon_menu() {
    add_theme_page('Icon Thực đơn', 'Icon Thực đơn', 'manage_options', 'andam-meal-icons', 'andam_meal_detail_icon_admin');
}
add_action('admin_menu', 'andam_meal_detail_icon_menu');

function andam_meal_detail_icon_admin() {
    if (!current_user_can('manage_options')) wp_die('Không có quyền truy cập.');
    $settings = get_option('andam_meal_detail_icons', []);
    if (!is_array($settings)) $settings = [];
    ?>
    <div class="wrap"><h1>Icon Thực đơn</h1>
        <p>Ảnh từ Media Library, áp dụng chung cho Trang danh sách và Trang chi tiết Thực đơn.</p>
        <?php if (isset($_GET['saved']) && $_GET['saved'] === '1') : ?><div class="notice notice-success"><p>Đã lưu icon.</p></div><?php endif; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="andam_save_meal_icons">
            <?php wp_nonce_field('andam_save_meal_icons'); ?>
            <table class="form-table"><tbody>
            <?php foreach (['duration'=>'Icon Thực đơn X ngày','slot'=>'Icon các Bữa trong ngày'] as $key=>$label) :
                $id = absint($settings[$key] ?? 0); ?>
                <tr><th scope="row"><?php echo esc_html($label); ?></th><td>
                    <div class="ad-meal-icon-field">
                        <input type="hidden" name="icons[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr((string)$id); ?>">
                        <span class="ad-meal-icon-preview"><?php if ($id) echo wp_get_attachment_image($id,'thumbnail'); ?></span>
                        <button type="button" class="button ad-meal-icon-choose">Chọn ảnh</button>
                        <button type="button" class="button ad-meal-icon-remove">Bỏ ảnh</button>
                    </div>
                </td></tr>
            <?php endforeach; ?>
            </tbody></table><?php submit_button('Lưu icon Thực đơn'); ?>
        </form>
    </div>
    <?php
}
function andam_meal_detail_save_icons() {
    if (!current_user_can('manage_options')) wp_die('Không có quyền.');
    check_admin_referer('andam_save_meal_icons');
    $input = isset($_POST['icons']) ? wp_unslash($_POST['icons']) : [];
    if (!is_array($input)) wp_die('Dữ liệu icon không hợp lệ.');
    $settings = get_option('andam_meal_detail_icons', []);
    if (!is_array($settings)) $settings = [];
    foreach (['duration','slot'] as $key) {
        if (!array_key_exists($key, $input) || !is_scalar($input[$key])) continue;
        $id = absint($input[$key]);
        if ($id && !wp_attachment_is_image($id)) wp_die('Ảnh không hợp lệ.');
        if ($id) $settings[$key] = $id;
        else unset($settings[$key]);
    }
    update_option('andam_meal_detail_icons', $settings, false);
    wp_safe_redirect(add_query_arg('saved','1',admin_url('themes.php?page=andam-meal-icons')));
    exit;
}
add_action('admin_post_andam_save_meal_icons','andam_meal_detail_save_icons');

function andam_meal_detail_enqueue() {
    $directory = get_template_directory();
    $uri = get_template_directory_uri();
    if (is_singular('meal_plan')) {
        foreach (['assets/css/meal-plan-detail.css', 'assets/js/meal-plan-detail.js'] as $file) {
            if (!file_exists($directory . '/' . $file)) continue;
            if (str_ends_with($file, '.css')) {
                wp_enqueue_style('andam-meal-detail', $uri . '/' . $file, ['andam-theme'], (string)filemtime($directory . '/' . $file));
            } else {
                wp_enqueue_script('andam-meal-detail', $uri . '/' . $file, [], (string)filemtime($directory . '/' . $file), true);
            }
        }
        wp_localize_script('andam-meal-detail', 'AndamMealDetail', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('andam_bookmarks_action'),
            'loggedIn' => is_user_logged_in(),
            'loginUrl' => function_exists('andam_bookmark_login_page_url')
                ? andam_bookmark_login_page_url(get_queried_object_id())
                : home_url('/ca-nhan/'),
        ]);
    }
}
add_action('wp_enqueue_scripts', 'andam_meal_detail_enqueue', 35);
function andam_meal_detail_enqueue_admin($hook) {
    if ($hook !== 'appearance_page_andam-meal-icons') return;
    wp_enqueue_media();
    $file = 'assets/js/meal-plan-icons-admin.js';
    $path = get_template_directory() . '/' . $file;
    if (file_exists($path)) wp_enqueue_script('andam-meal-icons-admin', get_template_directory_uri() . '/' . $file, ['jquery'], (string)filemtime($path), true);
}
add_action('admin_enqueue_scripts','andam_meal_detail_enqueue_admin');
