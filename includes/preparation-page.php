<?php
/** ĂN DẶM — 04.9: Trang Dụng cụ & Nguyên liệu cần thiết. */
defined('ABSPATH') || exit;

function andam_prep_page_url($tab = '') {
    $page = get_page_by_path('dung-cu-va-nguyen-lieu-can-thiet');
    if (!$page || $page->post_status !== 'publish') return '';
    $url = get_permalink($page);
    return $tab && in_array($tab, ['eat', 'cook', 'ingredients'], true)
        ? add_query_arg('ad_prep', $tab, $url) : $url;
}
function andam_prep_active_tab() {
    $raw = isset($_GET['ad_prep']) && is_scalar($_GET['ad_prep'])
        ? sanitize_key(wp_unslash($_GET['ad_prep'])) : '';
    return in_array($raw, ['eat', 'cook', 'ingredients'], true) ? $raw : 'eat';
}
function andam_prep_groups() {
    $value = get_option('andam_prep_equipment_groups', []);
    return is_array($value) ? $value : [];
}
function andam_prep_group_term($tab) {
    if (!in_array($tab, ['eat', 'cook'], true) || !taxonomy_exists('equipment_group')) return 0;
    $settings = andam_prep_groups();
    $term_id = absint($settings[$tab] ?? 0);
    return $term_id && term_exists($term_id, 'equipment_group') ? $term_id : 0;
}

/** Hai nhóm Dụng cụ dùng term equipment_group hiện có, không nhân đôi dữ liệu. */
function andam_prep_admin_menu() {
    add_theme_page('Nhóm Dụng cụ chuẩn bị', 'Nhóm Dụng cụ chuẩn bị', 'manage_options',
        'andam-prep-groups', 'andam_prep_admin_page');
}
add_action('admin_menu', 'andam_prep_admin_menu');

function andam_prep_admin_page() {
    if (!current_user_can('manage_options')) wp_die('Không có quyền.');
    $terms = taxonomy_exists('equipment_group') ? get_terms([
        'taxonomy' => 'equipment_group', 'hide_empty' => false, 'orderby' => 'name',
    ]) : [];
    if (is_wp_error($terms)) $terms = [];
    $settings = andam_prep_groups();
    ?>
    <div class="wrap">
        <h1>Nhóm Dụng cụ của trang Chuẩn bị</h1>
        <p>Trước tiên tạo hai nhóm trong taxonomy <strong>equipment_group</strong>, gắn Dụng cụ vào từng nhóm, rồi chọn nhóm tương ứng bên dưới.</p>
        <p>Trang chỉ hiển thị những mục đã có trong <strong>checklist Admin</strong>; danh mục dùng để chia các mục đó vào hai tab.</p>
        <?php if (isset($_GET['saved']) && $_GET['saved'] === '1') : ?>
            <div class="notice notice-success"><p>Đã lưu cấu hình.</p></div>
        <?php endif; ?>
        <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
            <input type="hidden" name="action" value="andam_prep_save_groups">
            <?php wp_nonce_field('andam_prep_save_groups'); ?>
            <table class="form-table">
                <?php foreach (['eat' => 'Dụng cụ hỗ trợ bé ăn', 'cook' => 'Dụng cụ chế biến và bảo quản'] as $key => $label) : ?>
                    <tr>
                        <th scope="row"><label for="ad-prep-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
                        <td><select name="groups[<?php echo esc_attr($key); ?>]" id="ad-prep-<?php echo esc_attr($key); ?>">
                            <option value="0">— Chưa chọn —</option>
                            <?php foreach ($terms as $term) : ?>
                                <option value="<?php echo esc_attr((string) $term->term_id); ?>" <?php selected(absint($settings[$key] ?? 0), $term->term_id); ?>><?php echo esc_html($term->name); ?></option>
                            <?php endforeach; ?>
                        </select></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <?php submit_button('Lưu nhóm Dụng cụ'); ?>
        </form>
        <p>Icon mở/đóng accordion được cấu hình tại <strong>Giao diện → Icon Trang chủ</strong>.</p>
    </div>
    <?php
}
function andam_prep_save_groups() {
    if (!current_user_can('manage_options')) wp_die('Không có quyền.');
    check_admin_referer('andam_prep_save_groups');
    $raw = isset($_POST['groups']) ? wp_unslash($_POST['groups']) : [];
    if (!is_array($raw)) wp_die('Cấu hình không hợp lệ.');
    $result = [];
    foreach (['eat', 'cook'] as $key) {
        $value = $raw[$key] ?? 0;
        if (!is_scalar($value)) wp_die('ID nhóm không hợp lệ.');
        $id = absint($value);
        if ($id && (!taxonomy_exists('equipment_group') || !term_exists($id, 'equipment_group'))) {
            wp_die('Nhóm Dụng cụ không hợp lệ.');
        }
        $result[$key] = $id;
    }
    if ($result['eat'] && $result['eat'] === $result['cook']) wp_die('Hai tab Dụng cụ phải chọn hai nhóm khác nhau.');
    update_option('andam_prep_equipment_groups', $result, false);
    wp_safe_redirect(add_query_arg('saved', '1', admin_url('themes.php?page=andam-prep-groups')));
    exit;
}
add_action('admin_post_andam_prep_save_groups', 'andam_prep_save_groups');

/** Chỉ lấy mục checklist đã Admin chọn, không tự hiển thị toàn bộ CPT. */
function andam_prep_checklist($tab) {
    if (!function_exists('andam_db_table_names')) return [];
    $map = andam_db_table_names();
    $table = $map['checklist_items'] ?? '';
    if (!$table || !preg_match('/^[A-Za-z0-9_]+$/D', $table)) return [];
    global $wpdb;
    $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
    if ($exists !== $table) return [];
    $columns = $wpdb->get_col("SHOW COLUMNS FROM `{$table}`", 0);
    if (!is_array($columns) || !in_array('object_id', $columns, true)) return [];
    $order_parts = [];
    if (in_array('sort_order', $columns, true)) $order_parts[] = 'sort_order ASC';
    if (in_array('id', $columns, true)) $order_parts[] = 'id ASC';
    $order = $order_parts ? ' ORDER BY ' . implode(', ', $order_parts) : '';
    $rows = $wpdb->get_results("SELECT * FROM `{$table}`{$order}");
    if ($wpdb->last_error || !is_array($rows)) return [];
    $term_id = $tab === 'ingredients' ? 0 : andam_prep_group_term($tab);
    if ($tab !== 'ingredients' && !$term_id) return [];
    $result = [];
    $seen = [];
    foreach ($rows as $row) {
        $id = absint($row->object_id ?? 0);
        if (!$id || isset($seen[$id]) || get_post_status($id) !== 'publish') continue;
        $type = get_post_type($id);
        if ($tab === 'ingredients' && $type !== 'ingredient') continue;
        if ($tab !== 'ingredients') {
            if ($type !== 'equipment' || !has_term($term_id, 'equipment_group', $id)) continue;
        }
        $seen[$id] = true;
        $result[] = [
            'id' => $id,
            'priority' => ($row->priority ?? '') === 'optional' ? 'optional' : 'recommended',
        ];
    }
    return $result;
}

function andam_prep_tabs() {
    return [
        'eat' => ['label' => 'Dụng cụ hỗ trợ bé ăn', 'icon' => 'prep_spoon'],
        'cook' => ['label' => 'Dụng cụ chế biến, bảo quản', 'icon' => 'prep_blender'],
        'ingredients' => ['label' => 'Nguyên liệu cần có', 'icon' => 'prep_jar'],
    ];
}
function andam_prep_entity_icon($post_id) {
    $id = function_exists('andam_entity_post_icon_id') ? absint(andam_entity_post_icon_id($post_id)) : 0;
    if ($id && wp_attachment_is_image($id)) return wp_get_attachment_image($id, 'thumbnail', false, ['alt' => '', 'loading' => 'lazy']);
    if (has_post_thumbnail($post_id)) return get_the_post_thumbnail($post_id, 'thumbnail', ['alt' => '', 'loading' => 'lazy']);
    return '';
}
function andam_prep_arrow_icon($kind) {
    $key = $kind === 'open' ? 'prep_expand' : 'prep_collapse';
    if (function_exists('andam_polish_icon')) {
        $custom = andam_polish_icon($key, 'ad-prep-arrow-img');
        if ($custom) return $custom;
    }
    return $kind === 'open'
        ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m4 9 8 8 8-8"/></svg>'
        : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M4 12h16"/></svg>';
}
/** Kiến thức được chỉ định cho đối tượng, bỏ qua bài chưa xuất bản. */
function andam_prep_knowledge($id) {
    if (function_exists('andam_ingredient_knowledge_links')) return andam_ingredient_knowledge_links($id, 6);
    return [];
}
function andam_prep_product($post_id) {
    if (function_exists('andam_detail_affiliate_product')) return andam_detail_affiliate_product($post_id);
    return null;
}
function andam_prep_render_product($post_id, $product = null) {
    // Cho phép module khác truyền sản phẩm đã kiểm tra; giữ hành vi cũ khi không truyền.
    if ($product === null) $product = andam_prep_product($post_id);
    if (!$product) return;
    $pid = absint($product['id'] ?? 0);
    $url = $product['url'] ?? '';
    if (!$pid || !$url) return;
    ?>
    <div class="ad-prep-product">
        <?php if (has_post_thumbnail($pid)) : ?>
            <?php echo get_the_post_thumbnail($pid, 'thumbnail', ['loading' => 'lazy', 'alt' => '']); ?>
        <?php endif; ?>
        <div class="ad-prep-product-copy">
            <span><?php echo esc_html(get_the_title($pid)); ?></span>
            <a class="ad-prep-product-button" target="_blank" rel="sponsored nofollow noopener noreferrer" href="<?php echo esc_url($url); ?>">
                <?php
                $icon = function_exists('andam_polish_icon') ? andam_polish_icon('recipe_product_link', 'ad-prep-product-icon') : '';
                echo $icon ?: '<span aria-hidden="true">↗</span>';
                ?>
                <span>Tham khảo sản phẩm</span>
            </a>
        </div>
    </div>
    <?php
}
function andam_prep_render_item($item, $number, $open = false) {
    $id = $item['id'];
    $priority = $item['priority'] === 'optional' ? 'Tùy nhu cầu' : 'Nên chuẩn bị';
    ?>
    <details class="ad-prep-item" <?php if ($open) echo 'open'; ?>>
        <summary class="ad-prep-item-summary">
            <span class="ad-prep-number"><?php echo esc_html((string) $number); ?></span>
            <span class="ad-prep-item-image" aria-hidden="true"><?php echo andam_prep_entity_icon($id); ?></span>
            <span class="ad-prep-item-label">
                <strong><?php echo esc_html(get_the_title($id)); ?></strong>
                <small><?php echo esc_html($priority); ?></small>
            </span>
            <span class="ad-prep-arrow" aria-hidden="true">
                <span class="ad-prep-arrow-open"><?php echo andam_prep_arrow_icon('open'); ?></span>
                <span class="ad-prep-arrow-closed"><?php echo andam_prep_arrow_icon('closed'); ?></span>
            </span>
        </summary>
        <div class="ad-prep-item-content">
            <?php
            // Chỉ dùng Excerpt Admin nhập, không lấy nội dung dài từ post_content.
            $excerpt = trim(wp_strip_all_tags(strip_shortcodes((string) get_post_field('post_excerpt', $id))));
            $detail_url = get_permalink($id);
            if ($excerpt !== '') {
                // Loại bỏ dấu chấm/chấm lửng cuối cũ trước khi thêm một dấu thống nhất.
                $excerpt = trim((string) preg_replace('/(?:\.{1,3}|…)+\s*$/u', '', $excerpt));
            }
            if ($excerpt !== '' || $detail_url) {
                echo '<p class="ad-prep-item-excerpt">';
                if ($excerpt !== '') echo esc_html($excerpt) . '…';
                if ($detail_url) {
                    if ($excerpt !== '') echo ' ';
                    echo '<a class="ad-prep-item-detail-link" href="' . esc_url($detail_url) . '">Xem chi tiết</a>';
                }
                echo '</p>';
            }
            $knowledge = andam_prep_knowledge($id);
            if ($knowledge) {
                echo '<div class="ad-prep-knowledge">';
                foreach ($knowledge as $knowledge_id) {
                    echo '<a href="' . esc_url(get_permalink($knowledge_id)) . '">' . esc_html(get_the_title($knowledge_id)) . '</a>';
                }
                echo '</div>';
            }
            andam_prep_render_product($id);
            ?>
        </div>
    </details>
    <?php
}
function andam_prep_assets() {
    if (!is_page('dung-cu-va-nguyen-lieu-can-thiet')) return;
    $relative = '/assets/css/preparation-page.css';
    $path = get_template_directory() . $relative;
    if (is_file($path)) wp_enqueue_style('andam-preparation-page', get_template_directory_uri() . $relative,
        ['andam-home-layout'], (string) filemtime($path));
}
add_action('wp_enqueue_scripts', 'andam_prep_assets', 85);
