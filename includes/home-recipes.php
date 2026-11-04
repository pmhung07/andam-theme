<?php

defined('ABSPATH') || exit;

/**
 * Bài 04.2 — Bộ lọc Công thức nhanh Trang chủ.
 */

/**
 * Lấy taxonomy đã được đăng ký bởi andam-core.
 * Hỗ trợ các tên từ giai đoạn thiết kế.
 */
function andam_home_taxonomy($kind) {
    $candidates = [
        'age'     => ['age_month', 'age_months'],
        'meal'    => ['meal_type', 'recipe_meal_type'],
        'texture' => ['texture', 'recipe_texture'],
    ];

    foreach ($candidates[$kind] ?? [] as $taxonomy) {
        if (
            taxonomy_exists($taxonomy) &&
            is_object_in_taxonomy('recipe', $taxonomy)
        ) {
            return $taxonomy;
        }
    }

    return '';
}

/**
 * Lấy term cho bộ lọc.
 */
function andam_home_terms($kind) {
    $taxonomy = andam_home_taxonomy($kind);

    if (!$taxonomy) {
        return [];
    }

    $terms = get_terms([
        'taxonomy'   => $taxonomy,
        'hide_empty' => false,
        'orderby'    => 'name',
        'order'      => 'ASC',
    ]);

    return is_wp_error($terms) ? [] : $terms;
}

/**
 * Danh sách Nguyên liệu cho bộ lọc nhanh.
 */
function andam_home_ingredients() {
    return get_posts([
        'post_type'      => 'ingredient',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ]);
}

/**
 * Nhận dữ liệu GET hoặc AJAX.
 */
function andam_home_parse_filters($source) {
    $source = is_array($source) ? $source : [];

    $age = absint($source['ad_age'] ?? 0);
    $meal = absint($source['ad_meal'] ?? 0);
    $texture = absint($source['ad_texture'] ?? 0);

    $raw_ingredients = $source['ad_ingredients'] ?? [];

    if (is_string($raw_ingredients)) {
        $raw_ingredients = explode(',', $raw_ingredients);
    }

    if (!is_array($raw_ingredients)) {
        $raw_ingredients = [];
    }

    $ingredients = array_values(array_unique(
        array_filter(
            array_map('absint', array_slice($raw_ingredients, 0, 30))
        )
    ));

    sort($ingredients, SORT_NUMERIC);

    return [
        'age'         => $age,
        'meal'        => $meal,
        'texture'     => $texture,
        'ingredients' => $ingredients,
    ];
}

function andam_home_has_filters($filters) {
    return (
        $filters['age'] > 0 ||
        $filters['meal'] > 0 ||
        $filters['texture'] > 0 ||
        !empty($filters['ingredients'])
    );
}

/**
 * Xác thực term theo taxonomy.
 * Term không phù hợp => không có Công thức nào khớp.
 */
function andam_home_valid_term($term_id, $kind) {
    $taxonomy = andam_home_taxonomy($kind);

    return $taxonomy &&
        term_exists($term_id, $taxonomy);
}

/**
 * Công thức được Admin biên tập.
 */
function andam_home_featured_ids() {
    $ids = get_option('andam_home_featured_recipes', []);

    if (!is_array($ids)) {
        return [];
    }

    return array_values(array_unique(
        array_filter(array_map('absint', $ids))
    ));
}

/**
 * Truy vấn Công thức cho Trang chủ.
 *
 * Nếu chưa lọc, dùng các ID Admin đã chọn.
 * Nếu đã lọc, dùng taxonomy và bảng recipe_ingredients.
 */
function andam_home_query_recipes($filters) {
    $args = [
        'post_type'           => 'recipe',
        'post_status'         => 'publish',
        'posts_per_page'      => 5,
        'ignore_sticky_posts' => true,
        'no_found_rows'      => true,
    ];

    if (!andam_home_has_filters($filters)) {
        $ids = andam_home_featured_ids();

        if (!$ids) {
            return null;
        }

        $args['post__in'] = $ids;
        $args['orderby'] = 'post__in';

        return new WP_Query($args);
    }

    $tax_query = ['relation' => 'AND'];

    foreach ([
        'age'     => 'age',
        'meal'    => 'meal',
        'texture' => 'texture',
    ] as $field => $kind) {
        $term_id = $filters[$field];

        if (!$term_id) {
            continue;
        }

        if (!andam_home_valid_term($term_id, $kind)) {
            return null;
        }

        $tax_query[] = [
            'taxonomy'         => andam_home_taxonomy($kind),
            'field'            => 'term_id',
            'terms'            => [$term_id],
            'include_children' => false,
        ];
    }

    if (count($tax_query) > 1) {
        $args['tax_query'] = $tax_query;
    }

    if ($filters['ingredients']) {
        global $wpdb;

        foreach ($filters['ingredients'] as $ingredient_id) {
            if (
                get_post_type($ingredient_id) !== 'ingredient' ||
                get_post_status($ingredient_id) !== 'publish'
            ) {
                return null;
            }
        }

        if (!function_exists('andam_db_table_names')) {
            return null;
        }

        $tables = andam_db_table_names();
        $table = $tables['recipe_ingredients'];

        $placeholders = implode(
            ',',
            array_fill(0, count($filters['ingredients']), '%d')
        );

        $recipe_ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT DISTINCT recipe_id
                 FROM {$table}
                 WHERE ingredient_id IN ({$placeholders})",
                $filters['ingredients']
            )
        );

        // Không truyền mảng rỗng vào post__in:
        // WordPress có thể trả về tất cả bài.
        if (!$recipe_ids) {
            return null;
        }

        $args['post__in'] = array_map('absint', $recipe_ids);
    }

    $args['orderby'] = 'date';
    $args['order'] = 'DESC';

    return new WP_Query($args);
}

/**
 * Tên hiển thị của từng tiêu chí.
 */
function andam_home_filter_labels($filters) {
    $labels = [];

    foreach ([
        'age'     => 'Tháng tuổi',
        'meal'    => 'Bữa ăn',
        'texture' => 'Kết cấu',
    ] as $field => $title) {
        if (!$filters[$field]) {
            continue;
        }

        $taxonomy = andam_home_taxonomy($field);

        if (!$taxonomy) {
            continue;
        }

        $term = get_term($filters[$field], $taxonomy);

        if ($term && !is_wp_error($term)) {
            $labels[] = $title . ': ' . $term->name;
        }
    }

    foreach ($filters['ingredients'] as $id) {
        if (get_post_type($id) === 'ingredient') {
            $labels[] = 'Nguyên liệu: ' . get_the_title($id);
        }
    }

    return $labels;
}

/**
 * Render kết quả dùng chung cho lần tải đầu và AJAX.
 */
function andam_home_render_results($filters) {
    $filtered = andam_home_has_filters($filters);
    $query = andam_home_query_recipes($filters);
    $labels = andam_home_filter_labels($filters);

    if ($filtered && $labels) {
        echo '<div class="ad-home-filter-labels">';

        foreach ($labels as $label) {
            echo '<span class="ad-home-filter-chip">';
            echo esc_html($label);
            echo '</span>';
        }

        echo '</div>';
    }

    if (!$query || !$query->have_posts()) {
        echo '<div class="ad-empty">';

        if ($filtered) {
            echo 'Không tìm thấy Công thức phù hợp. ';
            echo 'Ba mẹ hãy thử thay đổi tiêu chí nhé.';
        } else {
            echo 'Admin chưa chọn Công thức gợi ý.';
        }

        echo '</div>';
        return;
    }

    echo '<div class="ad-grid">';

    while ($query->have_posts()) {
        $query->the_post();
        andam_theme_render_card(get_the_ID());
    }

    echo '</div>';

    wp_reset_postdata();
}

/**
 * Chọn tối đa 5 Công thức mặc định trong Appearance.
 */
function andam_home_register_admin_page() {
    add_theme_page(
        'Công thức gợi ý Trang chủ',
        'Công thức gợi ý',
        'manage_options',
        'andam-home-featured',
        'andam_home_render_admin_page'
    );
}
add_action('admin_menu', 'andam_home_register_admin_page');

function andam_home_render_admin_page() {
    if (!current_user_can('manage_options')) {
        wp_die('Không có quyền truy cập.');
    }

    $selected = andam_home_featured_ids();

    $recipes = get_posts([
        'post_type'      => 'recipe',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ]);
    ?>
    <div class="wrap">
        <h1>Công thức gợi ý Trang chủ</h1>
        <p>
            Chọn tối đa 5 Công thức mặc định.
            Thứ tự các ô quyết định thứ tự hiển thị.
            Không chọn trùng Công thức.
        </p>

        <?php if (
            isset($_GET['saved']) &&
            $_GET['saved'] === '1'
        ) : ?>
            <div class="notice notice-success">
                <p>Đã lưu Công thức gợi ý.</p>
            </div>
        <?php endif; ?>

        <form
            method="post"
            action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
        >
            <input
                type="hidden"
                name="action"
                value="andam_save_home_featured"
            >
            <?php wp_nonce_field('andam_save_home_featured'); ?>

            <?php for ($i = 0; $i < 5; $i++) : ?>
                <p>
                    <label>
                        <strong>
                            Vị trí <?php echo esc_html($i + 1); ?>
                        </strong>
                        <select
                            name="featured_ids[]"
                            style="min-width:320px;"
                        >
                            <option value="">— Chưa chọn —</option>
                            <?php foreach ($recipes as $recipe) : ?>
                                <option
                                    value="<?php echo esc_attr($recipe->ID); ?>"
                                    <?php selected(
                                        $selected[$i] ?? 0,
                                        $recipe->ID
                                    ); ?>
                                >
                                    <?php echo esc_html($recipe->post_title); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </p>
            <?php endfor; ?>

            <?php submit_button('Lưu Công thức gợi ý'); ?>
        </form>
    </div>
    <?php
}

/**
 * Lưu lựa chọn Admin.
 */
function andam_home_save_featured() {
    if (!current_user_can('manage_options')) {
        wp_die('Không có quyền lưu.');
    }

    check_admin_referer('andam_save_home_featured');

    $raw = isset($_POST['featured_ids'])
        ? wp_unslash($_POST['featured_ids'])
        : [];

    if (!is_array($raw)) {
        $raw = [];
    }

    $ids = [];

    foreach (array_slice($raw, 0, 5) as $value) {
        $id = absint($value);

        if (
            $id &&
            get_post_type($id) === 'recipe' &&
            get_post_status($id) === 'publish' &&
            !in_array($id, $ids, true)
        ) {
            $ids[] = $id;
        }
    }

    update_option('andam_home_featured_recipes', $ids);

    wp_safe_redirect(
        add_query_arg(
            'saved',
            '1',
            admin_url('themes.php?page=andam-home-featured')
        )
    );
    exit;
}
add_action(
    'admin_post_andam_save_home_featured',
    'andam_home_save_featured'
);

/**
 * AJAX cập nhật kết quả mà không reload trang.
 */
function andam_home_ajax_recipes() {
    if (
        !check_ajax_referer(
            'andam_home_recipes',
            'nonce',
            false
        )
    ) {
        wp_send_json_error(
            ['message' => 'Phiên truy cập đã hết hạn.'],
            403
        );
    }

    $filters = andam_home_parse_filters(
        wp_unslash($_POST)
    );

    ob_start();
    andam_home_render_results($filters);
    $html = ob_get_clean();

    wp_send_json_success([
        'html' => $html,
        'filtered' => andam_home_has_filters($filters),
    ]);
}
add_action(
    'wp_ajax_andam_home_recipes',
    'andam_home_ajax_recipes'
);
add_action(
    'wp_ajax_nopriv_andam_home_recipes',
    'andam_home_ajax_recipes'
);

/**
 * Tải JavaScript trên Trang chủ.
 */
function andam_home_enqueue_assets() {
    if (!is_front_page()) {
        return;
    }

    $path = get_template_directory() .
        '/assets/js/home-recipes.js';

    wp_enqueue_script(
        'andam-home-recipes',
        get_template_directory_uri() .
            '/assets/js/home-recipes.js',
        [],
        file_exists($path)
            ? (string) filemtime($path)
            : '0.1.0',
        true
    );

    wp_localize_script(
        'andam-home-recipes',
        'AndamHome',
        [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('andam_home_recipes'),
            'archiveUrl' =>
                get_post_type_archive_link('recipe') ?: '',
        ]
    );
}
add_action('wp_enqueue_scripts', 'andam_home_enqueue_assets');
