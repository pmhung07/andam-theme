<?php
/** Bài 04.6B — Chi tiết Kiến thức, Mobile-first. */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) : the_post();
    $id = get_the_ID();
    $saved = is_user_logged_in() && function_exists('andam_bookmark_is_saved')
        && andam_bookmark_is_saved(get_current_user_id(), $id);
    $related_ids = andam_knowledge_detail_related($id, 5);
    $related_recipe_ids = andam_related_recipe_ids($id);
    ?>
    <article <?php post_class('ad-knowledge-detail'); ?> id="post-<?php the_ID(); ?>">
        <header class="ad-knowledge-detail-header">
            <h1><?php the_title(); ?></h1>
            <div class="ad-knowledge-detail-actions">
                <button type="button" class="ad-knowledge-detail-action" data-ad-knowledge-bookmark
                    data-post-id="<?php echo esc_attr((string) $id); ?>"
                    aria-pressed="<?php echo $saved ? 'true' : 'false'; ?>"
                    aria-label="<?php echo $saved ? 'Bỏ lưu bài Kiến thức' : 'Lưu bài Kiến thức'; ?>">
                    <?php echo andam_action_icon('bookmark'); ?>
                </button>
                <button type="button" class="ad-knowledge-detail-action" data-ad-knowledge-share
                    data-share-url="<?php echo esc_url(get_permalink($id)); ?>"
                    data-share-title="<?php echo esc_attr(get_the_title($id)); ?>"
                    aria-label="Chia sẻ bài Kiến thức">
                    <?php echo andam_action_icon('share'); ?>
                </button>
            </div>
            <?php andam_knowledge_render_metadata($id, ['topic']); ?>
            <?php $intro = get_the_excerpt(); if ($intro !== '') : ?>
                <p class="ad-knowledge-detail-intro"><?php echo esc_html($intro); ?></p>
            <?php endif; ?>
            <?php andam_knowledge_render_metadata($id, ['tag', 'age']); ?>
        </header>
        <div class="ad-knowledge-detail-body entry-content"><?php the_content(); ?></div>
    </article>
    <?php if ($related_ids) : ?>
        <section class="ad-knowledge-related" aria-labelledby="ad-knowledge-related-title">
            <div class="ad-related-section-label" id="ad-knowledge-related-title">Bài viết liên quan</div>
            <div class="ad-knowledge-list">
                <?php foreach ($related_ids as $related_id) :
                    if ($related_id !== $id && get_post_status($related_id) === 'publish') {
                        andam_knowledge_render_card($related_id, false);
                    }
                endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
    <?php if ($related_recipe_ids) : ?>
        <section class="ad-knowledge-cross-recipe" aria-labelledby="ad-knowledge-cross-recipe-title">
            <div class="ad-related-section-label" id="ad-knowledge-cross-recipe-title">Công thức liên quan</div>
            <div class="ad-ra-results-list">
                <?php foreach ($related_recipe_ids as $related_recipe_id) :
                    andam_recipe_archive_render_card($related_recipe_id, ['age' => '', 'meal' => [], 'texture' => [], 'ingredients' => []], false);
                endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
    <p class="ad-knowledge-detail-toast" hidden role="status" aria-live="polite"></p>
<?php endwhile; get_footer(); ?>
