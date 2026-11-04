<?php

defined('ABSPATH') || exit;

/**
 * Bài 04.2C — Công thức gợi ý Trang chủ.
 * Chỉ có 2 bộ lọc: Tháng tuổi và Nguyên liệu.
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
 * Term tháng tuổi theo thứ tự Admin đã thiết lập.
 */
function andam_home_terms($kind) {
    $taxonomy = andam_home_taxonomy($kind);

    if (!$taxonomy) {
        return [];
    }

    if (function_exists('andam_get_ordered_terms')) {
        return andam_get_ordered_terms($taxonomy);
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
 * Chỉ lấy Nguyên liệu đã chọn trong Appearance.
 * Thứ tự đúng theo option andam_home_ingredient_ids.
 */
function andam_home_ingredients() {
    if (!function_exists('andam_home_curated_ingredient_ids')) {
        return [];
    }

    $ids = andam_home_curated_ingredient_ids();

    if (!$ids || !post_type_exists('ingredient')) {
        return [];
    }

    return get_posts([
        'post_type'      => 'ingredient',
        'post_status'    => 'publish',
        'post__in'       => $ids,
        'posts_per_page' => count($ids),
        'orderby'        => 'post__in',
    ]);
}

/**
 * Đọc bộ lọc từ URL hoặc AJAX.
 * Định dạng tham số giữ tương thích với Bài 04.2 cũ.
 */
function andam_home_parse_filters($source) {
    $source = is_array($source) ? $source : [];

    $raw_age = $source['ad_age'] ?? 0;

    if (is_array($raw_age)) {
        $raw_age = reset($raw_age);
    }

    $age = is_scalar($raw_age) ? absint($raw_age) : 0;

    $raw_ingredients = $source['ad_ingredients'] ?? [];

    if (is_string($raw_ingredients)) {
        $raw_ingredients = explode(',', $raw_ingredients);
    }

    if (!is_array($raw_ingredients)) {
        $raw_ingredients = [];
    }

    $ingredients = [];

    foreach (array_slice($raw_ingredients, 0, 30) as $value) {
        if (!is_scalar($value)) {
            continue;
        }

        $id = absint($value);

        if ($id && !in_array($id, $ingredients, true)) {
            $ingredients[] = $id;
        }
    }

    return [
        'age'         => $age,
        'ingredients' => $ingredients,
    ];
}

function andam_home_has_filters($filters) {
    return !empty($filters['age']) ||
        !empty($filters['ingredients']);
}

/**
 * Tối đa sáu Công thức do Admin chọn.
 */
function andam_home_featured_ids() {
    $ids = get_option('andam_home_featured_recipes', []);

    if (!is_array($ids)) {
        return [];
    }

    $result = [];

    foreach ($ids as $value) {
        $id = absint($value);

        if ($id && !in_array($id, $result, true)) {
            $result[] = $id;
        }

        if (count($result) === 6) {
            break;
        }
    }

    return $result;
}

/**
 * Truy vấn kết quả Trang chủ.
 *
 * age AND (ingredient_1 OR ingredient_2 ...)
 */
function andam_home_query_recipes($filters) {
    if (!post_type_exists('recipe')) {
        return null;
    }

    $args = [
        'post_type'           => 'recipe',
        'post_status'         => 'publish',
        'posts_per_page'      => 6,
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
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

    if (!empty($filters['age'])) {
        $taxonomy = andam_home_taxonomy('age');

        if (
            !$taxonomy ||
            !term_exists($filters['age'], $taxonomy)
        ) {
            return null;
        }

        $args['tax_query'] = [
            [
                'taxonomy'         => $taxonomy,
                'field'            => 'term_id',
                'terms'            => [$filters['age']],
                'include_children' => false,
            ],
        ];
    }

    if (!empty($filters['ingredients'])) {
        if (!function_exists('andam_db_table_names')) {
            return null;
        }

        foreach ($filters['ingredients'] as $ingredient_id) {
            if (
                get_post_type($ingredient_id) !== 'ingredient' ||
                get_post_status($ingredient_id) !== 'publish'
            ) {
                return null;
            }
        }

        global $wpdb;

        $tables = andam_db_table_names();
        $table = $tables['recipe_ingredients'];

        $placeholders = implode(
            ',',
            array_fill(
                0,
                count($filters['ingredients']),
                '%d'
            )
        );

        $sql = $wpdb->prepare(
            "SELECT DISTINCT recipe_id
             FROM {$table}
             WHERE ingredient_id IN ({$placeholders})",
            $filters['ingredients']
        );

        $ids = $wpdb->get_col($sql);

        if (!$ids || $wpdb->last_error !== '') {
            return null;
        }

        $args['post__in'] = array_map('absint', $ids);
    }

    $args['orderby'] = 'date';
    $args['order'] = 'DESC';

    return new WP_Query($args);
}

/**
 * Lấy tháng tuổi để hiển thị trên card.
 * Nếu đang lọc tháng, ưu tiên tháng đã chọn.
 */
function andam_home_card_age($post_id, $selected_age = 0) {
    $taxonomy = andam_home_taxonomy('age');

    if (!$taxonomy) {
        return '';
    }

    $terms = get_the_terms($post_id, $taxonomy);

    if (!$terms || is_wp_error($terms)) {
        return '';
    }

    if ($selected_age) {
        foreach ($terms as $term) {
            if ((int) $term->term_id === (int) $selected_age) {
                return $term->name;
            }
        }
    }

    $orders = [];

    foreach ($terms as $term) {
        $value = get_term_meta(
            $term->term_id,
            'andam_sort_order',
            true
        );

        $orders[$term->term_id] = $value === ''
            ? PHP_INT_MAX
            : (int) $value;
    }

    usort($terms, function ($a, $b) use ($orders) {
        $comparison =
            $orders[$a->term_id] <=> $orders[$b->term_id];

        return $comparison ?: strnatcasecmp(
            $a->name,
            $b->name
        );
    });

    return $terms[0]->name;
}

/**
 * Lấy Nguyên liệu của một Công thức cho card.
 */
function andam_home_card_ingredients($recipe_id) {
    if (!function_exists('andam_db_table_names')) {
        return [];
    }

    global $wpdb;

    $tables = andam_db_table_names();
    $table = $tables['recipe_ingredients'];

    return $wpdb->get_results(
        $wpdb->prepare(
            "SELECT i.ID, i.post_title
             FROM {$table} AS ri
             INNER JOIN {$wpdb->posts} AS i
                 ON i.ID = ri.ingredient_id
             WHERE ri.recipe_id = %d
               AND i.post_type = 'ingredient'
               AND i.post_status = 'publish'
             ORDER BY ri.sort_order ASC, ri.id ASC",
            $recipe_id
        )
    );
}

/**
 * Card riêng của section Trang chủ.
 */
function andam_home_render_card($post_id, $filters) {
    $title = get_the_title($post_id);
    $url = get_permalink($post_id);
    $age = andam_home_card_age(
        $post_id,
        $filters['age'] ?? 0
    );

    $ingredients = andam_home_card_ingredients($post_id);
    $first_ingredient = $ingredients[0] ?? null;
    $extra_count = max(0, count($ingredients) - 1);
    ?>
    <article class="ad-home-recipe-card">
        <a
            href="<?php echo esc_url($url); ?>"
            class="ad-home-recipe-media"
            aria-label="<?php echo esc_attr($title); ?>"
        >
            <?php if (has_post_thumbnail($post_id)) : ?>
                <?php
                echo get_the_post_thumbnail(
                    $post_id,
                    'medium_large',
                    [
                        'loading' => 'lazy',
                        'decoding' => 'async',
                        'sizes' =>
                            '(max-width: 600px) 72vw, ' .
                            '(max-width: 1000px) 40vw, 280px',
                    ]
                );
                ?>
            <?php else : ?>
                <span class="ad-home-recipe-placeholder">
                    <span aria-hidden="true">🍽️</span>
                    <span>Chưa có ảnh Công thức</span>
                </span>
            <?php endif; ?>

            <?php if ($age !== '') : ?>
                <span class="ad-home-recipe-age">
                    <span aria-hidden="true">▦</span>
                    <?php echo esc_html($age); ?>
                </span>
            <?php endif; ?>
        </a>

        <div class="ad-home-recipe-info">
            <h3>
                <a href="<?php echo esc_url($url); ?>">
                    <?php echo esc_html($title); ?>
                </a>
            </h3>

            <?php if ($first_ingredient) : ?>
                <div class="ad-home-recipe-ingredients">
                    <span class="ad-home-recipe-ingredient">
                        <?php echo esc_html(
                            $first_ingredient->post_title
                        ); ?>
                    </span>

                    <?php if ($extra_count > 0) : ?>
                        <span
                            class="ad-home-recipe-extra"
                            aria-label="<?php
                            echo esc_attr(
                                'Thêm ' . $extra_count .
                                ' nguyên liệu'
                            );
                            ?>"
                        >
                            +<?php echo esc_html(
                                (string) $extra_count
                            ); ?>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </article>
    <?php
}

/**
 * Render danh sách cho cả HTML ban đầu và AJAX.
 */
function andam_home_render_results($filters) {
    $query = andam_home_query_recipes($filters);
    $filtered = andam_home_has_filters($filters);

    if (!$query || !$query->have_posts()) {
        echo '<div class="ad-empty">';

        if ($filtered) {
            echo 'Không tìm thấy Công thức phù hợp. ';
            echo 'Ba mẹ hãy thử thay đổi tháng tuổi hoặc nguyên liệu nhé.';
        } else {
            echo 'Chưa có Công thức gợi ý. ';
            echo 'Admin hãy chọn Công thức trong phần Giao diện.';
        }

        echo '</div>';
        return;
    }

    echo '<div class="ad-home-carousel" tabindex="0" ';
    echo 'aria-label="Các công thức ăn dặm gợi ý">';

    while ($query->have_posts()) {
        $query->the_post();

        andam_home_render_card(
            get_the_ID(),
            $filters
        );
    }

    echo '</div>';

    wp_reset_postdata();
}

/**
 * Trang Admin lựa chọn 6 Công thức mặc định.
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
            Admin chọn tối đa 6 Công thức mặc định.
            Không yêu cầu Công thức phải có video.
            Thứ tự các vị trí là thứ tự hiển thị.
        </p>

        <?php if (
            isset($_GET['saved']) &&
            $_GET['saved'] === '1'
        ) : ?>
            <div class="notice notice-success">
                <p>Đã lưu Công thức gợi ý.</p>
            </div>
        <?php endif; ?>

        <?php if (
            isset($_GET['error']) &&
            $_GET['error'] === 'duplicate'
        ) : ?>
            <div class="notice notice-error">
                <p>
                    Không được chọn cùng một Công thức
                    ở nhiều vị trí.
                </p>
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
                value="andam_save_home_featured"
            >

            <?php wp_nonce_field(
                'andam_save_home_featured'
            ); ?>

            <?php for ($i = 0; $i < 6; $i++) : ?>
                <p>
                    <label>
                        <strong>
                            Vị trí <?php
                            echo esc_html((string) ($i + 1));
                            ?>
                        </strong>

                        <select
                            name="featured_ids[]"
                            style="min-width:320px;"
                        >
                            <option value="">— Chưa chọn —</option>

                            <?php foreach ($recipes as $recipe) : ?>
                                <option
                                    value="<?php
                                    echo esc_attr(
                                        (string) $recipe->ID
                                    );
                                    ?>"
                                    <?php selected(
                                        $selected[$i] ?? 0,
                                        $recipe->ID
                                    ); ?>
                                >
                                    <?php echo esc_html(
                                        $recipe->post_title
                                    ); ?>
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

function andam_home_save_featured() {
    if (!current_user_can('manage_options')) {
        wp_die('Không có quyền lưu.');
    }

    check_admin_referer('andam_save_home_featured');

    $raw = isset($_POST['featured_ids'])
        ? wp_unslash($_POST['featured_ids'])
        : [];

    if (!is_array($raw)) {
        wp_die('Dữ liệu Công thức không hợp lệ.');
    }

    $ids = [];

    foreach (array_slice($raw, 0, 6) as $value) {
        if (!is_scalar($value)) {
            wp_die('ID Công thức không hợp lệ.');
        }

        $id = absint($value);

        if (!$id) {
            continue;
        }

        if (
            get_post_type($id) !== 'recipe' ||
            get_post_status($id) !== 'publish'
        ) {
            wp_die('Công thức không tồn tại hoặc chưa xuất bản.');
        }

        if (in_array($id, $ids, true)) {
            wp_safe_redirect(
                add_query_arg(
                    'error',
                    'duplicate',
                    admin_url(
                        'themes.php?page=andam-home-featured'
                    )
                )
            );
            exit;
        }

        $ids[] = $id;
    }

    update_option(
        'andam_home_featured_recipes',
        $ids,
        false
    );

    wp_safe_redirect(
        add_query_arg(
            'saved',
            '1',
            admin_url(
                'themes.php?page=andam-home-featured'
            )
        )
    );
    exit;
}
add_action(
    'admin_post_andam_save_home_featured',
    'andam_home_save_featured'
);

/**
 * AJAX cập nhật Công thức.
 */
function andam_home_ajax_recipes() {
    if (!check_ajax_referer(
        'andam_home_recipes',
        'nonce',
        false
    )) {
        wp_send_json_error([
            'message' => 'Phiên truy cập đã hết hạn.',
        ], 403);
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
 * Tải CSS và JS chỉ trên Trang chủ.
 */
function andam_home_enqueue_assets() {
    if (!is_front_page()) {
        return;
    }

    $css_file = '/assets/css/home-recipes.css';
    $css_path = get_template_directory() . $css_file;

    if (file_exists($css_path)) {
        wp_enqueue_style(
            'andam-home-recipes',
            get_template_directory_uri() . $css_file,
            ['andam-theme'],
            (string) filemtime($css_path)
        );
    }

    $js_file = '/assets/js/home-recipes.js';
    $js_path = get_template_directory() . $js_file;

    if (!file_exists($js_path)) {
        return;
    }

    wp_enqueue_script(
        'andam-home-recipes',
        get_template_directory_uri() . $js_file,
        [],
        (string) filemtime($js_path),
        true
    );

    wp_localize_script(
        'andam-home-recipes',
        'AndamHome',
        [
            'ajaxUrl'    => admin_url('admin-ajax.php'),
            'nonce'      => wp_create_nonce('andam_home_recipes'),
            'archiveUrl' =>
                get_post_type_archive_link('recipe') ?: '',
        ]
    );
}
add_action('wp_enqueue_scripts', 'andam_home_enqueue_assets');
