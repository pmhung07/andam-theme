<?php
/** 06.9: Shared recipe ingredient preview. Read-only public endpoint, no post changes. */
defined('ABSPATH') || exit;

function andam_popup_ingredient_details() {
    $id = isset($_GET['ingredient_id']) ? absint(wp_unslash($_GET['ingredient_id'])) : 0;
    $post = $id ? get_post($id) : null;
    if (!$post || $post->post_type !== 'ingredient' || $post->post_status !== 'publish' || !empty($post->post_password)) {
        wp_send_json_error(['message' => 'Nguyên liệu chưa được xuất bản.'], 404);
    }
    $title = get_the_title($id);
    $meta_title = trim(wp_strip_all_tags((string) get_post_meta($id, 'rank_math_title', true)));
    // Rank Math supports dynamic variables; don't expose unresolved placeholders as link text.
    if ($meta_title === '' || strpos($meta_title, '%') !== false) $meta_title = $title;
    $excerpt = trim(wp_strip_all_tags((string) get_post_field('post_excerpt', $id)));
    $icon = function_exists('andam_recipe_archive_icon') ? andam_recipe_archive_icon('post', $id) : '';
    wp_send_json_success([
        'title' => $title,
        'meta_title' => $meta_title,
        'excerpt' => $excerpt,
        'url' => get_permalink($id),
        'icon' => wp_kses_post($icon),
    ]);
}
add_action('wp_ajax_andam_ingredient_preview', 'andam_popup_ingredient_details');
add_action('wp_ajax_nopriv_andam_ingredient_preview', 'andam_popup_ingredient_details');

function andam_popup_assets() {
    if (!(is_front_page() || is_post_type_archive('recipe') || is_singular(['recipe', 'ingredient', 'knowledge']) || is_page('ca-nhan')
        || (is_tag() && andam_tag_archive_active_type() === 'recipe'))) return;
    $dir = get_template_directory(); $url = get_template_directory_uri();
    $css = '/assets/css/ingredient-popover.css';
    $js = '/assets/js/ingredient-popover.js';
    if (is_file($dir.$css)) wp_enqueue_style('andam-ingredient-popover', $url.$css, ['andam-theme'], (string)filemtime($dir.$css));
    if (is_file($dir.$js)) {
        wp_enqueue_script('andam-ingredient-popover', $url.$js, [], (string)filemtime($dir.$js), true);
        wp_add_inline_script('andam-ingredient-popover', 'window.AndamIngredientPopover=' . wp_json_encode(['ajaxUrl'=>admin_url('admin-ajax.php')]) . ';', 'before');
    }
}
add_action('wp_enqueue_scripts','andam_popup_assets',120);
