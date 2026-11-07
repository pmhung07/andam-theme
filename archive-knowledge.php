<?php
/** Knowledge archive. 04.6A */
defined('ABSPATH') || exit;
get_header();
$filters = andam_knowledge_filters(wp_unslash($_GET));
$page_raw = $_GET['ad_kpage'] ?? 1;
$page = is_scalar($page_raw) ? max(1, absint($page_raw)) : 1;
$topics = andam_knowledge_topics();
?>
<section class="ad-knowledge-archive" aria-labelledby="ad-knowledge-heading">
  <h1 id="ad-knowledge-heading">KIẾN THỨC ĂN DẶM</h1>
  <p class="ad-knowledge-lead">Những kiến thức giúp ba mẹ tự tin hơn trong từng giai đoạn ăn dặm của bé.</p>
  <form method="get" action="<?php echo esc_url(get_post_type_archive_link('knowledge')); ?>" id="ad-knowledge-search-form" role="search">
    <label for="ad-knowledge-search" class="screen-reader-text">Tìm kiếm Kiến thức</label>
    <input id="ad-knowledge-search" type="search" name="ad_knowledge_search" value="<?php echo esc_attr($filters['search']); ?>" placeholder="Ba mẹ muốn tìm hiểu điều gì?" autocomplete="off">
    <button type="submit">Tìm kiếm</button>
  </form>
  <?php if ($topics) : ?>
    <div class="ad-knowledge-topics" aria-label="Chủ đề Kiến thức">
      <a href="<?php echo esc_url(get_post_type_archive_link('knowledge')); ?>" data-topic="0" <?php if (!$filters['topic']) echo 'aria-current="true"'; ?>>Tất cả</a>
      <?php foreach ($topics as $term) : ?>
        <a href="<?php echo esc_url(add_query_arg('ad_topic', $term->term_id, get_post_type_archive_link('knowledge'))); ?>" data-topic="<?php echo (int) $term->term_id; ?>" <?php if ($filters['topic'] === (int) $term->term_id) echo 'aria-current="true"'; ?>><?php echo esc_html($term->name); ?></a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <div id="ad-knowledge-results" aria-live="polite" aria-busy="false">
    <?php andam_knowledge_render_results($filters, $page); ?>
  </div>
</section>
<?php get_footer(); ?>
