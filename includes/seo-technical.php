<?php
/**
 * AN DAM — 05.2A Technical SEO.
 * Scope: diagnostic admin screen and conservative robots policy.
 * Does not override canonical, XML sitemaps or SEO plugins.
 */

defined('ABSPATH') || exit;

/**
 * Return true only for filter/query parameters owned by AN DAM.
 * We intentionally avoid touching arbitrary UTM parameters.
 */
function andam_seo_has_filter_query() {
    $keys = [
        'ad_age', 'ad_meal', 'ad_texture', 'ad_ingredients',
        'ad_topic', 'ad_search', 'ad_day', 'ad_prep',
    ];

    foreach ($keys as $key) {
        if (isset($_GET[$key])) {
            return true;
        }
    }

    return false;
}

/**
 * No-index private account page and generated filtering states.
 * This does NOT block the request or change URL/session behavior.
 * Do not add a conflicting robots.txt Disallow for these URLs:
 * search bots must be able to crawl the page to see noindex.
 */
function andam_seo_robots_policy($robots) {
    if (is_admin() || wp_doing_ajax() || is_feed()) {
        return $robots;
    }

    $is_private_page = is_page('ca-nhan');
    $is_noindex_archive = is_post_type_archive(['equipment', 'meal_plan']);

    $is_filter_page = andam_seo_has_filter_query() && (
        is_front_page() ||
        is_post_type_archive(['recipe', 'meal_plan', 'knowledge', 'ingredient']) ||
        is_tax('knowledge_topic') ||
        is_singular('meal_plan')
    );

    if (!$is_private_page && !$is_filter_page && !$is_noindex_archive) {
        return $robots;
    }

    unset($robots['index'], $robots['follow']);
    $robots['noindex'] = true;
    $robots['follow'] = true;

    return $robots;
}
add_filter('wp_robots', 'andam_seo_robots_policy', 20);

/**
 * Rank Math sinh robots meta riêng. Đồng bộ chính sách noindex archive tại đây
 * mà không noindex các bài chi tiết của CPT equipment hoặc meal_plan.
 */
function andam_seo_rank_math_archive_robots($robots) {
    if (!is_admin() && (is_post_type_archive('equipment') || is_post_type_archive('meal_plan'))) {
        $robots['index'] = 'noindex';
        $robots['follow'] = 'follow';
    }
    return $robots;
}
add_filter('rank_math/frontend/robots', 'andam_seo_rank_math_archive_robots', 20);

/**
 * Collect a report of configurations. No network probes or writes.
 */
function andam_seo_report() {
    $rows = [];

    $append = static function ($section, $label, $status, $detail) use (&$rows) {
        $rows[] = [
            'section' => $section,
            'label'   => $label,
            'status'  => $status,
            'detail'  => $detail,
        ];
    };

    $public = (int) get_option('blog_public', 1);
    $append(
        'WordPress', 'Hiển thị với công cụ tìm kiếm',
        $public === 1 ? 'ok' : 'review',
        $public === 1
            ? 'Đang cho phép lập chỉ mục ở cấp WordPress.'
            : 'Đang bật tùy chọn hạn chế lập chỉ mục. Bình thường trên Local/Staging; cần tắt khi lên production.'
    );

    $permalink = (string) get_option('permalink_structure', '');
    $append(
        'WordPress', 'Cấu trúc Permalink',
        $permalink !== '' ? 'ok' : 'review',
        $permalink !== '' ? $permalink : 'Đang dùng URL dạng ?p=123. Nên chuyển sang đường dẫn thân thiện trước khi launch.'
    );

    $providers = function_exists('wp_get_sitemap_providers')
        ? wp_get_sitemap_providers() : [];
    $sitemap_url = function_exists('get_sitemap_url')
        ? get_sitemap_url('index') : false;
    $append(
        'WordPress', 'XML Sitemap',
        $sitemap_url && !empty($providers) ? 'ok' : 'review',
        $sitemap_url
            ? 'URL sitemap WordPress: ' . $sitemap_url . ' — Cần mở URL để xác nhận HTTP 200 và XML hợp lệ.'
            : 'Không xác định được sitemap WordPress; kiểm tra xem plugin SEO đã thay thế sitemap hay chưa.'
    );

    $supported = [
        'recipe'    => 'Công thức',
        'knowledge' => 'Kiến thức',
        'meal_plan' => 'Thực đơn',
        'ingredient'=> 'Nguyên liệu',
        'equipment' => 'Dụng cụ',
    ];

    foreach ($supported as $type => $name) {
        $obj = get_post_type_object($type);
        if (!$obj) {
            $append('CPT', $name, 'review', 'Chưa đăng ký post type ' . $type . '.');
            continue;
        }
        $published = wp_count_posts($type);
        $count = isset($published->publish) ? (int) $published->publish : 0;
        $archive = $obj->has_archive ? get_post_type_archive_link($type) : false;
        $append(
            'CPT', $name,
            $obj->publicly_queryable ? 'ok' : 'review',
            sprintf('Đã xuất bản: %d. Publicly queryable: %s. Archive: %s',
                $count,
                $obj->publicly_queryable ? 'có' : 'không',
                $archive ?: '(không khai báo)'
            )
        );
    }

    foreach (['ca-nhan' => 'Cá nhân', 'dung-cu-va-nguyen-lieu-can-thiet' => 'Trang Chuẩn bị'] as $slug => $name) {
        $page = get_page_by_path($slug);
        $valid = $page && $page->post_status === 'publish';
        $append(
            'Trang', $name,
            $valid ? 'ok' : 'review',
            $valid ? get_permalink($page->ID) : 'Chưa thấy Page đã xuất bản với slug: ' . $slug
        );
    }

    $taxonomies = [
        'age_month'        => 'Tháng tuổi',
        'meal_type'        => 'Bữa ăn',
        'texture'          => 'Kết cấu',
        'ingredient_group' => 'Nhóm nguyên liệu',
        'knowledge_topic'  => 'Chủ đề kiến thức',
    ];
    foreach ($taxonomies as $taxonomy => $name) {
        if (!taxonomy_exists($taxonomy)) {
            $append('Taxonomy', $name, 'review', 'Không có taxonomy ' . $taxonomy . ' (cần đối chiếu nếu dùng tên khác).');
            continue;
        }
        $obj = get_taxonomy($taxonomy);
        $append(
            'Taxonomy', $name, $obj->public ? 'ok' : 'review',
            sprintf('Public: %s; rewrite: %s',
                $obj->public ? 'có' : 'không',
                !empty($obj->rewrite) ? 'có' : 'không'
            )
        );
    }

    $seo_plugins = [
        'Yoast SEO'   => defined('WPSEO_VERSION'),
        'Rank Math'   => defined('RANK_MATH_VERSION'),
        'All in One SEO' => defined('AIOSEO_VERSION'),
        'SEOPress'    => defined('SEOPRESS_VERSION'),
    ];
    $active = array_keys(array_filter($seo_plugins));
    $append(
        'Tích hợp', 'SEO plugin', 'info',
        $active ? 'Phát hiện: ' . implode(', ', $active) . '. Kiểm tra canonical, sitemap và robots do plugin quản lý.'
                : 'Chưa phát hiện plugin SEO phổ biến qua các constant; không khẳng định rằng không có plugin SEO khác.'
    );

    $append(
        'Chính sách', 'URL có bộ lọc và Trang Cá nhân', 'ok',
        'Code 05.2A thêm noindex,follow cho URL có tham số ad_* thuộc các màn hình đã định và trang Cá nhân; không thay đổi nội dung hay bộ lọc.'
    );

    return $rows;
}

function andam_seo_admin_menu() {
    add_management_page(
        'SEO kỹ thuật ĂN DẶM',
        'SEO kỹ thuật ĂN DẶM',
        'manage_options',
        'andam-technical-seo',
        'andam_seo_render_admin'
    );
}
add_action('admin_menu', 'andam_seo_admin_menu');

function andam_seo_render_admin() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Bạn không có quyền truy cập.', 'andam-theme'));
    }

    $rows = andam_seo_report();
    $count = ['ok' => 0, 'review' => 0, 'info' => 0];
    foreach ($rows as $row) {
        $count[$row['status']]++;
    }
    ?>
    <div class="wrap">
        <h1>SEO kỹ thuật ĂN DẶM — Bài 05.2A</h1>
        <p>Công cụ kiểm tra cấu hình nội bộ, không thay đổi database. Không tự xác nhận HTTP 200, robots thực tế hoặc tính hợp lệ XML trên server.</p>
        <p><strong>Đạt:</strong> <?php echo esc_html((string) $count['ok']); ?> &nbsp; <strong>Cần xem:</strong> <?php echo esc_html((string) $count['review']); ?> &nbsp; <strong>Thông tin:</strong> <?php echo esc_html((string) $count['info']); ?></p>
        <table class="widefat striped" style="max-width:1100px">
            <thead><tr><th>Nhóm</th><th>Hạng mục</th><th>Trạng thái</th><th>Chi tiết</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row) : ?>
                <tr>
                    <td><?php echo esc_html($row['section']); ?></td>
                    <td><strong><?php echo esc_html($row['label']); ?></strong></td>
                    <td><?php echo esc_html(['ok'=>'Đạt', 'review'=>'Cần xem', 'info'=>'Thông tin'][$row['status']]); ?></td>
                    <td><?php echo esc_html($row['detail']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <h2>Kiểm tra thủ công quan trọng</h2>
        <p>1. Mở sitemap bằng trình duyệt (không chỉ kiểm tra địa chỉ được tạo).</p>
        <p>2. Mở nguồn HTML của một Công thức, xác minh có đúng một canonical hợp lệ.</p>
        <p>3. Mở URL Công thức có tham số ad_age rồi kiểm tra thẻ robots noindex.</p>
        <p>4. Mở Trang Cá nhân và kiểm tra noindex. Không khóa URL bằng robots.txt trước khi trình thu thập đọc được noindex.</p>
        <p>5. Kiểm tra SEO plugin (nếu có) để tránh phát sinh hai canonical hoặc hai sitemap.</p>
    </div>
    <?php
}
