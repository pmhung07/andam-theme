<?php
/** Bài 04.6B — Giao diện chi tiết và chủ đề Kiến thức. */
defined('ABSPATH') || exit;

function andam_knowledge_detail_terms($id) {
    if (!taxonomy_exists('knowledge_topic')) return [];
    $terms = get_the_terms($id, 'knowledge_topic');
    return is_array($terms) && !is_wp_error($terms) ? $terms : [];
}

function andam_knowledge_detail_tags($id) {
    $out = [];
    foreach (andam_knowledge_detail_terms($id) as $term) {
        $link = get_term_link($term);
        $out[] = ['label' => $term->name, 'url' => is_wp_error($link) ? '' : $link];
    }
    if (taxonomy_exists('post_tag') && is_object_in_taxonomy('knowledge', 'post_tag')) {
        $tags = get_the_terms($id, 'post_tag');
        if (is_array($tags) && !is_wp_error($tags)) {
            foreach ($tags as $term) {
                $link = get_term_link($term);
                $out[] = ['label' => $term->name, 'url' => is_wp_error($link) ? '' : $link];
            }
        }
    }
    return array_slice($out, 0, 8);
}

function andam_knowledge_detail_render_tags($id) {
    $tags = andam_knowledge_detail_tags($id);
    if (!$tags) return;
    echo '<div class="ad-knowledge-card-tags ad-knowledge-detail-tags">';
    foreach ($tags as $tag) {
        if ($tag['url']) {
            printf('<a href="%s">%s</a>', esc_url($tag['url']), esc_html($tag['label']));
        } else {
            echo '<span>' . esc_html($tag['label']) . '</span>';
        }
    }
    echo '</div>';
}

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
