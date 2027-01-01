<?php
/** 06.13D — Native shared Tag page. */
defined('ABSPATH') || exit;
$term = get_queried_object();
get_header();
if ($term instanceof WP_Term && $term->taxonomy === 'post_tag') :
    $active = andam_tag_archive_active_type();
    $groups = ['knowledge' => 'Kiến thức', 'recipe' => 'Công thức'];
    $term_url = get_term_link($term);
    $description = term_description($term->term_id);
    ?>
    <section class="ad-tag-archive" aria-labelledby="ad-tag-archive-title">
        <h1 id="ad-tag-archive-title"><?php echo esc_html($term->name); ?></h1>
        <?php if (is_string($description) && trim($description) !== '') : ?>
            <div class="ad-tag-description"><?php echo wp_kses_post($description); ?></div>
        <?php endif; ?>

        <?php if (!is_wp_error($term_url)) : ?>
            <nav class="ad-tag-tabs" aria-label="Loại nội dung theo Tag">
                <?php foreach ($groups as $type => $label) : ?>
                    <a href="<?php echo esc_url(add_query_arg('ad_tag_type', $type, $term_url)); ?>"
                        <?php if ($active === $type) echo 'aria-current="page"'; ?>>
                        <?php echo esc_html($label); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <?php if (have_posts()) : ?>
            <?php if ($active === 'recipe') : ?>
                <h2 class="screen-reader-text">Danh sách Công thức</h2>
                <div class="ad-ra-results-list">
                    <?php while (have_posts()) : the_post();
                        andam_recipe_archive_render_card(get_the_ID(), ['age' => '', 'meal' => [], 'texture' => [], 'ingredients' => []]);
                    endwhile; ?>
                </div>
            <?php else : ?>
                <div class="ad-knowledge-list" aria-label="Kiến thức">
                    <?php while (have_posts()) : the_post();
                        andam_knowledge_render_card(get_the_ID());
                    endwhile; ?>
                </div>
            <?php endif; ?>
            <?php the_posts_pagination([
                'mid_size' => 1,
                'end_size' => 1,
                'prev_text' => '← Trước',
                'next_text' => 'Tiếp →',
                'screen_reader_text' => 'Phân trang nội dung theo Tag',
                'add_args' => ['ad_tag_type' => $active],
            ]); ?>
        <?php else : ?>
            <p class="ad-tag-empty">Chưa có <?php echo $active === 'recipe' ? 'Công thức' : 'bài Kiến thức'; ?> nào thuộc Tag này.</p>
        <?php endif; ?>
    </section>
<?php endif;
get_footer();
