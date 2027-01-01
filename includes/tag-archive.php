<?php
/** 06.13D — Shared native post_tag archive for recipe and knowledge. */
defined('ABSPATH') || exit;

/** Public URL parameter, independent of the recipe and meal-plan filters. */
function andam_tag_archive_query_vars($vars) {
    $vars[] = 'ad_tag_type';
    return $vars;
}
add_filter('query_vars', 'andam_tag_archive_query_vars');

/** A missing/invalid tab defaults to knowledge when available, otherwise recipe. */
function andam_tag_archive_default_type($term) {
    if (!($term instanceof WP_Term) || $term->taxonomy !== 'post_tag') return 'knowledge';

    // Count actual public knowledge, not the shared taxonomy's aggregate term count.
    $probe = new WP_Query([
        'post_type' => 'knowledge',
        'post_status' => 'publish',
        'has_password' => false,
        'posts_per_page' => 1,
        'fields' => 'ids',
        'no_found_rows' => true,
        'ignore_sticky_posts' => true,
        'tax_query' => [[
            'taxonomy' => 'post_tag',
            'field' => 'term_id',
            'terms' => [(int) $term->term_id],
            'include_children' => false,
        ]],
    ]);
    return $probe->posts ? 'knowledge' : 'recipe';
}

/**
 * Keep the native main archive query, term constraints and pagination.
 * Do not affect RSS, admin, auxiliary queries, other taxonomies or CPT archives.
 */
function andam_tag_archive_pre_get_posts($query) {
    if (is_admin() || !$query->is_main_query() || !$query->is_tag() || $query->is_feed()) return;

    $type = $query->get('ad_tag_type');
    if (!in_array($type, ['knowledge', 'recipe'], true)) {
        $type = andam_tag_archive_default_type($query->get_queried_object());
    }

    $query->set('ad_tag_type', $type);
    $query->set('post_type', $type);
    $query->set('post_status', 'publish');
    $query->set('has_password', false);
    $query->set('posts_per_page', 12);
    $query->set('posts_per_archive_page', 12);
    $query->set('ignore_sticky_posts', true);
    $query->set('orderby', ['date' => 'DESC', 'ID' => 'DESC']);
}
add_action('pre_get_posts', 'andam_tag_archive_pre_get_posts');

/** Read the normalized main-query selection (never read or update Session Filter). */
function andam_tag_archive_active_type() {
    return get_query_var('ad_tag_type') === 'recipe' ? 'recipe' : 'knowledge';
}

/** Card styles only: do not enqueue archive filter/AJAX scripts. */
function andam_tag_archive_assets() {
    if (!is_tag()) return;
    $base = get_template_directory();
    $url = get_template_directory_uri();
    $card = andam_tag_archive_active_type() === 'recipe' ? 'recipe-archive' : 'knowledge-archive';
    $handle = 'andam-' . $card;
    $file = '/assets/css/' . $card . '.css';
    if (!is_file($base . $file)) return;
    wp_enqueue_style($handle, $url . $file, ['andam-theme'], (string) filemtime($base . $file));

    $file = '/assets/css/tag-archive.css';
    if (is_file($base . $file)) {
        wp_enqueue_style('andam-tag-archive', $url . $file, [$handle], (string) filemtime($base . $file));
    }
}
add_action('wp_enqueue_scripts', 'andam_tag_archive_assets', 100);
