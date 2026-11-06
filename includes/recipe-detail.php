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
    $select = 'ri.id AS relation_id, p.ID, p.post_title, ri.knowledge_id';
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
        $row->andam_quantity = $text !== ''
            ? (is_numeric($text) && $unit !== '' ? trim($text . ' ' . $unit) : $text)
            : trim($number . ' ' . $unit);
    }
    return $rows;
}

/** Chỉ chọn sản phẩm đầu tiên được biên tập, có URL HTTPS và publish. */
function andam_detail_affiliate_url($source_id) {
    static $cache = [];
    $source_id = absint($source_id);
    if (array_key_exists($source_id, $cache)) return $cache[$source_id];
    $cache[$source_id] = '';
    $table = andam_detail_table('content_products');
    if (!$table || !$source_id) return '';
    $columns = andam_detail_table_columns($table);
    if (!in_array('source_post_id', $columns, true) || !in_array('product_id', $columns, true)) return '';
    global $wpdb;
    $order = in_array('sort_order', $columns, true) ? 'cp.sort_order ASC, cp.id ASC' : 'cp.id ASC';
    $products = $wpdb->get_col($wpdb->prepare(
        "SELECT cp.product_id FROM {$table} cp
         INNER JOIN {$wpdb->posts} p ON p.ID = cp.product_id
         WHERE cp.source_post_id = %d AND p.post_status = 'publish'
           AND p.post_type IN ('affiliate_product','product')
         ORDER BY {$order} LIMIT 20", $source_id
    ));
    if ($wpdb->last_error || !is_array($products)) return '';
    foreach ($products as $product_id) {
        $url = trim((string) get_post_meta((int) $product_id, 'andam_affiliate_url', true));
        if (wp_http_validate_url($url) && strtolower((string) wp_parse_url($url, PHP_URL_SCHEME)) === 'https') {
            $cache[$source_id] = esc_url_raw($url, ['https']);
            break;
        }
    }
    return $cache[$source_id];
}

function andam_detail_knowledge_post($knowledge_id) {
    $id = absint($knowledge_id);
    return $id && get_post_type($id) === 'knowledge' && get_post_status($id) === 'publish'
        ? get_post($id) : null;
}

function andam_detail_product_button($source_id, $class = '') {
    $url = andam_detail_affiliate_url($source_id);
    if (!$url) return;
    ?>
    <a class="ad-detail-product-link <?php echo esc_attr($class); ?>"
       href="<?php echo esc_url($url); ?>" target="_blank"
       rel="sponsored nofollow noopener noreferrer"
       aria-label="Tham khảo sản phẩm liên quan đến <?php echo esc_attr(get_the_title($source_id)); ?>">
        <span aria-hidden="true">↗</span><span>Tham khảo sản phẩm</span>
    </a>
    <?php
}

function andam_detail_equipment_image($equipment_id) {
    if (has_post_thumbnail($equipment_id)) {
        return get_the_post_thumbnail($equipment_id, 'medium', [
            'class' => 'ad-detail-equipment-image', 'loading' => 'lazy',
            'decoding' => 'async', 'alt' => '',
        ]);
    }
    $icon = andam_detail_icon($equipment_id);
    return $icon ?: '<span class="ad-detail-image-placeholder" aria-hidden="true">🍽</span>';
}
