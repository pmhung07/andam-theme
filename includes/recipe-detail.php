<?php
/**
 * Bài 04.4A — Các hàm đọc dữ liệu Trang Công thức chi tiết.
 * Chỉ đọc dữ liệu, không thay đổi cấu trúc database.
 */
defined('ABSPATH') || exit;

function andam_detail_table($key) {
    if (!function_exists('andam_db_table_names')) return '';
    $names = andam_db_table_names();
    $name = $names[$key] ?? '';
    return is_string($name) && preg_match('/^[a-zA-Z0-9_]+$/', $name) ? $name : '';
}

function andam_detail_taxonomy($kind) {
    if (function_exists('andam_recipe_archive_taxonomy')) {
        $value = andam_recipe_archive_taxonomy($kind);
        if ($value) return $value;
    }
    $options = [
        'age' => ['age_month', 'age_months'],
        'meal' => ['meal_type', 'recipe_meal_type'],
        'texture' => ['texture', 'recipe_texture'],
    ];
    foreach ($options[$kind] ?? [] as $name) {
        if (taxonomy_exists($name) && is_object_in_taxonomy('recipe', $name)) return $name;
    }
    return '';
}

function andam_detail_terms($recipe_id, $kind) {
    $taxonomy = andam_detail_taxonomy($kind);
    if (!$taxonomy) return [];
    $terms = get_the_terms($recipe_id, $taxonomy);
    if (!is_array($terms) || is_wp_error($terms)) return [];
    usort($terms, static function ($a, $b) {
        $a_sort = get_term_meta($a->term_id, 'andam_sort_order', true);
        $b_sort = get_term_meta($b->term_id, 'andam_sort_order', true);
        $x = $a_sort === '' ? PHP_INT_MAX : (int) $a_sort;
        $y = $b_sort === '' ? PHP_INT_MAX : (int) $b_sort;
        return ($x <=> $y) ?: strnatcasecmp($a->name, $b->name);
    });
    return $terms;
}

function andam_detail_ingredients($recipe_id) {
    global $wpdb;
    $table = andam_detail_table('recipe_ingredients');
    if (!$table) return [];
    $sql = $wpdb->prepare(
        "SELECT p.ID, p.post_title, ri.knowledge_id
         FROM {$table} AS ri
         INNER JOIN {$wpdb->posts} AS p ON p.ID = ri.ingredient_id
         WHERE ri.recipe_id = %d
           AND p.post_type = 'ingredient'
           AND p.post_status = 'publish'
         ORDER BY ri.sort_order ASC, ri.id ASC",
        $recipe_id
    );
    $rows = $wpdb->get_results($sql);
    return is_array($rows) && !$wpdb->last_error ? $rows : [];
}

function andam_detail_equipment($recipe_id) {
    global $wpdb;
    $table = andam_detail_table('recipe_equipment');
    if (!$table) return [];
    $sql = $wpdb->prepare(
        "SELECT p.ID, p.post_title
         FROM {$table} AS re
         INNER JOIN {$wpdb->posts} AS p ON p.ID = re.equipment_id
         WHERE re.recipe_id = %d
           AND p.post_type = 'equipment'
           AND p.post_status = 'publish'
         ORDER BY re.sort_order ASC, re.id ASC",
        $recipe_id
    );
    $rows = $wpdb->get_results($sql);
    return is_array($rows) && !$wpdb->last_error ? $rows : [];
}

function andam_detail_related($recipe_id, $limit = 4) {
    global $wpdb;
    $table = andam_detail_table('content_relations');
    if (!$table) return [];
    $sql = $wpdb->prepare(
        "SELECT p.ID
         FROM {$table} AS cr
         INNER JOIN {$wpdb->posts} AS p ON p.ID = cr.target_post_id
         WHERE cr.source_post_id = %d
           AND cr.relation_type = 'related'
           AND p.post_type = 'recipe'
           AND p.post_status = 'publish'
           AND p.ID <> %d
         ORDER BY cr.sort_order ASC, cr.id ASC
         LIMIT %d",
        $recipe_id, $recipe_id, max(1, min(12, (int) $limit))
    );
    $ids = $wpdb->get_col($sql);
    if (!is_array($ids) || $wpdb->last_error) return [];
    return array_values(array_unique(array_map('absint', $ids)));
}

/** Ảnh icon CPT đã thiết lập tại Admin; không tạo đường dẫn ảnh giả. */
function andam_detail_icon($post_id) {
    if (!function_exists('andam_entity_post_icon_id')) return '';
    $id = absint(andam_entity_post_icon_id($post_id));
    return $id ? wp_get_attachment_image($id, 'thumbnail', false, [
        'class' => 'ad-detail-item-icon', 'loading' => 'lazy', 'alt' => '',
    ]) : '';
}

function andam_detail_meta_icon($key, $fallback = '') {
    if (function_exists('andam_polish_icon')) {
        $html = andam_polish_icon($key, 'ad-detail-meta-icon');
        if ($html) return $html;
    }
    return '<span class="ad-detail-meta-fallback" aria-hidden="true">' . esc_html($fallback) . '</span>';
}

function andam_detail_enqueue() {
    if (!is_singular('recipe')) return;
    $relative = 'assets/css/recipe-detail.css';
    $path = get_template_directory() . '/' . $relative;
    if (!file_exists($path)) return;
    wp_enqueue_style('andam-recipe-detail', get_template_directory_uri() . '/' . $relative,
        ['andam-theme'], (string) filemtime($path));
}
add_action('wp_enqueue_scripts', 'andam_detail_enqueue', 35);

/**
 * 04.4B: Các helpers chỉ đọc; dữ liệu chưa xác minh thì không tự bịa ra.
 */
function andam_detail_table_columns($table) {
    static $cache = [];
    if (!$table || !preg_match('/^[A-Za-z0-9_]+$/', $table)) return [];
    if (array_key_exists($table, $cache)) return $cache[$table];
    global $wpdb;
    $rows = $wpdb->get_results("SHOW COLUMNS FROM `{$table}`", ARRAY_A);
    $cache[$table] = (!$wpdb->last_error && is_array($rows))
        ? array_column($rows, 'Field') : [];
    return $cache[$table];
}

/**
 * Phát hiện cột định lượng trên DB thực, hỗ trợ cặp số + đơn vị
 * hoặc một cột mô tả định lượng. Không mặc định gán g/ml.
 * Có thể mở rộng ánh xạ bằng filter khi schema hiện tại sử dụng tên khác.
 */
function andam_detail_quantity_map() {
    $table = andam_detail_table('recipe_ingredients');
    $columns = andam_detail_table_columns($table);
    $pick = static function ($names) use ($columns) {
        foreach ($names as $name) if (in_array($name, $columns, true)) return $name;
        return '';
    };
    $map = [
        'text' => $pick(['quantity_text', 'quantity_label', 'amount_text', 'quantity_display', 'quantity']),
        'number' => $pick(['quantity_value', 'amount_value', 'amount', 'qty', 'weight']),
        'unit' => $pick(['quantity_unit', 'amount_unit', 'unit', 'unit_name']),
    ];
    $map = apply_filters('andam_detail_quantity_columns', $map, $columns);
    foreach ($map as $key => $column) {
        if (!in_array($column, $columns, true)) $map[$key] = '';
    }
    return $map;
}

function andam_detail_ingredients_complete($recipe_id) {
    global $wpdb;
    $table = andam_detail_table('recipe_ingredients');
    if (!$table) return [];
    $map = andam_detail_quantity_map();
    $select = 'ri.id AS relation_id, p.ID, p.post_title, ri.knowledge_id, ri.note';
    foreach (['text', 'number', 'unit'] as $kind) {
        $column = $map[$kind];
        if ($column) $select .= ", ri.`{$column}` AS quantity_{$kind}";
    }
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT {$select} FROM {$table} ri
         INNER JOIN {$wpdb->posts} p ON p.ID = ri.ingredient_id
         WHERE ri.recipe_id = %d AND p.post_type = 'ingredient'
           AND p.post_status = 'publish'
         ORDER BY ri.sort_order ASC, ri.id ASC", $recipe_id
    ));
    if ($wpdb->last_error || !is_array($rows)) return [];
    foreach ($rows as $row) {
        $text = isset($row->quantity_text) ? trim((string) $row->quantity_text) : '';
        $number = isset($row->quantity_number) ? trim((string) $row->quantity_number) : '';
        $unit = isset($row->quantity_unit) ? trim((string) $row->quantity_unit) : '';
        $row->andam_quantity = andam_detail_quantity_integer(
            $text !== '' ? (is_numeric($text) && $unit !== '' ? trim($text . ' ' . $unit) : $text)
            : trim($number . ' ' . $unit)
        );
    }
    return $rows;
}

/**
 * Lấy sản phẩm Affiliate đầu tiên hợp lệ, có thể dùng cả URL và ảnh.
 * Thứ tự theo cấu hình biên tập trong content_products.
 */
function andam_detail_affiliate_product($source_id) {
    static $cache = [];
    $source_id = absint($source_id);
    if (array_key_exists($source_id, $cache)) return $cache[$source_id];
    $cache[$source_id] = null;
    $table = andam_detail_table('content_products');
    if (!$table || !$source_id) return null;
    $columns = andam_detail_table_columns($table);
    if (!in_array('source_post_id', $columns, true) || !in_array('product_id', $columns, true)) return null;
    global $wpdb;
    $order = in_array('sort_order', $columns, true) ? 'cp.sort_order ASC, cp.id ASC' : 'cp.id ASC';
    $ids = $wpdb->get_col($wpdb->prepare(
        "SELECT cp.product_id FROM {$table} cp
         INNER JOIN {$wpdb->posts} p ON p.ID = cp.product_id
         WHERE cp.source_post_id = %d AND p.post_status = 'publish'
           AND p.post_type IN ('affiliate_product','product')
         ORDER BY {$order} LIMIT 30", $source_id
    ));
    if ($wpdb->last_error || !is_array($ids)) return null;
    foreach ($ids as $id) {
        $id = absint($id);
        $url = trim((string) get_post_meta($id, 'andam_affiliate_url', true));
        if (wp_http_validate_url($url) && strtolower((string) wp_parse_url($url, PHP_URL_SCHEME)) === 'https') {
            $cache[$source_id] = [
                'id' => $id,
                'url' => esc_url_raw($url, ['https']),
            ];
            break;
        }
    }
    return $cache[$source_id];
}

/** Sản phẩm gắn trực tiếp với Công thức, theo thứ tự Admin, không lấy gián tiếp từ Dụng cụ. */
function andam_detail_recipe_affiliate_products($recipe_id) {
    $recipe_id = absint($recipe_id);
    if (!$recipe_id || get_post_type($recipe_id) !== 'recipe') return [];
    // Core bảo đảm placement mặc định và sắp xếp theo sort_order, id.
    $rows = function_exists('andam_content_product_get_rows')
        ? andam_content_product_get_rows($recipe_id) : [];
    if (!is_array($rows)) return [];
    $items = []; $seen = [];
    foreach ($rows as $row) {
        $id = absint(is_array($row) ? ($row['product_id'] ?? 0) : ($row->product_id ?? 0));
        if (!$id || isset($seen[$id]) || get_post_type($id) !== 'affiliate_product' || get_post_status($id) !== 'publish') continue;
        $url = trim((string) get_post_meta($id, 'andam_affiliate_url', true));
        if (!wp_http_validate_url($url) || strtolower((string) wp_parse_url($url, PHP_URL_SCHEME)) !== 'https') continue;
        $title = trim((string) get_the_title($id));
        if ($title === '') continue;
        $seen[$id] = true;
        $items[] = ['id' => $id, 'title' => $title, 'url' => esc_url_raw($url, ['https'])];
    }
    return $items;
}

function andam_detail_affiliate_url($source_id) {
    $product = andam_detail_affiliate_product($source_id);
    return $product ? $product['url'] : '';
}

function andam_detail_knowledge_post($knowledge_id) {
    $id = absint($knowledge_id);
    return $id && get_post_type($id) === 'knowledge' && get_post_status($id) === 'publish'
        ? get_post($id) : null;
}

/** Icon dùng chung cấu hình tại Giao diện > Icon Trang chủ. */
function andam_detail_product_icon() {
    if (function_exists('andam_polish_icon')) {
        return andam_polish_icon('recipe_product_link', 'ad-detail-product-icon');
    }
    return '';
}

function andam_detail_product_button($source_id, $class = '') {
    $url = andam_detail_affiliate_url($source_id);
    if (!$url) return;
    $icon = andam_detail_product_icon();
    ?>
    <a class="ad-detail-product-link <?php echo esc_attr($class); ?>"
       href="<?php echo esc_url($url); ?>" target="_blank"
       rel="sponsored nofollow noopener noreferrer"
       aria-label="Tham khảo sản phẩm liên quan đến <?php echo esc_attr(get_the_title($source_id)); ?>">
        <?php if ($icon) : ?>
            <span class="ad-detail-product-icon-wrap" aria-hidden="true"><?php echo $icon; ?></span>
        <?php else : ?>
            <span class="ad-detail-product-icon-fallback" aria-hidden="true">↗</span>
        <?php endif; ?>
        <span class="ad-detail-product-text">Tham khảo<span>sản phẩm</span></span>
    </a>
    <?php
}

/** Ưu tiên ảnh của sản phẩm Affiliate; nếu không có dùng ảnh Dụng cụ. */
function andam_detail_equipment_image($equipment_id) {
    $product = andam_detail_affiliate_product($equipment_id);
    if ($product && has_post_thumbnail($product['id'])) {
        return get_the_post_thumbnail($product['id'], 'medium', [
            'class' => 'ad-detail-equipment-image', 'loading' => 'lazy',
            'decoding' => 'async', 'alt' => '',
        ]);
    }
    if (has_post_thumbnail($equipment_id)) {
        return get_the_post_thumbnail($equipment_id, 'medium', [
            'class' => 'ad-detail-equipment-image', 'loading' => 'lazy',
            'decoding' => 'async', 'alt' => '',
        ]);
    }
    $icon = andam_detail_icon($equipment_id);
    return $icon ?: '<span class="ad-detail-image-placeholder" aria-hidden="true">🍽</span>';
}

/**
 * Hiển thị số nguyên, kể cả khi cột decimal trả về 60.000.
 * Nếu gặp chuỗi chứa đơn vị, chuẩn hóa phần số đứng đầu.
 */
function andam_detail_quantity_integer($value) {
    $value = trim((string) $value);
    if ($value === '') return '';
    if (preg_match('/^([0-9]+(?:[.,][0-9]+)?)(\s*)(.*)$/u', $value, $matches)) {
        $number = (int) round((float) str_replace(',', '.', $matches[1]));
        $unit = trim($matches[3]);
        if ($unit === '') return (string) $number;
        return $number . (preg_match('/^(g|kg|mg|ml|l)$/iu', $unit) ? '' : ' ') . $unit;
    }
    return $value; // Không sửa nội dung không nhận diện được.
}

/**
 * Loại nguyên liệu phổ biến "Nước" khỏi TIÊU CHÍ gợi ý Công thức.
 * Dùng slug để hoạt động cả khi term/post ID trên Local khác Production.
 * KHÔNG loại bỏ những Công thức có sử dụng Nước khỏi kết quả nếu
 * chúng phù hợp theo tháng tuổi, bữa ăn, kết cấu hoặc nguyên liệu khác.
 */
function andam_detail_is_suggestion_water($ingredient_id) {
    $ingredient_id = absint($ingredient_id);
    return $ingredient_id > 0
        && get_post_type($ingredient_id) === 'ingredient'
        && get_post_field('post_name', $ingredient_id) === 'nuoc';
}

function andam_detail_suggestion_ingredients($ingredient_ids) {
    $ids = array_values(array_unique(array_filter(array_map('absint', (array) $ingredient_ids))));
    return array_values(array_filter($ids, static function ($id) {
        return !andam_detail_is_suggestion_water($id);
    }));
}

/**
 * Gợi ý tự động từ chính tiêu chí của Công thức.
 * AND giữa nhóm; OR trong mỗi nhóm. Không tự mở rộng tuổi.
 */
function andam_detail_auto_filters($recipe_id) {
    $filters = ['age' => [], 'meal' => [], 'texture' => [], 'ingredients' => []];
    foreach (['age', 'meal', 'texture'] as $kind) {
        $filters[$kind] = array_map(static function ($term) { return (int) $term->term_id; }, andam_detail_terms($recipe_id, $kind));
    }
    foreach (andam_detail_ingredients($recipe_id) as $item) {
        $id = (int) $item->ID;
        if (!andam_detail_is_suggestion_water($id)) {
            $filters['ingredients'][] = $id;
        }
    }
    return $filters;
}

function andam_detail_session_filters($source) {
    $parsed = function_exists('andam_recipe_archive_parse_filters')
        ? andam_recipe_archive_parse_filters($source)
        : ['age' => 0, 'meal' => [], 'texture' => [], 'ingredients' => []];
    return [
        'age' => !empty($parsed['age']) ? andam_age_filter_term_ids($parsed['age'], 'recipe') : [],
        'meal' => array_values((array) ($parsed['meal'] ?? [])),
        'texture' => array_values((array) ($parsed['texture'] ?? [])),
        'ingredients' => array_values((array) ($parsed['ingredients'] ?? [])),
    ];
}

function andam_detail_filters_active($filters) {
    foreach (['age', 'meal', 'texture', 'ingredients'] as $kind) {
        if (!empty($filters[$kind])) return true;
    }
    return false;
}

function andam_detail_suggest_query($recipe_id, $filters, $limit = 4) {
    global $wpdb;
    $args = [
        'post_type' => 'recipe', 'post_status' => 'publish',
        'posts_per_page' => max(1, min(12, (int) $limit)),
        'post__not_in' => [(int) $recipe_id],
        'no_found_rows' => true, 'ignore_sticky_posts' => true,
        'orderby' => 'date', 'order' => 'DESC',
    ];
    $tax = ['relation' => 'AND'];
    foreach (['age', 'meal', 'texture'] as $kind) {
        $ids = array_values(array_unique(array_map('absint', (array) ($filters[$kind] ?? []))));
        if (!$ids) continue;
        $taxonomy = andam_detail_taxonomy($kind);
        if (!$taxonomy) return [];
        foreach ($ids as $id) {
            if (!$id || !term_exists($id, $taxonomy)) return [];
        }
        $tax[] = [
            'taxonomy' => $taxonomy, 'field' => 'term_id',
            'terms' => $ids, 'operator' => 'IN', 'include_children' => false,
        ];
    }
    if (count($tax) > 1) $args['tax_query'] = $tax;
    $original_ingredient_ids = array_values(array_unique(array_filter(array_map('absint', (array) ($filters['ingredients'] ?? [])))));
    $ingredient_ids = andam_detail_suggestion_ingredients($original_ingredient_ids);
    // Bộ lọc chỉ chọn Nước không phải là tiêu chí hữu ích để gợi ý.
    // Không trả về toàn bộ Công thức một cách ngoài ý muốn.
    if ($original_ingredient_ids && !$ingredient_ids && count($tax) === 1) {
        return [];
    }
    if ($ingredient_ids) {
        foreach ($ingredient_ids as $id) {
            if (get_post_type($id) !== 'ingredient' || get_post_status($id) !== 'publish') return [];
        }
        $table = andam_detail_table('recipe_ingredients');
        if (!$table) return [];
        $placeholders = implode(',', array_fill(0, count($ingredient_ids), '%d'));
        $matches = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT recipe_id FROM {$table} WHERE ingredient_id IN ({$placeholders})",
            $ingredient_ids
        ));
        if ($wpdb->last_error || !$matches) return [];
        $matches = array_values(array_diff(array_map('absint', $matches), [(int) $recipe_id]));
        if (!$matches) return [];
        $args['post__in'] = $matches;
        // WP_Query không áp dụng post__not_in cùng post__in.
        unset($args['post__not_in']);
    }
    $query = new WP_Query($args);
    return array_values(array_filter(array_map('absint', wp_list_pluck($query->posts, 'ID')), static function ($id) use ($recipe_id) {return $id !== (int) $recipe_id;}));
}

/**
 * Bài 04.4C: cùng card với Trang Công thức, không tái tạo một kiểu danh sách mới.
 * Session: chỉ hiển thị các nhãn đã chọn (không có nút x).
 */
function andam_detail_render_suggestions($recipe_id, $filters, $session_mode = false) {
    $ids = array_values(array_diff(andam_detail_suggest_query($recipe_id, $filters, 4), [(int) $recipe_id]));
    $expanded = false;
    if (!$ids && !$session_mode && !empty($filters['age'])) {
        $ids = andam_detail_suggest_query($recipe_id, [
            'age' => $filters['age'], 'meal' => [],
            'texture' => [], 'ingredients' => [],
        ], 4);
        $expanded = (bool) $ids;
    }
    if (!$ids && !$session_mode) {
        $ids = array_values(array_diff(andam_detail_related($recipe_id, 4), [(int) $recipe_id]));
        $expanded = (bool) $ids;
    }

    echo '<div class="ad-related-section-label" id="ad-related-heading">Gợi ý công thức phù hợp</div>';

    if ($session_mode && function_exists('andam_recipe_archive_selected_chips')) {
        $archive_filters = andam_detail_as_archive_filters($filters);
        $chips = andam_recipe_archive_selected_chips($archive_filters);
        if ($chips) {
            echo '<div class="ad-detail-related-chips" aria-label="Tiêu chí ba mẹ đã chọn">';
            foreach ($chips as $chip) {
                $icon = function_exists('andam_recipe_archive_icon')
                    ? andam_recipe_archive_icon(
                        $chip['type'] === 'ingredients' ? 'post' : 'term',
                        $chip['id']
                    ) : '';
                echo '<span class="ad-detail-related-chip">' . $icon . esc_html($chip['label']) . '</span>';
            }
            echo '</div>';
        }
    }

    echo '<p class="ad-detail-suggest-caption">Khám phá thêm các công thức phù hợp theo độ tuổi, kết cấu món ăn hoặc nguyên liệu mà ba mẹ đang quan tâm.</p>';
    if (!$ids) {
        echo '<p class="ad-detail-suggest-empty">Chưa tìm thấy Công thức liên quan phù hợp.</p>';
        return;
    }

    $archive_filters = andam_detail_as_archive_filters($filters);
    echo '<div class="ad-ra-results-list ad-detail-related-list">';
    foreach ($ids as $id) {
        if (function_exists('andam_recipe_archive_render_card')) {
            andam_recipe_archive_render_card($id, $archive_filters, false);
        } else {
            echo '<article class="ad-detail-related-item"><a href="' . esc_url(get_permalink($id)) . '">';
            if (has_post_thumbnail($id)) {
                echo get_the_post_thumbnail($id, 'medium', ['loading'=>'lazy','decoding'=>'async']);
            }
            echo '<div class="ad-detail-related-fallback-title">' . esc_html(get_the_title($id)) . '</div></a></article>';
        }
    }
    echo '</div>';
}

/** Chuyển dữ liệu gợi ý sang cấu trúc mà card Trang Công thức đang dùng. */
function andam_detail_as_archive_filters($filters) {
    return [
        'age' => !empty($filters['age']) ? andam_age_filter_normalize(reset($filters['age']), 'recipe') : '',
        'meal' => array_values(array_map('absint', (array) ($filters['meal'] ?? []))),
        'texture' => array_values(array_map('absint', (array) ($filters['texture'] ?? []))),
        'ingredients' => andam_detail_suggestion_ingredients($filters['ingredients'] ?? []),
    ];
}

/** SessionStorage chỉ có ở trình duyệt: dùng AJAX để đọc session khi có. */
function andam_detail_ajax_suggestions() {
    if (!check_ajax_referer('andam_detail_suggestions', 'nonce', false)) {
        wp_send_json_error(['message' => 'Phiên yêu cầu không hợp lệ.'], 403);
    }
    $recipe_id = isset($_POST['recipe_id']) ? absint($_POST['recipe_id']) : 0;
    if (get_post_type($recipe_id) !== 'recipe' || get_post_status($recipe_id) !== 'publish') {
        wp_send_json_error(['message' => 'Công thức không hợp lệ.'], 400);
    }
    $filters = andam_detail_session_filters(wp_unslash($_POST));
    if (!andam_detail_filters_active($filters)) {
        wp_send_json_error(['message' => 'Không có bộ lọc.'], 400);
    }
    ob_start();
    andam_detail_render_suggestions($recipe_id, $filters, true);
    $html = ob_get_clean();
    wp_send_json_success(['html' => $html]);
}
add_action('wp_ajax_andam_detail_suggestions', 'andam_detail_ajax_suggestions');
add_action('wp_ajax_nopriv_andam_detail_suggestions', 'andam_detail_ajax_suggestions');

/** Nạp tương tác Session chỉ ở trang Công thức chi tiết. */
function andam_detail_suggestions_enqueue() {
    if (!is_singular('recipe')) return;
    $file = 'assets/js/recipe-detail-suggestions.js';
    $path = get_template_directory() . '/' . $file;
    if (!file_exists($path)) return;
    wp_enqueue_script('andam-detail-suggestions', get_template_directory_uri() . '/' . $file, [], (string) filemtime($path), true);
    wp_localize_script('andam-detail-suggestions', 'AndamDetailSuggestions', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('andam_detail_suggestions'),
        'recipeId' => get_queried_object_id(),
    ]);
}
add_action('wp_enqueue_scripts', 'andam_detail_suggestions_enqueue');

/** CSS của card Trang Công thức cần nạp cả trên trang chi tiết. */
function andam_detail_archive_card_style() {
    if (!is_singular('recipe')) return;
    $file = 'assets/css/recipe-archive.css';
    $path = get_template_directory() . '/' . $file;
    if (!file_exists($path)) return;
    wp_enqueue_style('andam-detail-archive-cards', get_template_directory_uri() . '/' . $file,
        ['andam-recipe-detail'], (string) filemtime($path));
}
add_action('wp_enqueue_scripts', 'andam_detail_archive_card_style', 45);
