<?php
/**
 * AN DAM - Bai 04.3A: Backend query for the recipe archive.
 * No new tables. Uses the WP main query so pagination/SEO stay native.
 */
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

function andam_recipe_archive_parse_filters($source) {
    $source = is_array($source) ? $source : [];
    $result = [];
    foreach (['age' => 'ad_age', 'meal' => 'ad_meal', 'texture' => 'ad_texture'] as $key => $param) {
        $raw = $source[$param] ?? 0;
        if (is_array($raw)) $raw = reset($raw);
        $result[$key] = is_scalar($raw) ? absint($raw) : 0;
    }
    $raw = $source['ad_ingredients'] ?? [];
    if (is_string($raw)) $raw = explode(',', $raw);
    if (!is_array($raw)) $raw = [];
    $ids = [];
    foreach (array_slice($raw, 0, 60) as $value) {
        if (!is_scalar($value)) continue;
        $id = absint($value);
        if ($id && !in_array($id, $ids, true)) $ids[] = $id;
    }
    $result['ingredients'] = $ids;
    return $result;
}

function andam_recipe_archive_filters_active($filters) {
    return $filters['age'] || $filters['meal'] || $filters['texture'] || $filters['ingredients'];
}

/**
 * Shared query constraints. Missing or invalid taxonomy/IDs yield zero posts,
 * not an unexpectedly unfiltered result.
 */
function andam_recipe_archive_query_constraints($filters) {
    global $wpdb;
    $args = [];
    $tax_query = ['relation' => 'AND'];

    foreach (['age', 'meal', 'texture'] as $kind) {
        $id = (int) $filters[$kind];
        if (!$id) continue;
        $taxonomy = andam_recipe_archive_taxonomy($kind);
        if (!$taxonomy || !term_exists($id, $taxonomy)) return ['post__in' => [0]];
        $tax_query[] = [
            'taxonomy' => $taxonomy,
            'field' => 'term_id',
            'terms' => [$id],
            'include_children' => false,
        ];
    }
    if (count($tax_query) > 1) $args['tax_query'] = $tax_query;

    if ($filters['ingredients']) {
        if (!function_exists('andam_db_table_names')) return ['post__in' => [0]];
        foreach ($filters['ingredients'] as $id) {
            if (get_post_type($id) !== 'ingredient' || get_post_status($id) !== 'publish') {
                return ['post__in' => [0]];
            }
        }
        $tables = andam_db_table_names();
        $table = $tables['recipe_ingredients'] ?? '';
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

function andam_recipe_archive_pre_get_posts($query) {
    if (is_admin() || !$query->is_main_query() || !$query->is_post_type_archive('recipe')) return;
    $filters = andam_recipe_archive_parse_filters(wp_unslash($_GET));
    $query->set('post_status', 'publish');
    $query->set('posts_per_page', 12);
    $query->set('ignore_sticky_posts', true);
    foreach (andam_recipe_archive_query_constraints($filters) as $key => $value) {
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

/** All published ingredients, grouped under their primary UI taxonomy term. */
function andam_recipe_archive_ingredient_groups() {
    if (!post_type_exists('ingredient')) return [];
    $posts = get_posts([
        'post_type' => 'ingredient', 'post_status' => 'publish',
        'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC',
    ]);
    $taxonomy = andam_recipe_archive_taxonomy('group');
    if (!$taxonomy) return ['Nguyên liệu' => $posts];
    $groups = [];
    foreach (andam_recipe_archive_terms('group') as $term) $groups[$term->name] = [];
    $groups['Chưa phân nhóm'] = [];
    foreach ($posts as $post) {
        $terms = get_the_terms($post->ID, $taxonomy);
        $group = ($terms && !is_wp_error($terms)) ? $terms[0]->name : 'Chưa phân nhóm';
        if (!isset($groups[$group])) $groups[$group] = [];
        $groups[$group][] = $post;
    }
    return array_filter($groups);
}

function andam_recipe_archive_query_args_for_links($filters) {
    $args = [];
    foreach (['age' => 'ad_age', 'meal' => 'ad_meal', 'texture' => 'ad_texture'] as $key => $param) {
        if ($filters[$key]) $args[$param] = $filters[$key];
    }
    if ($filters['ingredients']) $args['ad_ingredients'] = $filters['ingredients'];
    return $args;
}

function andam_recipe_archive_assets() {
    if (!is_post_type_archive('recipe')) return;
    $relative = 'assets/css/recipe-archive.css';
    $file = get_template_directory() . '/' . $relative;
    if (file_exists($file)) {
        wp_enqueue_style('andam-recipe-archive', get_template_directory_uri() . '/' . $relative,
            ['andam-theme'], (string) filemtime($file));
    }
}
add_action('wp_enqueue_scripts', 'andam_recipe_archive_assets', 90);
