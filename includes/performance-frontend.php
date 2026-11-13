<?php
/**
 * AN DAM — Lesson 05.3B (phase 1): measured, low-risk frontend improvements.
 *
 * IMPORTANT:
 * - No output buffering, HTML rewriting or database writes.
 * - No global dequeue of styles/scripts and no blanket image lazy loading.
 * - The script list is intentionally explicit to limit regressions.
 */

defined('ABSPATH') || exit;

/**
 * Whether this module is enabled. Turn off for an A/B comparison:
 * add_filter('andam_performance_frontend_enabled', '__return_false');
 */
function andam_performance_frontend_enabled() {
    return (bool) apply_filters('andam_performance_frontend_enabled', true);
}

/**
 * Resource hints for Google Fonts used by the current theme.
 * Only add hints when the theme enqueues the Google Fonts stylesheet.
 * The hrefs here are connection origins, not links to specific font assets.
 */
function andam_performance_font_hints($urls, $relation_type) {
    if (
        is_admin() ||
        !andam_performance_frontend_enabled() ||
        !in_array($relation_type, ['preconnect', 'dns-prefetch'], true)
    ) {
        return $urls;
    }

    $styles = wp_styles();
    if (!$styles || !isset($styles->registered['andam-fonts'])) {
        return $urls;
    }

    $src = (string) $styles->registered['andam-fonts']->src;
    if (strpos($src, 'fonts.googleapis.com') === false) {
        return $urls;
    }

    if ($relation_type === 'preconnect') {
        $urls[] = ['href' => 'https://fonts.googleapis.com'];
        $urls[] = ['href' => 'https://fonts.gstatic.com', 'crossorigin' => 'anonymous'];
    } else {
        $urls[] = 'https://fonts.googleapis.com';
        $urls[] = 'https://fonts.gstatic.com';
    }

    return $urls;
}
add_filter('wp_resource_hints', 'andam_performance_font_hints', 10, 2);

/**
 * Add a safe script loading strategy to a small, explicit set of scripts.
 * WordPress resolves dependency constraints, so the final strategy may differ.
 *
 * Do not target admin scripts, Google Login, WordPress core, or third-party
 * plugins. Keep the list scoped to tested theme scripts only.
 */
function andam_performance_defer_theme_scripts() {
    if (is_admin() || !andam_performance_frontend_enabled()) {
        return;
    }

    $handles = [
        'andam-home-recipes',
        'andam-recipe-archive',
        'andam-recipe-detail-interactions',
        'andam-recipe-detail-suggestions',
        'andam-knowledge-archive',
        'andam-knowledge-detail',
        'andam-knowledge-navigation',
        'andam-meal-plan-detail',
        'andam-ingredient-pages',
    ];

    /**
     * Filter the allowlist if a local customization uses different handles.
     * No script is added/enqueued by this function.
     */
    $handles = apply_filters('andam_performance_defer_handles', $handles);
    if (!is_array($handles)) {
        return;
    }

    foreach (array_unique($handles) as $handle) {
        if (!is_string($handle) || !preg_match('/^[a-z0-9_-]+$/', $handle)) {
            continue;
        }
        if (!wp_script_is($handle, 'enqueued')) {
            continue;
        }
        wp_script_add_data($handle, 'strategy', 'defer');
    }
}
add_action('wp_enqueue_scripts', 'andam_performance_defer_theme_scripts', 100);
