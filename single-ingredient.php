<?php
/** Bài 06.1C — Chi tiết Nguyên liệu. */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) : the_post();
    $id = get_the_ID();
?>
<article <?php post_class('ad-ingredient-detail'); ?>>
    <header class="ad-ingredient-detail-heading">
        <div class="ad-ingredient-detail-heading-image"><?php echo andam_ingredient_detail_hero($id); ?></div>
        <div class="ad-ingredient-detail-heading-copy">
            <h1><?php the_title(); ?></h1>
            <?php $groups = get_the_terms($id, 'ingredient_group'); ?>
            <?php if ($groups && !is_wp_error($groups)) : ?>
                <p class="ad-ingredient-detail-groups"><?php echo esc_html(implode(' · ',wp_list_pluck($groups,'name'))); ?></p>
            <?php endif; ?>
        </div>
    </header>
    <?php if (post_password_required()) : ?>
        <?php echo get_the_password_form(); ?>
    <?php else :
        $data = andam_ingredient_detail_editorial($id);
        $knowledge_ids = array_filter(andam_ingredient_knowledge_links($id),function($knowledge_id){ return andam_ingredient_detail_public_post($knowledge_id,'knowledge'); });
    ?>
        <?php if (has_excerpt()) : ?>
            <p class="ad-ingredient-detail-lead"><?php echo esc_html(get_the_excerpt()); ?></p>
        <?php endif; ?>
        <?php andam_ingredient_detail_render_facts($data); ?>
        <?php if ($knowledge_ids) : ?>
            <div class="ad-ingredient-knowledge" aria-label="Kiến thức liên quan">
                <?php foreach ($knowledge_ids as $knowledge_id) : ?>
                    <a href="<?php echo esc_url(get_permalink($knowledge_id)); ?>"><?php echo esc_html(get_the_title($knowledge_id)); ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="ad-ingredient-detail-content entry-content"><?php the_content(); ?></div>
        <?php andam_ingredient_detail_render_related($id,$data); ?>
        <?php andam_ingredient_detail_render_faq($data); ?>
        <?php andam_ingredient_detail_render_references($data); ?>
        <?php
        $page = isset($_GET['ad_page']) && is_scalar($_GET['ad_page']) ? max(1,absint($_GET['ad_page'])) : 1;
        $recipes = andam_ingredient_recipes_query($id,$page);
        if ($page > 1 && !$recipes->have_posts()) {
            $page = 1;
            $recipes = andam_ingredient_recipes_query($id,$page);
        }
        $filters = ['age'=>0,'meal'=>[],'texture'=>[],'ingredients'=>[$id]];
        if ($recipes->have_posts() && function_exists('andam_recipe_archive_render_card')) : ?>
            <section class="ad-ingredient-section ad-ingredient-suggestions" aria-labelledby="ad-ingredient-suggestions-title">
                <div class="ad-related-section-label" id="ad-ingredient-suggestions-title">Gợi ý công thức</div>
                <div class="ad-ra-results-list ad-ingredient-recipe-list">
                    <?php while ($recipes->have_posts()) : $recipes->the_post(); ?>
                        <?php andam_recipe_archive_render_card(get_the_ID(),$filters,false); ?>
                    <?php endwhile; wp_reset_postdata(); ?>
                </div>
                <?php if ($recipes->max_num_pages > 1) : ?>
                    <nav class="ad-ingredient-pagination" aria-label="Phân trang Công thức">
                        <?php for ($p=1; $p<=$recipes->max_num_pages; $p++) : ?>
                            <a <?php if ($p === $page) echo 'aria-current="page"'; ?> href="<?php echo esc_url(add_query_arg('ad_page',$p,get_permalink($id)).'#ad-ingredient-suggestions-title'); ?>"><?php echo esc_html((string)$p); ?></a>
                        <?php endfor; ?>
                    </nav>
                <?php endif; ?>
                <?php $archive = get_post_type_archive_link('recipe'); if ($archive) : ?>
                    <a class="ad-ingredient-explore" href="<?php echo esc_url($archive); ?>">Khám phá thêm công thức</a>
                <?php endif; ?>
            </section>
        <?php endif; ?>
        <?php andam_ingredient_detail_render_products($id); ?>
    <?php endif; ?>
</article>
<?php endwhile; get_footer(); ?>
