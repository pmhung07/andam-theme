<?php
/**
 * ĂN DẶM — Bài 05.1: Kiểm tra tích hợp giao diện (chỉ đọc).
 * Không gọi HTTP, không ghi DB, không thay thế công cụ kiểm tra DB của andam-core.
 */
defined('ABSPATH') || exit;

function andam_integration_audit_menu() {
    add_management_page(
        'Kiểm tra tích hợp ĂN DẶM',
        'Tích hợp ĂN DẶM',
        'manage_options',
        'andam-integration-audit',
        'andam_integration_audit_page'
    );
}
add_action('admin_menu', 'andam_integration_audit_menu');

/** Trả về một dòng kết quả, không sửa bất kỳ dữ liệu nào. */
function andam_integration_audit_item($group, $label, $state, $detail = '', $url = '') {
    return [
        'group' => $group,
        'label' => $label,
        'state' => $state, // ok | warning | error
        'detail' => $detail,
        'url' => $url,
    ];
}

function andam_integration_audit_results() {
    $results = [];
    $add = static function ($group, $label, $state, $detail = '', $url = '') use (&$results) {
        $results[] = andam_integration_audit_item($group, $label, $state, $detail, $url);
    };

    $theme = get_template_directory();
    $files = [
        'Trang chủ' => 'front-page.php',
        'Danh sách Công thức' => 'archive-recipe.php',
        'Chi tiết Công thức' => 'single-recipe.php',
        'Danh sách Kiến thức' => 'archive-knowledge.php',
        'Chi tiết Kiến thức' => 'single-knowledge.php',
        'Kiến thức theo chủ đề' => 'taxonomy-knowledge_topic.php',
        'Danh sách Thực đơn' => 'archive-meal_plan.php',
        'Chi tiết Thực đơn' => 'single-meal_plan.php',
        'Danh sách Nguyên liệu' => 'archive-ingredient.php',
        'Chi tiết Nguyên liệu' => 'single-ingredient.php',
        'Trang Cá nhân' => 'page-ca-nhan.php',
        'Trang Chuẩn bị' => 'page-dung-cu-va-nguyen-lieu-can-thiet.php',
    ];
    foreach ($files as $label => $path) {
        $exists = is_file($theme . '/' . $path);
        $add('Template', $label, $exists ? 'ok' : 'error', $path);
    }

    $assets = [
        'CSS Công thức' => 'assets/css/recipe-archive.css',
        'CSS Công thức chi tiết' => 'assets/css/recipe-detail.css',
        'CSS Kiến thức' => 'assets/css/knowledge-archive.css',
        'CSS Thực đơn' => 'assets/css/meal-plan-archive.css',
        'CSS Thực đơn chi tiết' => 'assets/css/meal-plan-detail.css',
        'CSS Nguyên liệu' => 'assets/css/ingredient-pages.css',
        'CSS Chuẩn bị' => 'assets/css/preparation-page.css',
        'JS lọc Công thức' => 'assets/js/recipe-archive.js',
        'JS lọc Trang chủ' => 'assets/js/home-recipes.js',
        'JS Thực đơn theo ngày' => 'assets/js/meal-plan-detail.js',
    ];
    foreach ($assets as $label => $path) {
        $exists = is_file($theme . '/' . $path);
        $add('Tài nguyên', $label, $exists ? 'ok' : 'warning', $path);
    }

    $post_types = ['recipe' => 'Công thức', 'knowledge' => 'Kiến thức', 'meal_plan' => 'Thực đơn', 'ingredient' => 'Nguyên liệu', 'equipment' => 'Dụng cụ'];
    foreach ($post_types as $type => $label) {
        if (!post_type_exists($type)) {
            $add('Dữ liệu', $label, 'error', 'Chưa đăng ký CPT ' . $type);
            continue;
        }
        $counts = wp_count_posts($type);
        $published = $counts && isset($counts->publish) ? (int) $counts->publish : 0;
        $add('Dữ liệu', $label, $published > 0 ? 'ok' : 'warning', $published . ' nội dung đã xuất bản');
    }

    $taxonomies = [
        'age_month' => 'Tháng tuổi',
        'meal_type' => 'Bữa ăn',
        'texture' => 'Kết cấu',
        'ingredient_group' => 'Nhóm Nguyên liệu',
        'equipment_group' => 'Nhóm Dụng cụ',
        'knowledge_topic' => 'Chủ đề Kiến thức',
    ];
    foreach ($taxonomies as $tax => $label) {
        if (!taxonomy_exists($tax)) {
            $add('Taxonomy', $label, 'warning', 'Không tìm thấy taxonomy ' . $tax . '; kiểm tra tên thực tế trong andam-core.');
            continue;
        }
        $count = wp_count_terms(['taxonomy' => $tax, 'hide_empty' => false]);
        $count = is_wp_error($count) ? 0 : (int) $count;
        $add('Taxonomy', $label, $count ? 'ok' : 'warning', $count . ' term');
    }

    $pages = [
        'Cá nhân' => 'ca-nhan',
        'Dụng cụ và Nguyên liệu cần thiết' => 'dung-cu-va-nguyen-lieu-can-thiet',
    ];
    foreach ($pages as $label => $slug) {
        $page = get_page_by_path($slug);
        $published = $page && $page->post_status === 'publish';
        $add('Điều hướng', $label, $published ? 'ok' : 'error', '/' . $slug . '/', $published ? get_permalink($page->ID) : '');
    }

    foreach (['recipe' => 'Công thức', 'knowledge' => 'Kiến thức', 'meal_plan' => 'Thực đơn', 'ingredient' => 'Nguyên liệu'] as $type => $label) {
        $object = get_post_type_object($type);
        $url = $object && !empty($object->has_archive) ? get_post_type_archive_link($type) : '';
        $add('Điều hướng', 'Danh sách ' . $label, $url ? 'ok' : 'warning', $url ? 'Có URL archive' : 'CPT chưa có archive công khai', $url ?: '');
    }

    $featured = get_option('andam_home_featured_recipes', []);
    $featured = is_array($featured) ? array_values(array_unique(array_filter(array_map('absint', $featured)))) : [];
    $valid_featured = 0;
    foreach ($featured as $id) {
        if (get_post_type($id) === 'recipe' && get_post_status($id) === 'publish') ++$valid_featured;
    }
    $add('Biên tập', 'Công thức mặc định Trang chủ', $valid_featured > 0 && $valid_featured === count($featured) ? 'ok' : 'warning', $valid_featured . '/6 Công thức hợp lệ (tối đa 6)');

    $ingredients = get_option('andam_home_ingredient_ids', []);
    $ingredients = is_array($ingredients) ? array_values(array_unique(array_filter(array_map('absint', $ingredients)))) : [];
    $valid_ingredients = 0;
    foreach ($ingredients as $id) {
        if (get_post_type($id) === 'ingredient' && get_post_status($id) === 'publish') ++$valid_ingredients;
    }
    $add('Biên tập', 'Chip Nguyên liệu Trang chủ', $valid_ingredients && $valid_ingredients === count($ingredients) ? 'ok' : 'warning', $valid_ingredients . '/' . count($ingredients) . ' Nguyên liệu hợp lệ');

    $groups = get_option('andam_prep_equipment_groups', []);
    $groups = is_array($groups) ? $groups : [];
    foreach (['eat' => 'Hỗ trợ bé ăn', 'cook' => 'Chế biến và bảo quản'] as $key => $label) {
        $id = absint($groups[$key] ?? 0);
        $valid = $id && taxonomy_exists('equipment_group') && term_exists($id, 'equipment_group');
        $add('Biên tập', 'Nhóm Dụng cụ: ' . $label, $valid ? 'ok' : 'warning', $valid ? 'Term ID: ' . $id : 'Chưa chọn term hợp lệ');
    }
    if (absint($groups['eat'] ?? 0) && absint($groups['eat'] ?? 0) === absint($groups['cook'] ?? 0)) {
        $add('Biên tập', 'Hai nhóm Dụng cụ độc lập', 'error', 'Hai tab hiện trỏ tới cùng một term.');
    }

    $icons = get_option('andam_home_icons', []);
    $icons = is_array($icons) ? $icons : [];
    $icon_count = 0;
    $broken_icons = [];
    foreach ($icons as $key => $attachment) {
        $id = absint($attachment);
        if (!$id) continue;
        if (wp_attachment_is_image($id)) ++$icon_count;
        else $broken_icons[] = sanitize_key((string) $key);
    }
    $add('Biên tập', 'Icon tùy chỉnh dùng chung', $broken_icons ? 'warning' : 'ok', $icon_count . ' ảnh hợp lệ' . ($broken_icons ? '; icon lỗi: ' . implode(', ', array_slice($broken_icons, 0, 8)) : ''));

    if (!function_exists('andam_db_table_names')) {
        $add('Tích hợp', 'Bảng nghiệp vụ andam-core', 'error', 'Không tìm thấy andam_db_table_names().');
    } else {
        global $wpdb;
        $map = andam_db_table_names();
        foreach (['recipe_ingredients', 'meal_days', 'meal_slots', 'meal_items', 'meal_day_knowledge', 'checklist_items', 'bookmarks'] as $key) {
            $table = isset($map[$key]) && is_string($map[$key]) ? $map[$key] : '';
            if (!$table || !preg_match('/^[A-Za-z0-9_]+$/D', $table)) {
                $add('Tích hợp', 'Bảng ' . $key, 'error', 'Chưa được khai báo trong map');
                continue;
            }
            $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
            $add('Tích hợp', 'Bảng ' . $key, $found === $table ? 'ok' : 'error', $table);
        }
    }

    return $results;
}

function andam_integration_audit_page() {
    if (!current_user_can('manage_options')) wp_die(esc_html__('Bạn không có quyền truy cập.', 'andam-theme'));
    $rows = andam_integration_audit_results();
    $counts = ['ok' => 0, 'warning' => 0, 'error' => 0];
    foreach ($rows as $row) ++$counts[$row['state']];
    ?>
    <div class="wrap">
        <h1>Kiểm tra tích hợp ĂN DẶM — 05.1</h1>
        <p><strong>Chỉ đọc:</strong> không thay đổi dữ liệu, cấu hình, tài khoản hoặc liên kết. Kết quả kiểm tra cấu hình tại thời điểm tải trang; không xác nhận các request AJAX hoặc hành vi trên điện thoại.</p>
        <p><strong>Đạt:</strong> <?php echo esc_html((string) $counts['ok']); ?> &nbsp; <strong>Cần xem:</strong> <?php echo esc_html((string) $counts['warning']); ?> &nbsp; <strong>Thiếu:</strong> <?php echo esc_html((string) $counts['error']); ?></p>
        <p><a href="<?php echo esc_url(admin_url('tools.php?page=andam-integration-audit')); ?>" class="button button-secondary">Kiểm tra lại</a></p>
        <table class="widefat striped" style="max-width:1100px">
            <thead><tr><th>Nhóm</th><th>Nội dung</th><th>Trạng thái</th><th>Chi tiết / Liên kết</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row) : ?>
                <tr>
                    <td><?php echo esc_html($row['group']); ?></td>
                    <td><?php echo esc_html($row['label']); ?></td>
                    <td><strong><?php echo esc_html(['ok' => 'Đạt', 'warning' => 'Kiểm tra', 'error' => 'Thiếu'][$row['state']]); ?></strong></td>
                    <td><?php echo esc_html($row['detail']); ?>
                        <?php if ($row['url']) : ?> <a target="_blank" rel="noopener noreferrer" href="<?php echo esc_url($row['url']); ?>">Mở trang</a><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p><em>Ghi chú:</em> Tên taxonomy cố định được kiểm tra theo phiên bản đã thống nhất. Nếu hệ thống của bạn dùng alias khác mà mọi chức năng vẫn chạy, hãy đối chiếu trước khi coi đó là lỗi. Trang không tự thực hiện HTTP request, kiểm tra SEO, hoặc xác thực Google OAuth.</p>
    </div>
    <?php
}
