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
