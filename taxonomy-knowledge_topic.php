<?php
/** Bài 04.6B — Kiến thức quan tâm theo chủ đề. */
defined('ABSPATH') || exit;
$term = get_queried_object();
get_header();
if ($term instanceof WP_Term && $term->taxonomy === 'knowledge_topic') :
    $page_raw = $_GET['ad_kpage'] ?? 1;
    $page = is_scalar($page_raw) ? max(1, absint($page_raw)) : 1;
    $query = andam_knowledge_topic_query($term->term_id, $page);
    ?>
    <section class="ad-knowledge-topic-page" aria-labelledby="ad-knowledge-topic-title">
        <h1 id="ad-knowledge-topic-title">
            <a class="ad-knowledge-topic-back" href="<?php echo esc_url(get_post_type_archive_link('knowledge')); ?>"
                aria-label="Trở về Kiến thức">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 4-8 8 8 8"/></svg>
            </a>
            <?php echo esc_html($term->name); ?>
        </h1>
        <?php if ($query->have_posts()) : ?>
            <div class="ad-knowledge-list">
                <?php while ($query->have_posts()) : $query->the_post();
                    andam_knowledge_render_card(get_the_ID());
                endwhile; wp_reset_postdata(); ?>
            </div>
            <?php if ($query->max_num_pages > 1) : ?>
                <nav class="ad-knowledge-pages" aria-label="Phân trang chủ đề">
                    <?php for ($i = 1; $i <= min((int) $query->max_num_pages, 30); $i++) : ?>
                        <a href="<?php echo esc_url(add_query_arg('ad_kpage', $i, get_term_link($term))); ?>"
                            <?php if ($i === $page) echo 'aria-current="page"'; ?>><?php echo (int) $i; ?></a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        <?php else : ?>
            <p class="ad-knowledge-empty">Chưa có bài Kiến thức nào trong chủ đề này.</p>
        <?php endif; ?>
    </section>
<?php endif;
get_footer();
