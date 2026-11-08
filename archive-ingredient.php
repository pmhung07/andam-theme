<?php
/** Bài 04.8A — Lưới Nguyên liệu theo ingredient_group đã có. */
defined('ABSPATH') || exit;
get_header();
$selected = andam_ingredient_selected_group();
$groups = andam_ingredient_group_terms();
$tax = andam_ingredient_group_taxonomy();
$items = andam_ingredient_posts_in_group($selected);
$base = get_post_type_archive_link('ingredient');
?>
<section class="ad-ingredient-archive" aria-label="Danh sách Nguyên liệu">
    <?php if ($groups) : ?>
    <nav class="ad-ingredient-tabs" aria-label="Nhóm Nguyên liệu">
        <?php foreach ($groups as $term) : ?>
            <a href="<?php echo esc_url(add_query_arg('ad_group',(int)$term->term_id,$base)); ?>"
               <?php if ((int)$term->term_id === $selected) echo 'aria-current="page"'; ?>>
                <?php echo esc_html($term->name); ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <?php if ($items) : ?>
        <div class="ad-ingredient-grid">
            <?php foreach ($items as $ingredient) : ?>
                <a class="ad-ingredient-tile" href="<?php echo esc_url(get_permalink($ingredient)); ?>">
                    <span class="ad-ingredient-tile-image"><?php echo andam_ingredient_picture($ingredient->ID,'ad-ingredient-tile-icon'); ?></span>
                    <span class="ad-ingredient-tile-title"><?php echo esc_html(get_the_title($ingredient)); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <p class="ad-empty">Chưa có Nguyên liệu nào trong nhóm này.</p>
    <?php endif; ?>
</section>
<?php get_footer(); ?>
