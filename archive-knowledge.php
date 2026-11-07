<?php
/** Bài 04.6B — Danh sách Kiến thức theo thiết kế Mobile. */
defined('ABSPATH') || exit;
get_header();
$filters = andam_knowledge_filters(wp_unslash($_GET));
$page_raw = $_GET['ad_kpage'] ?? 1;
$page = is_scalar($page_raw) ? max(1, absint($page_raw)) : 1;
$topics = andam_knowledge_topics();
$archive = get_post_type_archive_link('knowledge');
?>
<section class="ad-knowledge-archive" aria-labelledby="ad-knowledge-heading">
    <h1 id="ad-knowledge-heading" class="screen-reader-text">Kiến thức ăn dặm</h1>
    <form method="get" action="<?php echo esc_url($archive); ?>" id="ad-knowledge-search-form" role="search">
        <label class="screen-reader-text" for="ad-knowledge-search">Tìm kiếm Kiến thức</label>
        <input id="ad-knowledge-search" type="search" name="ad_knowledge_search"
            value="<?php echo esc_attr($filters['search']); ?>"
            placeholder="Ba mẹ đang muốn tìm hiểu điều gì?" autocomplete="off">
        <button type="submit" class="screen-reader-text">Tìm kiếm</button>
    </form>
    <?php if ($topics) : ?>
        <nav class="ad-knowledge-topics" aria-label="Các chủ đề Kiến thức">
            <a href="<?php echo esc_url($archive); ?>" <?php if (!$filters['topic']) echo 'aria-current="page"'; ?>>Tất cả</a>
            <?php foreach ($topics as $term) :
                $link = get_term_link($term);
                if (is_wp_error($link)) continue; ?>
                <a href="<?php echo esc_url($link); ?>"><?php echo esc_html($term->name); ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <div id="ad-knowledge-results" aria-live="polite" aria-busy="false">
        <?php andam_knowledge_render_results($filters, $page); ?>
    </div>
</section>
<?php get_footer(); ?>
