<?php
/** Bài 04.6B — Chi tiết Kiến thức, Mobile-first. */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) : the_post();
    $id = get_the_ID();
    $saved = is_user_logged_in() && function_exists('andam_bookmark_is_saved')
        && andam_bookmark_is_saved(get_current_user_id(), $id);
    $related_ids = andam_knowledge_detail_related($id, 5);
    ?>
    <article <?php post_class('ad-knowledge-detail'); ?> id="post-<?php the_ID(); ?>">
        <header class="ad-knowledge-detail-header">
            <h1><?php the_title(); ?></h1>
            <div class="ad-knowledge-detail-actions">
                <button type="button" class="ad-knowledge-detail-action" data-ad-knowledge-bookmark
                    data-post-id="<?php echo esc_attr((string) $id); ?>"
                    aria-pressed="<?php echo $saved ? 'true' : 'false'; ?>"
                    aria-label="<?php echo $saved ? 'Bỏ lưu bài Kiến thức' : 'Lưu bài Kiến thức'; ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18l-7-5-7 5z"/></svg>
                </button>
                <button type="button" class="ad-knowledge-detail-action" data-ad-knowledge-share
                    data-share-url="<?php echo esc_url(get_permalink($id)); ?>"
                    data-share-title="<?php echo esc_attr(get_the_title($id)); ?>"
                    aria-label="Chia sẻ bài Kiến thức">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 8l5 4-5 4v-3c-7 0-10 3-11 7 0-8 3-12 11-12V8z"/></svg>
                </button>
            </div>
            <?php $intro = get_the_excerpt(); if ($intro !== '') : ?>
                <p class="ad-knowledge-detail-intro"><?php echo esc_html($intro); ?></p>
            <?php endif; ?>
            <?php andam_knowledge_detail_render_tags($id); ?>
        </header>
        <div class="ad-knowledge-detail-body entry-content"><?php the_content(); ?></div>
    </article>
    <?php if ($related_ids) : ?>
        <section class="ad-knowledge-related" aria-labelledby="ad-knowledge-related-title">
            <h2 id="ad-knowledge-related-title">Bài viết liên quan</h2>
            <div class="ad-knowledge-list">
                <?php foreach ($related_ids as $related_id) :
                    if ($related_id !== $id && get_post_status($related_id) === 'publish') {
                        andam_knowledge_render_card($related_id);
                    }
                endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
    <p class="ad-knowledge-detail-toast" hidden role="status" aria-live="polite"></p>
<?php endwhile; get_footer(); ?>
