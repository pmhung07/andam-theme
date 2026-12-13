<?php
/** Bài 04.3B — AJAX filters / server-rendered recipe listing. */
defined('ABSPATH') || exit;

function andam_recipe_archive_taxonomy($kind) {
    $names = [
        'age' => ['age_month', 'age_months'],
        'meal' => ['meal_type', 'recipe_meal_type'],
        'texture' => ['texture', 'recipe_texture'],
        'group' => ['ingredient_group'],
    ];
    foreach ($names[$kind] ?? [] as $name) {
        if (!taxonomy_exists($name)) continue;
        if ($kind === 'group' && is_object_in_taxonomy('ingredient', $name)) return $name;
        if ($kind !== 'group' && is_object_in_taxonomy('recipe', $name)) return $name;
    }
    return '';
}

function andam_recipe_archive_unique_ids($raw, $limit = 60) {
    if (is_string($raw)) $raw = explode(',', $raw);
    if (!is_array($raw)) $raw = [];
    $result = [];
    foreach (array_slice($raw, 0, $limit) as $value) {
        if (!is_scalar($value)) continue;
        $id = absint($value);
        if ($id && !in_array($id, $result, true)) $result[] = $id;
    }
    return $result;
}

function andam_recipe_archive_parse_filters($source) {
    $source = is_array($source) ? $source : [];
    $age = $source['ad_age'] ?? 0;
    if (is_array($age)) $age = reset($age);
    return [
        'age' => andam_age_filter_normalize($age, 'recipe'),
        // Accept original single-value URL and new multiple-value URL.
        'meal' => andam_recipe_archive_unique_ids($source['ad_meal'] ?? [], 20),
        'texture' => andam_recipe_archive_unique_ids($source['ad_texture'] ?? [], 20),
        'ingredients' => andam_recipe_archive_unique_ids($source['ad_ingredients'] ?? [], 60),
    ];
}

function andam_recipe_archive_filters_active($filters) {
    return (bool) ($filters['age'] || $filters['meal'] || $filters['texture'] || $filters['ingredients']);
}

function andam_recipe_archive_query_constraints($filters) {
    global $wpdb;
    $args = [];
    $tax_query = ['relation' => 'AND'];
    foreach (['age', 'meal', 'texture'] as $kind) {
        $ids = $kind === 'age' ? andam_age_filter_term_ids($filters['age'], 'recipe') : $filters[$kind];
        if (!$ids) {
            if ($kind === 'age' && $filters['age']) return ['post__in' => [0]];
            continue;
        }
        $taxonomy = andam_recipe_archive_taxonomy($kind);
        if (!$taxonomy) return ['post__in' => [0]];
        foreach ($ids as $id) {
            if (!term_exists($id, $taxonomy)) return ['post__in' => [0]];
        }
        $tax_query[] = [
            'taxonomy' => $taxonomy,
            'field' => 'term_id',
            'terms' => $ids,
            'operator' => 'IN', // OR within a group.
            'include_children' => false,
        ];
    }
    if (count($tax_query) > 1) $args['tax_query'] = $tax_query;
    if ($filters['ingredients']) {
        if (!function_exists('andam_db_table_names')) return ['post__in' => [0]];
        foreach ($filters['ingredients'] as $id) {
            if (get_post_type($id) !== 'ingredient' || get_post_status($id) !== 'publish') return ['post__in' => [0]];
        }
        $table = andam_db_table_names()['recipe_ingredients'] ?? '';
        if (!$table || !preg_match('/^[A-Za-z0-9_]+$/', $table)) return ['post__in' => [0]];
        $placeholders = implode(',', array_fill(0, count($filters['ingredients']), '%d'));
        $ids = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT recipe_id FROM {$table} WHERE ingredient_id IN ({$placeholders})",
            $filters['ingredients']
        ));
        if ($wpdb->last_error || !$ids) return ['post__in' => [0]];
        $args['post__in'] = array_map('absint', $ids);
    }
    return $args;
}

function andam_recipe_archive_base_query_args($filters, $page = 1) {
    return array_merge([
        'post_type' => 'recipe', 'post_status' => 'publish',
        'posts_per_page' => 12, 'paged' => max(1, (int) $page),
        'ignore_sticky_posts' => true,
    ], andam_recipe_archive_query_constraints($filters));
}

function andam_recipe_archive_pre_get_posts($query) {
    if (is_admin() || !$query->is_main_query() || !$query->is_post_type_archive('recipe')) return;
    $filters = andam_recipe_archive_parse_filters(wp_unslash($_GET));
    foreach (andam_recipe_archive_base_query_args($filters, 1) as $key => $value) {
        if ($key === 'paged') continue; // Preserve WordPress native pagination.
        $query->set($key, $value);
    }
}
add_action('pre_get_posts', 'andam_recipe_archive_pre_get_posts');

function andam_recipe_archive_terms($kind) {
    $taxonomy = andam_recipe_archive_taxonomy($kind);
    if (!$taxonomy) return [];
    if (function_exists('andam_get_ordered_terms')) return andam_get_ordered_terms($taxonomy);
    $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false, 'orderby' => 'name']);
    return is_wp_error($terms) ? [] : $terms;
}

/** Each ingredient belongs to one UI group on this page; order follows taxonomy sort. */
function andam_recipe_archive_ingredient_groups() {
    if (!post_type_exists('ingredient')) return [];
    $posts = get_posts(['post_type' => 'ingredient', 'post_status' => 'publish',
        'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC']);
    $taxonomy = andam_recipe_archive_taxonomy('group');
    if (!$taxonomy) return [];
    $groups = [];
    foreach (andam_recipe_archive_terms('group') as $term) $groups[$term->name] = [];
    foreach ($posts as $post) {
        $terms = get_the_terms($post->ID, $taxonomy);
        // Chỉ hiển thị nhóm taxonomy thực tế; không sinh dropdown cho bài chưa phân nhóm.
        if (!$terms || is_wp_error($terms)) continue;
        foreach ($terms as $term) {
            if (isset($groups[$term->name])) {
                $groups[$term->name][] = $post;
                break; // Giao diện chọn một nhóm đầu tiên để tránh nhân đôi Nguyên liệu.
            }
        }
    }
    return array_filter($groups);
}

function andam_recipe_archive_query_args_for_links($filters) {
    $args = [];
    if ($filters['age']) $args['ad_age'] = $filters['age'];
    if ($filters['meal']) $args['ad_meal'] = $filters['meal'];
    if ($filters['texture']) $args['ad_texture'] = $filters['texture'];
    if ($filters['ingredients']) $args['ad_ingredients'] = $filters['ingredients'];
    return $args;
}

function andam_recipe_archive_icon($type, $id) {
    $icon_id = 0;
    if ($type === 'term' && function_exists('andam_entity_term_icon_id')) $icon_id = andam_entity_term_icon_id($id);
    if ($type === 'post' && function_exists('andam_entity_post_icon_id')) $icon_id = andam_entity_post_icon_id($id);
    if (!$icon_id) return '';
    return wp_get_attachment_image($icon_id, 'thumbnail', false, [
        'class' => 'ad-ra-icon', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '',
    ]) ?: '';
}

/** Fixed metadata icons are configured in Appearance > Icon Trang chủ. */
function andam_recipe_archive_fixed_icon($key, $fallback) {
    $icon = function_exists('andam_polish_icon') ? andam_polish_icon($key, 'ad-ra-icon') : '';
    return $icon ?: '<span class="ad-ra-meta-icon-fallback" aria-hidden="true">' . esc_html($fallback) . '</span>';
}

function andam_recipe_archive_selected_chips($filters) {
    $chips = [];
    foreach (['age', 'meal', 'texture'] as $kind) {
        $taxonomy = andam_recipe_archive_taxonomy($kind);
        if (!$taxonomy) continue;
        $ids = $kind === 'age' ? [] : $filters[$kind];
        if ($kind === 'age' && !empty($filters['age'])) {
            $groups = andam_age_filter_groups('recipe');
            $group = $groups[$filters['age']] ?? null;
            if ($group) $chips[] = ['type' => 'age', 'id' => $group['key'], 'label' => $group['label']];
        }
        foreach ($ids as $id) {
            $term = get_term($id, $taxonomy);
            if ($term && !is_wp_error($term)) $chips[] = ['type' => $kind, 'id' => (int) $id, 'label' => $term->name];
        }
    }
    foreach ($filters['ingredients'] as $id) {
        if (get_post_type($id) === 'ingredient') $chips[] = [
            'type' => 'ingredients', 'id' => (int) $id, 'label' => get_the_title($id),
        ];
    }
    return $chips;
}

function andam_recipe_archive_render_card($post_id, $filters, $use_heading = true) {
    $title = get_the_title($post_id);
    $url = get_permalink($post_id);
    $term_groups = [];
    foreach (['age', 'meal', 'texture'] as $kind) {
        $taxonomy = andam_recipe_archive_taxonomy($kind);
        $term_groups[$kind] = $taxonomy ? get_the_terms($post_id, $taxonomy) : [];
    }
    global $wpdb;
    $ingredients = [];
    if (function_exists('andam_db_table_names')) {
        $table = andam_db_table_names()['recipe_ingredients'] ?? '';
        if ($table && preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            $ingredients = $wpdb->get_results($wpdb->prepare(
                "SELECT p.ID, p.post_title FROM {$table} AS ri INNER JOIN {$wpdb->posts} AS p ON p.ID = ri.ingredient_id WHERE ri.recipe_id = %d AND p.post_type = 'ingredient' AND p.post_status = 'publish' ORDER BY ri.sort_order, ri.id",
                $post_id
            ));
        }
    }
    $visible_ingredients = array_slice($ingredients, 0, 2);
    $extra = max(0, count($ingredients) - 2);
    ?>
    <article class="ad-ra-card">
        <a class="ad-ra-card-image" href="<?php echo esc_url($url); ?>" aria-label="<?php echo esc_attr($title); ?>">
            <?php if (has_post_thumbnail($post_id)) :
                echo get_the_post_thumbnail($post_id, 'medium_large', ['loading' => 'lazy', 'decoding' => 'async']);
            else : ?><span>Chưa có ảnh</span><?php endif; ?>
        </a>
        <div class="ad-ra-card-body">
            <?php if ($use_heading) : ?>
                <h3><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($title); ?></a></h3>
            <?php else : ?>
                <div class="ad-ra-card-title"><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($title); ?></a></div>
            <?php endif; ?>
            <div class="ad-ra-meta">
                <?php foreach (['age' => ['recipe_meta_age', '▦'], 'meal' => ['recipe_meta_meal', '◷'], 'texture' => ['recipe_meta_texture', '≋']] as $kind => $icon_settings) :
                    $terms = $term_groups[$kind];
                    if (!$terms || is_wp_error($terms)) continue;
                    $labels = $kind === 'age' ? andam_age_display_labels($terms) : array_map(static function ($term) { return $term->name; }, $terms); ?>
                    <p><?php echo andam_recipe_archive_fixed_icon($icon_settings[0], $icon_settings[1]); ?><span><?php echo esc_html(implode(', ', $labels)); ?></span></p>
                <?php endforeach; ?>
            </div>
            <?php if ($ingredients) : ?>
                <div class="ad-ra-card-ingredients">
                    <?php foreach ($visible_ingredients as $ingredient) : ?>
                        <button type="button" class="ad-ra-recipe-tag ad-ip-direct-trigger<?php echo in_array((int) $ingredient->ID, $filters['ingredients'], true) ? ' is-selected' : ''; ?>" data-ad-ingredient-preview="<?php echo esc_attr((string) $ingredient->ID); ?>" aria-label="Xem nhanh <?php echo esc_attr($ingredient->post_title); ?>">
                            <?php echo andam_recipe_archive_icon('post', $ingredient->ID); ?>
                            <span class="ad-ip-inline-label"><?php echo esc_html($ingredient->post_title); ?></span>
                        </button>
                    <?php endforeach; ?>
                    <?php if ($extra) : ?>
                        <button type="button" class="ad-ra-ingredient-more" data-ad-recipe-id="<?php echo esc_attr((string) $post_id); ?>" aria-expanded="false" aria-label="Xem tất cả <?php echo esc_attr((string) count($ingredients)); ?> nguyên liệu">+<?php echo esc_html((string) $extra); ?></button>
                        <div class="ad-ra-ingredient-template" hidden>
                            <strong>Nguyên liệu trong công thức</strong>
                            <div class="ad-ra-ingredient-popover-tags">
                                <?php foreach ($ingredients as $ingredient) : ?>
                                    <span data-ad-ingredient-id="<?php echo esc_attr((string) $ingredient->ID); ?>" class="ad-ra-recipe-tag<?php echo in_array((int) $ingredient->ID, $filters['ingredients'], true) ? ' is-selected' : ''; ?>">
                                        <?php echo andam_recipe_archive_icon('post', $ingredient->ID); ?>
                                        <?php echo esc_html($ingredient->post_title); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </article>
    <?php
}

/** Reusable server-rendered results for regular page loads and AJAX. */
function andam_recipe_archive_render_results($query, $filters, $archive_url, $page = 1) {
    ?>
    <div class="ad-ra-results-head">
        <h2>GỢI Ý CÔNG THỨC CHO BA MẸ</h2>
    </div>
    <div class="ad-ra-selected" aria-label="Bộ lọc đang áp dụng">
        <?php foreach (andam_recipe_archive_selected_chips($filters) as $chip) : ?>
            <button type="button" class="ad-ra-selected-chip" data-remove-kind="<?php echo esc_attr($chip['type']); ?>" data-remove-id="<?php echo esc_attr((string) $chip['id']); ?>">
                <?php echo $chip['type'] === 'age' ? andam_recipe_archive_icon('term', (andam_age_filter_groups('recipe')[$chip['id']]['icon_term_id'] ?? 0)) : andam_recipe_archive_icon($chip['type'] === 'ingredients' ? 'post' : 'term', $chip['id']); ?><?php echo esc_html($chip['label']); ?><span aria-hidden="true">×</span>
                <span class="screen-reader-text">Bỏ tiêu chí <?php echo esc_html($chip['label']); ?></span>
            </button>
        <?php endforeach; ?>
    </div>
    <p class="ad-ra-count"><?php echo esc_html(number_format_i18n((int) $query->found_posts)); ?> công thức</p>
    <?php if ($query->have_posts()) : ?>
        <div class="ad-ra-results-list">
            <?php while ($query->have_posts()) : $query->the_post();
                andam_recipe_archive_render_card(get_the_ID(), $filters);
            endwhile; ?>
        </div>
        <?php if ((int) $query->max_num_pages > 1) : ?>
            <nav class="ad-ra-pagination" aria-label="Phân trang công thức">
                <?php
                $links = paginate_links([
                    'base' => trailingslashit($archive_url) . 'page/%#%/',
                    'format' => '', 'current' => max(1, $page),
                    'total' => (int) $query->max_num_pages,
                    'prev_text' => '‹ Trước', 'next_text' => 'Tiếp ›',
                    'add_args' => andam_recipe_archive_query_args_for_links($filters),
                ]);
                // paginate_links generates HTML links and handles URLs/args.
                echo $links ? wp_kses_post($links) : '';
                ?>
            </nav>
        <?php endif; ?>
    <?php else : ?>
        <div class="ad-empty" role="status">Không tìm thấy Công thức phù hợp. Ba mẹ thử thay đổi hoặc bỏ bớt tiêu chí nhé.</div>
    <?php endif;
    wp_reset_postdata();
}

function andam_recipe_archive_ajax() {
    if (!check_ajax_referer('andam_recipe_archive', 'nonce', false)) {
        wp_send_json_error(['message' => 'Phiên lọc đã hết hạn. Vui lòng tải lại trang.'], 403);
    }
    $filters = andam_recipe_archive_parse_filters(wp_unslash($_POST));
    $raw_page = $_POST['page_number'] ?? 1;
    $page = is_scalar($raw_page) ? max(1, min(10000, absint($raw_page))) : 1;
    $query = new WP_Query(andam_recipe_archive_base_query_args($filters, $page));
    ob_start();
    andam_recipe_archive_render_results($query, $filters, get_post_type_archive_link('recipe') ?: home_url('/'), $page);
    $html = ob_get_clean();
    wp_send_json_success(['html' => $html]);
}
add_action('wp_ajax_andam_recipe_archive', 'andam_recipe_archive_ajax');
add_action('wp_ajax_nopriv_andam_recipe_archive', 'andam_recipe_archive_ajax');

function andam_recipe_archive_assets() {
    if (!is_post_type_archive('recipe')) return;
    $root = get_template_directory();
    $uri = get_template_directory_uri();
    foreach (['assets/css/recipe-archive.css' => 'andam-recipe-archive'] as $relative => $handle) {
        if (file_exists($root . '/' . $relative)) wp_enqueue_style($handle, $uri . '/' . $relative, ['andam-theme'], (string) filemtime($root . '/' . $relative));
    }
    $relative = 'assets/js/recipe-archive.js';
    if (!file_exists($root . '/' . $relative)) return;
    wp_enqueue_script('andam-recipe-archive', $uri . '/' . $relative, [], (string) filemtime($root . '/' . $relative), true);
    wp_localize_script('andam-recipe-archive', 'AndamRecipeArchive', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('andam_recipe_archive'),
        'archiveUrl' => get_post_type_archive_link('recipe') ?: '',
    ]);
}
add_action('wp_enqueue_scripts', 'andam_recipe_archive_assets', 90);
