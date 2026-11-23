<?php
/**
 * ANDAM 06.3 — Danh sách Dụng cụ.
 *
 * Tận dụng lưới Icon + Tên và thanh điều hướng của archive Nguyên liệu.
 * Chỉ đọc CPT equipment / taxonomy equipment_group; không dùng checklist biên tập.
 */
defined('ABSPATH') || exit;

// Enqueue trước get_header() để WordPress in CSS trong wp_head().
$ad_equipment_css = '/assets/css/ingredient-pages.css';
$ad_equipment_css_path = get_template_directory() . $ad_equipment_css;
if (is_file($ad_equipment_css_path)) {
    wp_enqueue_style(
        'andam-equipment-archive',
        get_template_directory_uri() . $ad_equipment_css,
        ['andam-theme'],
        (string) filemtime($ad_equipment_css_path)
    );
}

$ad_equipment_archive = get_post_type_archive_link('equipment') ?: home_url('/');
$ad_equipment_taxonomy = 'equipment_group';
$ad_equipment_groups = [];
if (taxonomy_exists($ad_equipment_taxonomy) && is_object_in_taxonomy('equipment', $ad_equipment_taxonomy)) {
    if (function_exists('andam_get_ordered_terms')) {
        $ad_equipment_groups = andam_get_ordered_terms($ad_equipment_taxonomy);
    } else {
        $ad_equipment_groups = get_terms([
            'taxonomy'   => $ad_equipment_taxonomy,
            'hide_empty' => false,
            'orderby'    => 'name',
        ]);
    }
}
if (is_wp_error($ad_equipment_groups) || !is_array($ad_equipment_groups)) {
    $ad_equipment_groups = [];
}

$ad_equipment_requested_group = isset($_GET['ad_group']) && is_scalar($_GET['ad_group'])
    ? absint(wp_unslash($_GET['ad_group']))
    : 0;
$ad_equipment_selected_group = 0;
foreach ($ad_equipment_groups as $ad_equipment_group) {
    if ((int) $ad_equipment_group->term_id === $ad_equipment_requested_group) {
        $ad_equipment_selected_group = $ad_equipment_requested_group;
        break;
    }
}

$ad_equipment_query_args = [
    'post_type'              => 'equipment',
    'post_status'            => 'publish',
    'has_password'          => false,
    'posts_per_page'        => -1,
    'orderby'               => 'title',
    'order'                 => 'ASC',
    'ignore_sticky_posts'   => true,
    'no_found_rows'         => true,
];
if ($ad_equipment_selected_group) {
    $ad_equipment_query_args['tax_query'] = [[
        'taxonomy'         => $ad_equipment_taxonomy,
        'field'            => 'term_id',
        'terms'            => [$ad_equipment_selected_group],
        'include_children' => false,
    ]];
}
$ad_equipment_items = get_posts($ad_equipment_query_args);

get_header();
?>
<section class="ad-ingredient-archive ad-equipment-archive" aria-labelledby="ad-equipment-heading">
    <h1 id="ad-equipment-heading" class="ad-page-title">DỤNG CỤ ĂN DẶM</h1>

    <nav class="ad-ingredient-tabs" aria-label="Nhóm Dụng cụ">
        <a href="<?php echo esc_url($ad_equipment_archive); ?>"<?php if (!$ad_equipment_selected_group) : ?> aria-current="page"<?php endif; ?>>Tất cả</a>
        <?php foreach ($ad_equipment_groups as $ad_equipment_group) :
            $ad_group_id = (int) $ad_equipment_group->term_id;
            ?>
            <a href="<?php echo esc_url(add_query_arg('ad_group', $ad_group_id, $ad_equipment_archive)); ?>"<?php if ($ad_equipment_selected_group === $ad_group_id) : ?> aria-current="page"<?php endif; ?>><?php echo esc_html($ad_equipment_group->name); ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($ad_equipment_items) : ?>
        <div class="ad-ingredient-grid">
            <?php foreach ($ad_equipment_items as $ad_equipment) : ?>
                <a class="ad-ingredient-tile" href="<?php echo esc_url(get_permalink($ad_equipment)); ?>">
                    <span class="ad-ingredient-tile-image">
                        <?php
                        // Hàm chung: icon của CPT -> featured image -> placeholder.
                        if (function_exists('andam_ingredient_picture')) {
                            echo andam_ingredient_picture($ad_equipment->ID, 'ad-ingredient-tile-icon'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                        } elseif (function_exists('andam_prep_entity_icon')) {
                            echo andam_prep_entity_icon($ad_equipment->ID); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                        }
                        ?>
                    </span>
                    <span class="ad-ingredient-tile-title"><?php echo esc_html(get_the_title($ad_equipment)); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <p class="ad-empty">Chưa có Dụng cụ nào trong nhóm này.</p>
    <?php endif; ?>
</section>
<?php get_footer(); ?>
