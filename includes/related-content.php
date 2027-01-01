<?php
/** 06.13C — Taxonomy-based editorial recommendations, independent of Session Filter. */
defined('ABSPATH') || exit;

/** null = unavailable/error; [] = genuinely no terms. Never infer age from text. */
function andam_related_term_ids($id, $taxonomy) {
    if (!is_object_in_taxonomy(get_post_type($id), $taxonomy)) return null;
    $terms = get_the_terms($id, $taxonomy);
    if (is_wp_error($terms)) return null;
    if (!$terms) return [];
    return array_values(array_unique(array_map(static function ($term) {
        return (int) $term->term_id;
    }, $terms)));
}

function andam_related_source($id, $type) {
    $post = get_post($id);
    return $post && $post->post_type === $type && $post->post_status === 'publish' && $post->post_password === '';
}

function andam_related_tax_clause($taxonomy, $ids = [], $operator = 'IN') {
    return [
        'taxonomy' => $taxonomy,
        'field' => 'term_id',
        'terms' => $ids,
        'operator' => $operator,
        'include_children' => false,
    ];
}

/** Only query a nonempty, explicit set of criteria; stable order within each tier. */
function andam_related_query_ids($type, $clauses, $exclude, $limit) {
    if ($limit < 1 || !$clauses) return [];
    $query = new WP_Query([
        'post_type' => $type,
        'post_status' => 'publish',
        'has_password' => false,
        'fields' => 'ids',
        'posts_per_page' => (int) $limit,
        'post__not_in' => $exclude,
        'ignore_sticky_posts' => true,
        'no_found_rows' => true,
        'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
        'tax_query' => array_merge(['relation' => 'AND'], $clauses),
    ]);
    return array_values(array_unique(array_map('intval', $query->posts)));
}

/** Combine tiers without repeating previous results or fetching unused slots. */
function andam_related_collect($type, $tiers, $exclude, $limit) {
    $results = [];
    foreach ($tiers as $clauses) {
        $remaining = $limit - count($results);
        if ($remaining <= 0) break;
        $ids = andam_related_query_ids($type, $clauses, array_merge($exclude, $results), $remaining);
        $results = array_values(array_unique(array_merge($results, $ids)));
    }
    return array_slice($results, 0, $limit);
}

/** Knowledge -> Knowledge: shared tag + topic, then tag, then topic. */
function andam_related_knowledge_ids($id, $limit = 5) {
    $id = (int) $id;
    if (!andam_related_source($id, 'knowledge')) return [];
    $tags = andam_related_term_ids($id, 'post_tag');
    $topics = andam_related_term_ids($id, 'knowledge_topic');
    $ages = andam_related_term_ids($id, 'age_month');
    if ($tags === null || $topics === null || $ages === null) return [];
    $age_filter = $ages ? [[
        'relation' => 'OR',
        andam_related_tax_clause('age_month', $ages),
        andam_related_tax_clause('age_month', [], 'NOT EXISTS'),
    ]] : [];
    $tiers = [];
    $tag = $tags ? [andam_related_tax_clause('post_tag', $tags)] : [];
    $topic = $topics ? [andam_related_tax_clause('knowledge_topic', $topics)] : [];
    if ($tag && $topic) $tiers[] = array_merge($tag, $topic, $age_filter);
    if ($tag) $tiers[] = array_merge($tag, $age_filter);
    if ($topic) $tiers[] = array_merge($topic, $age_filter);
    return andam_related_collect('knowledge', $tiers, [$id], min(5, max(0, (int) $limit)));
}

/** Knowledge -> Recipe: same tag, real age overlap (or any assigned age for general knowledge). */
function andam_related_recipe_ids($id, $limit = 4) {
    $id = (int) $id;
    if (!andam_related_source($id, 'knowledge')
        || !is_object_in_taxonomy('recipe', 'post_tag')
        || !is_object_in_taxonomy('recipe', 'age_month')) return [];
    $tags = andam_related_term_ids($id, 'post_tag');
    $ages = andam_related_term_ids($id, 'age_month');
    if (!$tags || $ages === null) return [];
    $clauses = [
        andam_related_tax_clause('post_tag', $tags),
        $ages ? andam_related_tax_clause('age_month', $ages) : andam_related_tax_clause('age_month', [], 'EXISTS'),
    ];
    return andam_related_query_ids('recipe', $clauses, [$id], min(4, max(0, (int) $limit)));
}

/** Recipe -> Knowledge: matching assigned ages first, then age-independent knowledge. */
function andam_related_knowledge_for_recipe($id, $manual_ids = [], $limit = 3) {
    $id = (int) $id;
    if (!andam_related_source($id, 'recipe')
        || !is_object_in_taxonomy('knowledge', 'post_tag')
        || !is_object_in_taxonomy('knowledge', 'age_month')) return [];
    $tags = andam_related_term_ids($id, 'post_tag');
    $ages = andam_related_term_ids($id, 'age_month');
    if (!$tags || $ages === null) return [];
    $tag = andam_related_tax_clause('post_tag', $tags);
    $tiers = [];
    if ($ages) $tiers[] = [$tag, andam_related_tax_clause('age_month', $ages)];
    $tiers[] = [$tag, andam_related_tax_clause('age_month', [], 'NOT EXISTS')];
    $exclude = array_values(array_unique(array_merge([$id], array_map('intval', $manual_ids))));
    return andam_related_collect('knowledge', $tiers, $exclude, min(3, max(0, (int) $limit)));
}

/** Load the other module's existing cards and the scoped cross-content layout. */
function andam_related_content_assets() {
    if (!is_singular(['knowledge', 'recipe'])) return;
    $base = get_template_directory();
    $url = get_template_directory_uri();
    $card = is_singular('recipe') ? 'knowledge-archive' : 'recipe-archive';
    $relative = '/assets/css/' . $card . '.css';
    $handle = 'andam-' . $card;
    if (is_file($base . $relative)) {
        wp_enqueue_style($handle, $url . $relative, ['andam-theme'], (string) filemtime($base . $relative));
    }
    $relative = '/assets/css/related-content.css';
    if (is_file($base . $relative)) {
        wp_enqueue_style('andam-related-content', $url . $relative, [$handle], (string) filemtime($base . $relative));
    }
}
add_action('wp_enqueue_scripts', 'andam_related_content_assets', 100);
