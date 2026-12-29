<?php

defined('ABSPATH') || exit;

/**
 * Bài 04.2D — Thành phần giao diện Trang chủ.
 */

/**
 * Cho phép Admin tải logo ở Appearance > Customize.
 */
function andam_layout_theme_support() {
    add_theme_support('custom-logo', [
        'height' => 80,
        'width' => 80,
        'flex-width' => true,
        'flex-height' => true,
    ]);
}
add_action('after_setup_theme', 'andam_layout_theme_support');

/**
 * Icon SVG dùng chung, không cần thư viện icon bên ngoài.
 */
function andam_ui_icon($name) {
    $paths = [
        'home' =>
            '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
        'recipe' =>
            '<path d="M4 3h12v18H4z"/>' .
            '<path d="M7 7h6M7 11h6M7 15h4"/>' .
            '<path d="m17 16 4-4M17 21l4-4"/>',
        'calendar' =>
            '<rect x="3" y="5" width="18" height="16" rx="2"/>' .
            '<path d="M7 3v4M12 3v4M17 3v4M3 10h18"/>' .
            '<path d="M7 14h2M12 14h2M7 18h2M12 18h2"/>',
        'knowledge' =>
            '<path d="M9 18h6M10 22h4"/>' .
            '<path d="M8 15a7 7 0 1 1 8 0l-1 3H9z"/>' .
            '<path d="M12 1v2M3 7l2 1M21 7l-2 1"/>',
        'user' =>
            '<circle cx="12" cy="7" r="4"/>' .
            '<path d="M4 21v-2a8 8 0 0 1 16 0v2z"/>',
        'equipment' =>
            '<path d="M4 3h13v18H4z"/><path d="M7 7h7M7 11h7M7 15h4"/><path d="M19 5v8M22 5v8M19 10h3M20.5 13v8"/>',
        'spoon' =>
            '<ellipse cx="7" cy="7" rx="3" ry="5"/>' .
            '<path d="M7 12v10M16 2v10M20 2v10M16 8h4M18 12v10"/>',
        'blender' =>
            '<path d="M7 3h10l-1 11H8z"/>' .
            '<path d="M17 5h2a2 2 0 0 1 0 5h-2"/>' .
            '<path d="M5 15h14v6H5z"/>' .
            '<circle cx="12" cy="18" r="1"/>',
        'jar' =>
            '<path d="M5 3h14v4H5z"/>' .
            '<path d="M7 7v2a5 5 0 0 0-2 4v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a5 5 0 0 0-2-4V7"/>' .
            '<path d="M12 18c-3-2-4-4-2-5 1-1 2 0 2 0s1-1 2 0c2 1 1 3-2 5z"/>',
    ];

    if (!isset($paths[$name])) {
        return '';
    }

    return '<svg xmlns="http://www.w3.org/2000/svg" ' .
        'viewBox="0 0 24 24" width="24" height="24" ' .
        'fill="none" stroke="currentColor" stroke-width="1.6" ' .
        'stroke-linecap="round" stroke-linejoin="round" ' .
        'aria-hidden="true" focusable="false">' .
        $paths[$name] .
        '</svg>';
}

/**
 * Các đích điều hướng.
 * Trả về URL rỗng nếu trang chưa được thiết lập.
 */
function andam_layout_archive_url($post_type) {
    $object = get_post_type_object($post_type);

    if (!$object || !$object->public || !$object->has_archive) {
        return '';
    }

    return get_post_type_archive_link($post_type) ?: '';
}

function andam_layout_page_url($slug) {
    $page = get_page_by_path($slug);

    if (!$page || $page->post_status !== 'publish') {
        return '';
    }

    return get_permalink($page->ID);
}

/**
 * Menu Mobile cố định.
 */
function andam_layout_mobile_navigation() {
    return [
        [
            'title' => 'Trang chủ',
            'icon' => 'home',
            'url' => home_url('/'),
            'active' => is_front_page(),
        ],
        [
            'title' => 'Đồ dùng',
            'icon' => 'equipment',
            'url' => andam_layout_page_url('dung-cu-va-nguyen-lieu-can-thiet'),
            'active' => is_page('dung-cu-va-nguyen-lieu-can-thiet'),
        ],
        [
            'title' => 'Công thức',
            'icon' => 'recipe',
            'url' => andam_layout_archive_url('recipe'),
            'active' => is_post_type_archive('recipe') ||
                is_singular('recipe'),
        ],
        [
            'title' => 'Kiến thức',
            'icon' => 'knowledge',
            'url' => andam_layout_archive_url('knowledge'),
            'active' => is_post_type_archive('knowledge') ||
                is_singular('knowledge'),
        ],
        [
            'title' => 'Cá nhân',
            'icon' => 'user',
            'url' => andam_layout_page_url('ca-nhan'),
            'active' => is_page('ca-nhan'),
        ],
    ];
}

/**
 * Các term 6–11 tháng dành cho Thực đơn.
 * Chỉ lấy term gắn với CPT meal_plan.
 */
function andam_layout_meal_age_terms() {
    $taxonomy = '';

    foreach (['age_month', 'age_months'] as $candidate) {
        if (
            taxonomy_exists($candidate) &&
            is_object_in_taxonomy('meal_plan', $candidate)
        ) {
            $taxonomy = $candidate;
            break;
        }
    }

    if ($taxonomy === '') {
        return [];
    }

    if (function_exists('andam_get_ordered_terms')) {
        $terms = andam_get_ordered_terms($taxonomy);
    } else {
        $terms = get_terms([
            'taxonomy' => $taxonomy,
            'hide_empty' => false,
            'orderby' => 'name',
        ]);
    }

    if (!is_array($terms) || is_wp_error($terms)) {
        return [];
    }

    $result = [];

    foreach ($terms as $term) {
        if (
            preg_match(
                '/(?:^|\D)(6|7|8|9|10|11)(?:\D|$)/u',
                $term->name,
                $matches
            )
        ) {
            $result[] = $term;
        }
    }

    return $result;
}

/**
 * Bài Kiến thức nổi bật Trang chủ.
 * Ưu tiên Admin chọn, nếu không thì bài mới nhất.
 */
function andam_layout_featured_knowledge() {
    $id = absint(
        get_option('andam_home_featured_knowledge', 0)
    );

    if (
        $id &&
        get_post_type($id) === 'knowledge' &&
        get_post_status($id) === 'publish'
    ) {
        return get_post($id);
    }

    $posts = get_posts([
        'post_type' => 'knowledge',
        'post_status' => 'publish',
        'posts_per_page' => 1,
        'orderby' => 'date',
        'order' => 'DESC',
    ]);

    return $posts[0] ?? null;
}

/**
 * Trang chọn bài Kiến thức nổi bật.
 */
function andam_layout_featured_knowledge_menu() {
    add_theme_page(
        'Kiến thức nổi bật Trang chủ',
        'Kiến thức nổi bật',
        'manage_options',
        'andam-home-knowledge',
        'andam_layout_featured_knowledge_admin'
    );
}
add_action(
    'admin_menu',
    'andam_layout_featured_knowledge_menu'
);

function andam_layout_featured_knowledge_admin() {
    if (!current_user_can('manage_options')) {
        wp_die('Bạn không có quyền truy cập.');
    }

    $selected = absint(
        get_option('andam_home_featured_knowledge', 0)
    );

    $intro_selected = absint(get_option('andam_home_intro_knowledge', 0));

    $posts = get_posts([
        'post_type' => 'knowledge',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ]);
    ?>
    <div class="wrap">
        <h1>Kiến thức nổi bật Trang chủ</h1>

        <p>
            Admin chọn một bài Kiến thức.
            Nếu không chọn, dùng bài mới nhất đã xuất bản.
        </p>

        <?php if (
            isset($_GET['saved']) &&
            $_GET['saved'] === '1'
        ) : ?>
            <div class="notice notice-success">
                <p>Đã lưu Kiến thức nổi bật.</p>
            </div>
        <?php endif; ?>

        <form
            method="post"
            action="<?php echo esc_url(
                admin_url('admin-post.php')
            ); ?>"
        >
            <input
                type="hidden"
                name="action"
                value="andam_save_home_knowledge"
            >

            <?php wp_nonce_field(
                'andam_save_home_knowledge'
            ); ?>

            <p>
                <select
                    name="knowledge_id"
                    style="min-width:320px;max-width:100%;"
                >
                    <option value="0">
                        — Bài mới nhất (tự động) —
                    </option>

                    <?php foreach ($posts as $item) : ?>
                        <option
                            value="<?php echo esc_attr(
                                (string) $item->ID
                            ); ?>"
                            <?php selected(
                                $selected,
                                $item->ID
                            ); ?>
                        >
                            <?php echo esc_html(
                                $item->post_title
                            ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <h2>Bài hướng dẫn dành cho ba mẹ mới</h2>
            <p>Khối giới thiệu nhỏ trên Trang chủ. Chỉ hiển thị khi chọn một bài Kiến thức đã xuất bản.</p>
            <p><select name="intro_knowledge_id" style="min-width:320px;max-width:100%;">
                <option value="0">— Không hiển thị khối giới thiệu —</option>
                <?php foreach ($posts as $item) : ?>
                    <option value="<?php echo esc_attr((string) $item->ID); ?>" <?php selected($intro_selected, $item->ID); ?>>
                        <?php echo esc_html($item->post_title); ?>
                    </option>
                <?php endforeach; ?>
            </select></p>
            <?php submit_button('Lưu lựa chọn'); ?>
        </form>
    </div>
    <?php
}

function andam_layout_save_featured_knowledge() {
    if (!current_user_can('manage_options')) {
        wp_die('Bạn không có quyền lưu.');
    }

    check_admin_referer('andam_save_home_knowledge');

    $raw = $_POST['knowledge_id'] ?? 0;
    $id = is_scalar($raw) ? absint($raw) : 0;

    if (
        $id &&
        (
            get_post_type($id) !== 'knowledge' ||
            get_post_status($id) !== 'publish'
        )
    ) {
        wp_die('Bài Kiến thức không hợp lệ.');
    }

    // Chỉ nhận bài đã Publish; trường riêng không tự chọn bài mới nhất.
    $intro_raw = $_POST['intro_knowledge_id'] ?? 0;
    $intro_id = is_scalar($intro_raw) ? absint($intro_raw) : 0;
    if ($intro_id && (get_post_type($intro_id) !== 'knowledge' || get_post_status($intro_id) !== 'publish')) {
        wp_die('Bài hướng dẫn ăn dặm không hợp lệ.');
    }
    update_option('andam_home_intro_knowledge', $intro_id, false);

    update_option(
        'andam_home_featured_knowledge',
        $id,
        false
    );

    wp_safe_redirect(
        add_query_arg(
            'saved',
            '1',
            admin_url(
                'themes.php?page=andam-home-knowledge'
            )
        )
    );
    exit;
}
add_action(
    'admin_post_andam_save_home_knowledge',
    'andam_layout_save_featured_knowledge'
);

/**
 * Nạp font và CSS giao diện.
 */
function andam_layout_enqueue_assets() {
    wp_enqueue_style(
        'andam-fonts',
        'https://fonts.googleapis.com/css2?' .
        'family=Nunito:wght@400;500;600;700;800&' .
        'family=Nunito+Sans:wdth,wght@75..125,400..800&' .
        'display=swap',
        [],
        null
    );

    $file = 'assets/css/home-layout.css';
    $path = get_template_directory() . '/' . $file;

    if (!file_exists($path)) {
        return;
    }

    $dependencies = ['andam-theme', 'andam-fonts'];

    if (is_front_page()) {
        $dependencies[] = 'andam-home-recipes';
    }

    wp_enqueue_style(
        'andam-home-layout',
        get_template_directory_uri() . '/' . $file,
        $dependencies,
        (string) filemtime($path)
    );
}
add_action(
    'wp_enqueue_scripts',
    'andam_layout_enqueue_assets',
    30
);
