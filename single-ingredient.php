<?php
/** Bài 04.8A — Chi tiết Nguyên liệu. */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) : the_post();
    $id = get_the_ID();
    $knowledge_ids = andam_ingredient_knowledge_links($id);
    $page = isset($_GET['ad_page']) && is_scalar($_GET['ad_page']) ? max(1,absint($_GET['ad_page'])) : 1;
    $recipes = andam_ingredient_recipes_query($id,$page);
    $filters = ['age'=>0, 'meal'=>[], 'texture'=>[], 'ingredients'=>[$id]];
?>
<article <?php post_class('ad-ingredient-detail'); ?>>
    <header class="ad-ingredient-detail-heading">
        <div class="ad-ingredient-detail-heading-image"><?php echo andam_ingredient_picture($id,'ad-ingredient-detail-icon'); ?></div>
        <h1><?php the_title(); ?></h1>
    </header>
    <?php if (has_excerpt()) : ?>
        <p class="ad-ingredient-detail-lead"><?php echo esc_html(get_the_excerpt()); ?></p>
    <?php endif; ?>
    <?php if ($knowledge_ids) : ?>
        <div class="ad-ingredient-knowledge" aria-label="Kiến thức liên quan">
            <?php foreach ($knowledge_ids as $knowledge_id) : ?>
                <a href="<?php echo esc_url(get_permalink($knowledge_id)); ?>"><?php echo esc_html(get_the_title($knowledge_id)); ?></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="ad-ingredient-detail-content entry-content"><?php the_content(); ?></div>
</article>
<section class="ad-ingredient-suggestions" aria-labelledby="ad-ingredient-suggestions-title">
    <h2 id="ad-ingredient-suggestions-title">Gợi ý công thức</h2>
    <?php if ($recipes->have_posts()) : ?>
        <div class="ad-ra-results-list ad-ingredient-recipe-list">
            <?php while ($recipes->have_posts()) : $recipes->the_post(); ?>
                <?php andam_recipe_archive_render_card(get_the_ID(),$filters); ?>
            <?php endwhile; wp_reset_postdata(); ?>
        </div>
        <?php if ($recipes->max_num_pages > 1) : ?>
            <nav class="ad-ingredient-pagination" aria-label="Phân trang Công thức">
                <?php for ($p=1; $p<=$recipes->max_num_pages; $p++) : ?>
                    <a <?php if ($p === $page) echo 'aria-current="page"'; ?> href="<?php echo esc_url(add_query_arg('ad_page',$p,get_permalink($id))); ?>"><?php echo esc_html((string)$p); ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php else : ?>
        <p class="ad-empty">Chưa có Công thức phù hợp với Nguyên liệu này.</p>
    <?php endif; ?>
</section>
<?php endwhile; get_footer(); ?>
