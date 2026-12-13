<?php
/** Bài 04.2E: Trang chủ lọc Tháng tuổi AND (các Nguyên liệu OR). */
defined('ABSPATH') || exit;
function andam_home_taxonomy($kind) {
    $candidates = [
        'age' => ['age_month', 'age_months'],
        'meal' => ['meal_type', 'recipe_meal_type'],
        'texture' => ['texture', 'recipe_texture'],
    ];
    foreach ($candidates[$kind] ?? [] as $taxonomy) {
        if (taxonomy_exists($taxonomy) && is_object_in_taxonomy('recipe', $taxonomy)) return $taxonomy;
    }
    return '';
}
function andam_home_terms($kind) {
    $taxonomy = andam_home_taxonomy($kind);
    if (!$taxonomy) return [];
    if (function_exists('andam_get_ordered_terms')) return andam_get_ordered_terms($taxonomy);
    $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC']);
    return is_wp_error($terms) ? [] : $terms;
}
function andam_home_ingredients() {
    if (!function_exists('andam_home_curated_ingredient_ids')) return [];
    $ids = andam_home_curated_ingredient_ids();
    if (!$ids || !post_type_exists('ingredient')) return [];
    return get_posts(['post_type' => 'ingredient', 'post_status' => 'publish', 'post__in' => $ids, 'posts_per_page' => count($ids), 'orderby' => 'post__in']);
}
function andam_home_parse_filters($source) {
    $source = is_array($source) ? $source : [];
    $raw_age = $source['ad_age'] ?? 0;
    if (is_array($raw_age)) $raw_age = reset($raw_age);
    $age = andam_age_filter_normalize($raw_age, 'recipe');
    $raw = $source['ad_ingredients'] ?? [];
    if (is_string($raw)) $raw = explode(',', $raw);
    if (!is_array($raw)) $raw = [];
    $ingredients = [];
    foreach (array_slice($raw, 0, 30) as $value) {
        if (!is_scalar($value)) continue;
        $id = absint($value);
        if ($id && !in_array($id, $ingredients, true)) $ingredients[] = $id;
    }
    return ['age' => $age, 'ingredients' => $ingredients];
}
function andam_home_has_filters($filters) {
    return !empty($filters['age']) || !empty($filters['ingredients']);
}
function andam_home_featured_ids() {
    $raw = get_option('andam_home_featured_recipes', []);
    if (!is_array($raw)) return [];
    $ids = [];
    foreach ($raw as $value) {
        $id = absint($value);
        if ($id && !in_array($id, $ids, true)) $ids[] = $id;
        if (count($ids) >= 6) break;
    }
    return $ids;
}
function andam_home_query_recipes($filters) {
    if (!post_type_exists('recipe')) return null;
    $args = ['post_type' => 'recipe', 'post_status' => 'publish', 'posts_per_page' => 6, 'ignore_sticky_posts' => true, 'no_found_rows' => true];
    if (!andam_home_has_filters($filters)) {
        $ids = andam_home_featured_ids();
        if (!$ids) return null;
        $args['post__in'] = $ids;
        $args['orderby'] = 'post__in';
        return new WP_Query($args);
    }
    if (!empty($filters['age'])) {
        $tax = andam_home_taxonomy('age');
         $ids = andam_age_filter_term_ids($filters['age'], 'recipe');
        if (!$tax || !$ids) return null;
        $args['tax_query'] = [[ 'taxonomy' => $tax, 'field' => 'term_id', 'terms' => $ids, 'operator' => 'IN', 'include_children' => false ]];
    }
    if (!empty($filters['ingredients'])) {
        if (!function_exists('andam_db_table_names')) return null;
        foreach ($filters['ingredients'] as $ingredient_id) {
            if (get_post_type($ingredient_id) !== 'ingredient' || get_post_status($ingredient_id) !== 'publish') return null;
        }
        global $wpdb;
        $tables = andam_db_table_names();
        $table = $tables['recipe_ingredients'];
        $placeholders = implode(',', array_fill(0, count($filters['ingredients']), '%d'));
        $sql = $wpdb->prepare("SELECT DISTINCT recipe_id FROM {$table} WHERE ingredient_id IN ({$placeholders})", $filters['ingredients']);
        $ids = $wpdb->get_col($sql);
        if (!$ids || $wpdb->last_error !== '') return null;
        $args['post__in'] = array_map('absint', $ids);
    }
    $args['orderby'] = 'date';
    $args['order'] = 'DESC';
    return new WP_Query($args);
}
function andam_home_card_age_term($post_id, $selected_age = 0) {
    $taxonomy = andam_home_taxonomy('age');
    if (!$taxonomy) return null;
    $terms = get_the_terms($post_id, $taxonomy);
    if (!$terms || is_wp_error($terms)) return null;
    if ($selected_age) {
        foreach ($terms as $term) {
            if (in_array((int) $term->term_id, andam_age_filter_term_ids($selected_age, 'recipe'), true)) return $term;
        }
    }
    usort($terms, function ($a, $b) {
        $oa = get_term_meta($a->term_id, 'andam_sort_order', true);
        $ob = get_term_meta($b->term_id, 'andam_sort_order', true);
        $a_order = $oa === '' ? PHP_INT_MAX : (int) $oa;
        $b_order = $ob === '' ? PHP_INT_MAX : (int) $ob;
        return ($a_order <=> $b_order) ?: strnatcasecmp($a->name, $b->name);
    });
    return $terms[0];
}
function andam_home_card_age($post_id, $selected_age = 0) {
    $term = andam_home_card_age_term($post_id, $selected_age);
    if (!$term) return '';
    $tax = andam_home_taxonomy('age');
    $terms = $tax ? get_the_terms($post_id, $tax) : [];
    $labels = andam_age_display_labels($terms);
    return in_array('10 - 11 tháng', $labels, true) && in_array($term->slug, ['10-thang', '11-thang'], true) ? '10 - 11 tháng' : $term->name;
}
function andam_home_card_ingredients($recipe_id) {
    if (!function_exists('andam_db_table_names')) return [];
    global $wpdb;
    $tables = andam_db_table_names();
    $table = $tables['recipe_ingredients'];
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT i.ID, i.post_title FROM {$table} ri INNER JOIN {$wpdb->posts} i ON i.ID = ri.ingredient_id WHERE ri.recipe_id = %d AND i.post_type = 'ingredient' AND i.post_status = 'publish' ORDER BY ri.sort_order ASC, ri.id ASC",
        $recipe_id
    ));
    return is_array($rows) ? $rows : [];
}
function andam_home_render_card($post_id, $filters) {
    $title = get_the_title($post_id);
    $url = get_permalink($post_id);
    $age_term = andam_home_card_age_term($post_id, $filters['age'] ?? 0);
    $age = andam_home_card_age($post_id, $filters['age'] ?? 0);
    $ingredients = andam_home_card_ingredients($post_id);
    $first = $ingredients[0] ?? null;
    $extra = max(0, count($ingredients) - 1);
    $selected = array_map('absint', $filters['ingredients'] ?? []);
    $popover_id = 'ad-ingredients-' . (int)$post_id;
    ?>
    <article class="ad-home-recipe-card">
        <a href="<?php echo esc_url($url); ?>" class="ad-home-recipe-media" aria-label="<?php echo esc_attr($title); ?>">
            <?php if (has_post_thumbnail($post_id)) : ?>
                <?php echo get_the_post_thumbnail($post_id, 'medium_large', ['loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 600px) 35vw, (max-width: 900px) 32vw, 185px']); ?>
            <?php else : ?>
                <span class="ad-home-recipe-placeholder"><span aria-hidden="true">🍽️</span><span>Chưa có ảnh</span></span>
            <?php endif; ?>
            <?php if ($age !== '') : ?>
                <span class="ad-home-recipe-age"><span class="ad-card-calendar" aria-hidden="true">
                    <?php echo $age_term && function_exists('andam_entity_term_icon_id') && andam_entity_term_icon_id($age_term->term_id) ? andam_polish_image(andam_entity_term_icon_id($age_term->term_id), 'ad-age-term-icon') : andam_ui_icon('calendar'); ?>
                </span><?php echo esc_html($age); ?></span>
            <?php endif; ?>
        </a>
        <div class="ad-home-recipe-info">
            <h3><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($title); ?></a></h3>
            <?php if ($first) : ?>
                <div class="ad-home-recipe-ingredients">
                    <button type="button" class="ad-home-recipe-ingredient ad-ip-direct-trigger<?php echo in_array((int)$first->ID, $selected, true) ? ' is-selected' : ''; ?>" data-ad-ingredient-preview="<?php echo esc_attr((string) $first->ID); ?>" aria-label="Xem nhanh <?php echo esc_attr($first->post_title); ?>">
                        <?php if (function_exists('andam_polish_ingredient_label')) andam_polish_ingredient_label($first->ID, $first->post_title); else echo esc_html($first->post_title); ?>
                    </button>
                    <?php if ($extra > 0) : ?>
                        <button type="button" class="ad-home-recipe-extra" data-ad-recipe-id="<?php echo esc_attr((string) $post_id); ?>" aria-label="Xem tất cả <?php echo esc_attr((string)count($ingredients)); ?> nguyên liệu" aria-expanded="false" aria-controls="<?php echo esc_attr($popover_id); ?>">+<?php echo esc_html((string)$extra); ?></button>
                    <?php endif; ?>
                </div>
                <?php if ($extra > 0) : ?>
                    <div class="ad-home-ingredient-popover" id="<?php echo esc_attr($popover_id); ?>" hidden>
                        <button type="button" class="ad-home-popover-close" aria-label="Đóng danh sách nguyên liệu">×</button>
                        <ul class="ad-home-popover-list">
                            <?php foreach ($ingredients as $ingredient) : ?>
                                <li data-ad-ingredient-id="<?php echo esc_attr((string) $ingredient->ID); ?>" class="ad-home-popover-chip<?php echo in_array((int)$ingredient->ID, $selected, true) ? ' is-selected' : ''; ?>">
                                    <?php if (function_exists('andam_polish_ingredient_label')) andam_polish_ingredient_label($ingredient->ID, $ingredient->post_title); else echo esc_html($ingredient->post_title); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </article>
    <?php
}
function andam_home_render_results($filters) {
    $query = andam_home_query_recipes($filters);
    if (!$query || !$query->have_posts()) {
        echo '<div class="ad-empty">';
        echo andam_home_has_filters($filters) ? 'Không tìm thấy Công thức phù hợp.' : 'Chưa có Công thức gợi ý. Admin hãy chọn Công thức trong phần Giao diện.';
        echo '</div>';
        return false;
    }
    echo '<div class="ad-home-carousel" tabindex="0" aria-label="Các công thức ăn dặm gợi ý">';
    while ($query->have_posts()) { $query->the_post(); andam_home_render_card(get_the_ID(), $filters); }
    echo '</div>';
    wp_reset_postdata();
    return true;
}
function andam_home_register_admin_page() {
    add_theme_page('Công thức gợi ý Trang chủ', 'Công thức gợi ý', 'manage_options', 'andam-home-featured', 'andam_home_render_admin_page');
}
add_action('admin_menu', 'andam_home_register_admin_page');
function andam_home_render_admin_page() {
    if (!current_user_can('manage_options')) wp_die('Không có quyền truy cập.');
    $selected = andam_home_featured_ids();
    $recipes = get_posts(['post_type' => 'recipe', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC']);
    echo '<div class="wrap"><h1>Công thức gợi ý Trang chủ</h1><p>Chọn tối đa sáu Công thức, không bắt buộc có video. Thứ tự các vị trí là thứ tự hiển thị.</p>';
    if (isset($_GET['saved']) && $_GET['saved'] === '1') echo '<div class="notice notice-success"><p>Đã lưu Công thức.</p></div>';
    if (isset($_GET['error']) && $_GET['error'] === 'duplicate') echo '<div class="notice notice-error"><p>Không được chọn Công thức trùng nhau.</p></div>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="andam_save_home_featured">';
    wp_nonce_field('andam_save_home_featured');
    for ($i=0; $i<6; $i++) {
        echo '<p><label><strong>Vị trí ' . ($i+1) . '</strong> <select name="featured_ids[]" style="min-width:320px;max-width:100%"><option value="">— Chưa chọn —</option>';
        foreach ($recipes as $recipe) echo '<option value="' . esc_attr((string)$recipe->ID) . '" ' . selected($selected[$i] ?? 0, $recipe->ID, false) . '>' . esc_html($recipe->post_title) . '</option>';
        echo '</select></label></p>';
    }
    submit_button('Lưu Công thức gợi ý');
    echo '</form></div>';
}
function andam_home_save_featured() {
    if (!current_user_can('manage_options')) wp_die('Không có quyền lưu.');
    check_admin_referer('andam_save_home_featured');
    $raw = isset($_POST['featured_ids']) ? wp_unslash($_POST['featured_ids']) : [];
    if (!is_array($raw)) wp_die('Dữ liệu không hợp lệ.');
    $ids = [];
    foreach (array_slice($raw, 0, 6) as $value) {
        if (!is_scalar($value)) wp_die('ID không hợp lệ.');
        $id = absint($value);
        if (!$id) continue;
        if (get_post_type($id) !== 'recipe' || get_post_status($id) !== 'publish') wp_die('Công thức không hợp lệ.');
        if (in_array($id, $ids, true)) { wp_safe_redirect(add_query_arg('error', 'duplicate', admin_url('themes.php?page=andam-home-featured'))); exit; }
        $ids[] = $id;
    }
    update_option('andam_home_featured_recipes', $ids, false);
    wp_safe_redirect(add_query_arg('saved', '1', admin_url('themes.php?page=andam-home-featured')));
    exit;
}
add_action('admin_post_andam_save_home_featured', 'andam_home_save_featured');
/**
 * Bộ lọc đầy đủ từ Session, chỉ dùng để hiển thị chip.
 * Trang chủ VẪN truy vấn Công thức theo hai nhóm visible.
 */
function andam_home_summary_filters_from_request() {
    $raw = isset($_POST['ad_full_filters']) && is_scalar($_POST['ad_full_filters'])
        ? (string) wp_unslash($_POST['ad_full_filters']) : '';
    if (strlen($raw) > 4096) return [];
    parse_str($raw, $data);
    if (!is_array($data)) return [];
    $result = ['age' => [], 'meal' => [], 'texture' => [], 'ingredients' => []];
    $mapping = [
        'age' => ['ad_age'],
        'meal' => ['ad_meal', 'ad_meal[]'],
        'texture' => ['ad_texture', 'ad_texture[]'],
        'ingredients' => ['ad_ingredients', 'ad_ingredients[]'],
    ];
    foreach ($mapping as $kind => $keys) {
        $values = [];
        foreach ($keys as $key) {
            if (!isset($data[$key])) continue;
            $incoming = is_array($data[$key]) ? $data[$key] : [$data[$key]];
            foreach (array_slice($incoming, 0, 30) as $item) {
                if (!is_scalar($item)) continue;
                if ($kind === 'age') {
                    $key = andam_age_filter_normalize($item, 'recipe');
                    if ($key && $key !== 'invalid' && !in_array($key, $values, true)) $values[] = $key;
                } else {
                    $id = absint($item);
                    if ($id && !in_array($id, $values, true)) $values[] = $id;
                }
            }
        }
        $result[$kind] = $kind === 'age' ? array_slice($values, 0, 1) : $values;
    }
    return $result;
}

/** Render nhãn chỉ xem, không có dấu X hoặc nút xóa. */
function andam_home_summary_html($full) {
    ob_start();
    foreach (['age', 'meal', 'texture', 'ingredients'] as $kind) {
        foreach ($full[$kind] ?? [] as $id) {
            $name = '';
            $icon_id = 0;
            if ($kind === 'age') {
                $groups = andam_age_filter_groups('recipe');
                $group = $groups[$id] ?? null;
                if (!$group) continue;
                $name = $group['label'];
                if (function_exists('andam_entity_term_icon_id')) $icon_id = andam_entity_term_icon_id($group['icon_term_id']);
            } elseif ($kind === 'ingredients') {
                if (get_post_type($id) !== 'ingredient' || get_post_status($id) !== 'publish') continue;
                $name = get_the_title($id);
                if (function_exists('andam_entity_post_icon_id')) $icon_id = andam_entity_post_icon_id($id);
            } else {
                $taxonomy = andam_home_taxonomy($kind);
                if (!$taxonomy) continue;
                $term = get_term($id, $taxonomy);
                if (!$term || is_wp_error($term)) continue;
                $name = $term->name;
                if (function_exists('andam_entity_term_icon_id')) $icon_id = andam_entity_term_icon_id($id);
            }
            if ($name === '') continue;
            echo '<span class="ad-home-session-chip">';
            if ($icon_id && wp_attachment_is_image($icon_id)) {
                echo wp_get_attachment_image($icon_id, 'thumbnail', false, [
                    'class' => 'ad-home-session-icon', 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async'
                ]);
            } elseif ($kind === 'age' && function_exists('andam_ui_icon')) {
                echo '<span class="ad-home-session-fallback" aria-hidden="true">' . andam_ui_icon('calendar') . '</span>';
            }
            echo '<span>' . esc_html($name) . '</span></span>';
        }
    }
    return ob_get_clean();
}

function andam_home_ajax_recipes() {
    if (!check_ajax_referer('andam_home_recipes', 'nonce', false)) wp_send_json_error(['message' => 'Phiên truy cập đã hết hạn.'], 403);
    $filters = andam_home_parse_filters(wp_unslash($_POST));
    ob_start();
    $has_results = andam_home_render_results($filters);
    wp_send_json_success([
        'html' => ob_get_clean(),
        'filtered' => andam_home_has_filters($filters),
        'hasResults' => (bool) $has_results,
        'summaryHtml' => andam_home_summary_html(andam_home_summary_filters_from_request()),
    ]);
}
add_action('wp_ajax_andam_home_recipes', 'andam_home_ajax_recipes');
add_action('wp_ajax_nopriv_andam_home_recipes', 'andam_home_ajax_recipes');
function andam_home_enqueue_assets() {
    if (!is_front_page()) return;
    $css_file = '/assets/css/home-recipes.css';
    if (file_exists(get_template_directory() . $css_file)) wp_enqueue_style('andam-home-recipes', get_template_directory_uri() . $css_file, ['andam-theme'], (string)filemtime(get_template_directory() . $css_file));
    $js_file = '/assets/js/home-recipes.js';
    if (!file_exists(get_template_directory() . $js_file)) return;
    wp_enqueue_script('andam-home-recipes', get_template_directory_uri() . $js_file, [], (string)filemtime(get_template_directory() . $js_file), true);
    wp_localize_script('andam-home-recipes', 'AndamHome', ['ajaxUrl' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('andam_home_recipes'), 'archiveUrl' => get_post_type_archive_link('recipe') ?: '']);
}
add_action('wp_enqueue_scripts', 'andam_home_enqueue_assets');

/** CSS chế độ chỉ xem bộ lọc trên Trang chủ (04.3D.1). */
function andam_home_session_summary_css() {
    if (!is_front_page()) return;
    $file = '/assets/css/home-session-summary.css';
    $path = get_template_directory() . $file;
    if (!file_exists($path)) return;
    wp_enqueue_style(
        'andam-home-session-summary',
        get_template_directory_uri() . $file,
        [],
        (string) filemtime($path)
    );
}
add_action('wp_enqueue_scripts', 'andam_home_session_summary_css', 100);
