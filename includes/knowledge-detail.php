<?php
/** Bài 04.6B — Giao diện chi tiết và chủ đề Kiến thức. */
defined('ABSPATH') || exit;

function andam_knowledge_detail_terms($id) {
    if (!taxonomy_exists('knowledge_topic')) return [];
    $terms = get_the_terms($id, 'knowledge_topic');
    return is_array($terms) && !is_wp_error($terms) ? $terms : [];
}

/** Return assigned terms only; do not infer or write taxonomy data. */
function andam_knowledge_metadata_terms($id, $taxonomy) {
    if (!in_array($taxonomy, ['knowledge_topic', 'post_tag', 'age_month'], true)
        || !taxonomy_exists($taxonomy)
        || !is_object_in_taxonomy('knowledge', $taxonomy)) {
        return [];
    }
    $terms = get_the_terms($id, $taxonomy);
    return is_array($terms) && !is_wp_error($terms) ? $terms : [];
}

function andam_knowledge_metadata_links($terms) {
    $items = [];
    foreach ($terms as $term) {
        if (trim((string) $term->name) === '') continue;
        $url = get_term_link($term);
        $items[] = ['label' => $term->name, 'url' => is_wp_error($url) ? '' : $url];
    }
    return $items;
}

/** Display actual assigned ages, using the site's existing age label rules. */
function andam_knowledge_metadata_ages($id) {
    $terms = andam_knowledge_metadata_terms($id, 'age_month');
    if (!$terms) return [];

    // WordPress term names may sort 10/11 before 6. Order the existing slugs
    // chronologically without changing terms, filter keys or assignments.
    $order = array_flip(['6-thang', '7-thang', '8-thang', '9-thang', '10-thang', '11-thang']);
    usort($terms, static function ($a, $b) use ($order) {
        $rank = ($order[$a->slug] ?? PHP_INT_MAX) <=> ($order[$b->slug] ?? PHP_INT_MAX);
        return $rank ?: strcmp($a->slug, $b->slug);
    });

    if (function_exists('andam_age_display_labels')) {
        return andam_age_display_labels($terms);
    }
    return array_map(static function ($term) { return $term->name; }, $terms);
}

/** Shared metadata groups, separate DOM rows and no heading elements (TOC-safe).
 * The topic can be placed before an excerpt and the tag/age rows after it.
 */
function andam_knowledge_render_metadata($id, $groups = ['topic', 'tag', 'age']) {
    $rows = [];
    foreach (array_unique($groups) as $group) {
        if ($group === 'topic') {
            $items = andam_knowledge_metadata_links(andam_knowledge_metadata_terms($id, 'knowledge_topic'));
        } elseif ($group === 'tag') {
            $items = andam_knowledge_metadata_links(andam_knowledge_metadata_terms($id, 'post_tag'));
        } elseif ($group === 'age') {
            $items = array_map(static function ($label) {
                return ['label' => $label, 'url' => ''];
            }, andam_knowledge_metadata_ages($id));
        } else {
            continue;
        }
        if ($items) $rows[$group] = $items;
    }
    if (!$rows) return;

    $placement = array_keys($rows) === ['topic'] ? ' ad-knowledge-meta--topic-only' : ' ad-knowledge-meta--secondary';
    echo '<div class="ad-knowledge-meta' . esc_attr($placement) . '">';
    foreach ($rows as $group => $items) {
        $labels = ['topic' => 'Chủ đề kiến thức', 'tag' => 'Thẻ', 'age' => 'Tháng tuổi'];
        echo '<div class="ad-knowledge-meta-row ad-knowledge-meta-row--' . esc_attr($group) . '" role="group" aria-label="' . esc_attr($labels[$group]) . '">';
        if ($group === 'tag') {
            echo '<svg class="ad-knowledge-meta-tag-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 13.5 11.5 22 2 12.5V3h9.5L20 11.5a1.4 1.4 0 0 1 0 2Z"/><circle cx="7" cy="8" r="1.2"/></svg>';
        } elseif ($group === 'age') {
            echo '<span class="ad-knowledge-meta-age-label" aria-hidden="true">Tháng tuổi:</span>';
        }
        foreach ($items as $item) {
            $label = ($group === 'tag' ? '#' : '') . $item['label'];
            if ($item['url']) {
                $url = esc_url($item['url']);
                if ($url !== '') {
                    printf('<a class="ad-knowledge-meta-item" href="%s">%s</a>', $url, esc_html($label));
                    continue;
                }
            }
            printf('<span class="ad-knowledge-meta-item">%s</span>', esc_html($label));
        }
        echo '</div>';
    }
    echo '</div>';
}

/** Compatibility for the existing meal-plan fallback renderer. */
function andam_knowledge_detail_render_tags($id) {
    andam_knowledge_render_metadata($id);
}

function andam_knowledge_metadata_enqueue() {
    // The same knowledge card is also used in meal-plan singles and bookmarks.
    if (!is_singular(['knowledge', 'meal_plan']) && !is_tax('knowledge_topic')
        && !is_post_type_archive('knowledge') && !is_page('ca-nhan')) {
        return;
    }
    $file = '/assets/css/knowledge-metadata.css';
    $path = get_template_directory() . $file;
    if (is_file($path)) {
        wp_enqueue_style('andam-knowledge-metadata', get_template_directory_uri() . $file,
            ['andam-theme'], (string) filemtime($path));
    }
}
add_action('wp_enqueue_scripts', 'andam_knowledge_metadata_enqueue', 95);

/** Bài liên quan: cùng chủ đề trước, mới nhất sau, luôn loại chính bài đang xem. */
function andam_knowledge_detail_related($id, $limit = 5) {
    $limit = min(10, max(1, (int) $limit));
    $exclude = [(int) $id];
    $results = [];
    $topic_ids = array_map(static function ($term) { return (int) $term->term_id; }, andam_knowledge_detail_terms($id));
    $queries = [];
    if ($topic_ids) {
        $queries[] = [
            'tax_query' => [[
                'taxonomy' => 'knowledge_topic', 'field' => 'term_id',
                'terms' => $topic_ids, 'operator' => 'IN', 'include_children' => false,
            ]],
        ];
    }
    $queries[] = [];
    foreach ($queries as $extra) {
        $query = new WP_Query(array_merge([
            'post_type' => 'knowledge', 'post_status' => 'publish',
            'posts_per_page' => $limit, 'post__not_in' => $exclude,
            'no_found_rows' => true, 'ignore_sticky_posts' => true,
            'orderby' => 'date', 'order' => 'DESC',
        ], $extra));
        foreach ($query->posts as $post) {
            if ((int) $post->ID === (int) $id || isset($results[$post->ID])) continue;
            $results[$post->ID] = (int) $post->ID;
            $exclude[] = (int) $post->ID;
            if (count($results) >= $limit) break 2;
        }
    }
    return array_values($results);
}

/** Trang chủ đề có đường dẫn riêng, không cần lưu Session. */
function andam_knowledge_topic_query($term_id, $page) {
    return new WP_Query([
        'post_type' => 'knowledge', 'post_status' => 'publish',
        'posts_per_page' => 8, 'paged' => max(1, (int) $page),
        'ignore_sticky_posts' => true,
        'tax_query' => [[
            'taxonomy' => 'knowledge_topic', 'field' => 'term_id',
            'terms' => [(int) $term_id], 'include_children' => false,
        ]],
    ]);
}

function andam_knowledge_detail_enqueue() {
    if (!is_singular('knowledge') && !is_tax('knowledge_topic') && !is_post_type_archive('knowledge')) return;
    $base = get_template_directory();
    $url = get_template_directory_uri();
    foreach (is_singular('knowledge') || is_tax('knowledge_topic') ? ['knowledge-archive.css', 'knowledge-detail.css'] : [] as $filename) {
        $file = '/assets/css/' . $filename;
        if (file_exists($base . $file)) wp_enqueue_style(
            'andam-' . substr($filename, 0, -4), $url . $file,
            ['andam-theme'], (string) filemtime($base . $file)
        );
    }
    $js = '/assets/js/knowledge-navigation.js';
    if (file_exists($base . $js)) wp_enqueue_script(
        'andam-knowledge-navigation', $url . $js, [], (string) filemtime($base . $js), true
    );
    if (is_singular('knowledge')) {
        $js2 = '/assets/js/knowledge-detail.js';
        if (file_exists($base . $js2)) {
            wp_enqueue_script('andam-knowledge-detail', $url . $js2, [], (string) filemtime($base . $js2), true);
            $id = get_queried_object_id();
            $personal = function_exists('andam_bookmark_login_page_url')
                ? andam_bookmark_login_page_url($id)
                : add_query_arg('redirect_to', get_permalink($id), home_url('/ca-nhan/'));
            wp_localize_script('andam-knowledge-detail', 'AndamKnowledgeDetail', [
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('andam_bookmarks_action'),
                'loggedIn' => is_user_logged_in(),
                'loginUrl' => $personal,
            ]);
        }
    }
}
add_action('wp_enqueue_scripts', 'andam_knowledge_detail_enqueue', 35);
