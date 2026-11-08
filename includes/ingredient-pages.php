<?php
/** ĂN DẶM — 04.8A: Nguyên liệu. Không tạo taxonomy dinh dưỡng riêng. */
defined('ABSPATH') || exit;

function andam_ingredient_group_taxonomy() {
    return taxonomy_exists('ingredient_group') && is_object_in_taxonomy('ingredient', 'ingredient_group') ? 'ingredient_group' : '';
}
function andam_ingredient_group_terms() {
    $tax = andam_ingredient_group_taxonomy();
    if (!$tax) return [];
    if (function_exists('andam_get_ordered_terms')) return andam_get_ordered_terms($tax);
    $terms = get_terms(['taxonomy' => $tax, 'hide_empty' => false, 'orderby' => 'name']);
    return is_wp_error($terms) ? [] : $terms;
}
function andam_ingredient_selected_group() {
    $tax = andam_ingredient_group_taxonomy();
    if (!$tax) return 0;
    $raw = isset($_GET['ad_group']) && is_scalar($_GET['ad_group']) ? absint($_GET['ad_group']) : 0;
    if ($raw && term_exists($raw, $tax)) return $raw;
    // Mặc định hiển thị nhóm đầu tiên có dữ liệu, theo thứ tự Admin.
    foreach (andam_ingredient_group_terms() as $term) {
        $found = get_posts(['post_type'=>'ingredient','post_status'=>'publish','posts_per_page'=>1,'fields'=>'ids',
            'tax_query'=>[['taxonomy'=>$tax,'terms'=>[(int)$term->term_id],'field'=>'term_id','include_children'=>false]]]);
        if ($found) return (int)$term->term_id;
    }
    return 0;
}
function andam_ingredient_posts_in_group($group_id) {
    $tax = andam_ingredient_group_taxonomy();
    $args = ['post_type'=>'ingredient','post_status'=>'publish','posts_per_page'=>-1,'orderby'=>'title','order'=>'ASC'];
    if ($tax && $group_id) $args['tax_query'] = [[ 'taxonomy'=>$tax,'field'=>'term_id','terms'=>[$group_id], 'include_children'=>false ]];
    return get_posts($args);
}
function andam_ingredient_picture($post_id, $class = '') {
    $icon_id = function_exists('andam_entity_post_icon_id') ? absint(andam_entity_post_icon_id($post_id)) : 0;
    if ($icon_id && wp_attachment_is_image($icon_id)) return wp_get_attachment_image($icon_id, 'medium', false, ['class'=>$class,'loading'=>'lazy','alt'=>'']);
    if (has_post_thumbnail($post_id)) return get_the_post_thumbnail($post_id, 'medium', ['class'=>$class,'loading'=>'lazy','alt'=>'']);
    return '<span aria-hidden="true" class="ad-ingredient-no-image">◌</span>';
}
/** Chỉ lấy bài kiến thức được Admin liên kết đến Nguyên liệu qua quan hệ một chiều. */
function andam_ingredient_knowledge_links($ingredient_id, $limit = 8) {
    if (!function_exists('andam_db_table_names')) return [];
    global $wpdb;
    $tables = andam_db_table_names();
    $table = $tables['content_relations'] ?? '';
    if (!$table || !preg_match('/^[A-Za-z0-9_]+$/', $table)) return [];
    $ids = $wpdb->get_col($wpdb->prepare("SELECT target_post_id FROM `{$table}` WHERE source_post_id=%d AND relation_type=%s ORDER BY sort_order ASC, id ASC LIMIT %d", $ingredient_id, 'related', min(30, max(1, (int)$limit))));
    if ($wpdb->last_error || !$ids) return [];
    $result = [];
    foreach ($ids as $id) {
        $id = absint($id);
        if (get_post_type($id) === 'knowledge' && get_post_status($id) === 'publish' && !isset($result[$id])) $result[$id] = $id;
    }
    return array_values($result);
}
/** Liên kết recipe_ingredients là nguồn sự thật; không tự suy đoán nguyên liệu qua từ khóa. */
function andam_ingredient_recipes_query($ingredient_id, $page = 1) {
    global $wpdb;
    $ids = [];
    if (function_exists('andam_db_table_names')) {
        $table = andam_db_table_names()['recipe_ingredients'] ?? '';
        if ($table && preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            $ids = array_map('absint', (array) $wpdb->get_col($wpdb->prepare("SELECT DISTINCT recipe_id FROM `{$table}` WHERE ingredient_id=%d", $ingredient_id)));
            if ($wpdb->last_error) $ids = [];
        }
    }
    return new WP_Query([
        'post_type'=>'recipe','post_status'=>'publish','posts_per_page'=>6,
        'paged'=>max(1,(int)$page),'post__in'=>$ids ?: [0],
        'orderby'=>'date','order'=>'DESC','ignore_sticky_posts'=>true,
    ]);
}
function andam_ingredient_pages_assets() {
    if (!is_post_type_archive('ingredient') && !is_singular('ingredient')) return;
    $file = '/assets/css/ingredient-pages.css';
    $path = get_template_directory() . $file;
    if (file_exists($path)) wp_enqueue_style('andam-ingredient-pages',get_template_directory_uri().$file,['andam-theme'],(string)filemtime($path));
    // Dùng lại CSS thẻ Công thức chuẩn, không tạo card khác.
    if (is_singular('ingredient')) {
        $r = '/assets/css/recipe-archive.css';
        if (file_exists(get_template_directory().$r)) wp_enqueue_style('andam-recipe-archive-cards',get_template_directory_uri().$r,['andam-ingredient-pages'],(string)filemtime(get_template_directory().$r));
        $js = '/assets/js/ingredient-pages.js';
        if (file_exists(get_template_directory().$js)) wp_enqueue_script('andam-ingredient-pages',get_template_directory_uri().$js,[],(string)filemtime(get_template_directory().$js),true);
    }
}
add_action('wp_enqueue_scripts','andam_ingredient_pages_assets',95);
