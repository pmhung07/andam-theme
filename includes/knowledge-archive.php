<?php
/**
 * AN DAM — 04.6A. Knowledge archive functions.
 * Requires the existing knowledge CPT, no custom DB tables.
 */
defined('ABSPATH') || exit;

function andam_knowledge_curated_topic_ids() {
    $ids = get_option('andam_knowledge_curated_topics', []);
    return is_array($ids) ? array_values(array_unique(array_filter(array_map('absint', $ids)))) : [];
}

function andam_knowledge_topics() {
    if (!taxonomy_exists('knowledge_topic') || !is_object_in_taxonomy('knowledge', 'knowledge_topic')) {
        return [];
    }
    $curated = andam_knowledge_curated_topic_ids();
    if ($curated) {
        $terms = get_terms(['taxonomy' => 'knowledge_topic', 'hide_empty' => false, 'include' => $curated]);
        if (is_wp_error($terms)) return [];
        $lookup = [];
        foreach ($terms as $term) $lookup[(int) $term->term_id] = $term;
        $ordered = [];
        foreach ($curated as $id) if (isset($lookup[$id])) $ordered[] = $lookup[$id];
        return $ordered;
    }
    if (function_exists('andam_get_ordered_terms')) {
        return andam_get_ordered_terms('knowledge_topic');
    }
    $terms = get_terms([
        'taxonomy' => 'knowledge_topic', 'hide_empty' => false,
        'orderby' => 'name', 'order' => 'ASC',
    ]);
    return is_wp_error($terms) ? [] : $terms;
}

function andam_knowledge_filters($input) {
    $input = is_array($input) ? $input : [];
    $raw_search = $input['ad_knowledge_search'] ?? '';
    $raw_topic = $input['ad_topic'] ?? '';
    $search = is_scalar($raw_search) ? sanitize_text_field((string) $raw_search) : '';
    $search = trim(function_exists('mb_substr') ? mb_substr($search, 0, 120) : substr($search, 0, 120));
    $topic = is_scalar($raw_topic) ? absint($raw_topic) : 0;
    if ($topic && (!taxonomy_exists('knowledge_topic') || !term_exists($topic, 'knowledge_topic'))) {
        $topic = -1; // Never convert an invalid topic into "show all".
    }
    return ['search' => $search, 'topic' => $topic];
}

function andam_knowledge_editorial_ids() {
    $value = get_option('andam_knowledge_featured_ids', []);
    return is_array($value) ? array_values(array_unique(array_filter(array_map('absint', $value)))) : [];
}

/** Query published Knowledge, with stable pagination and editorial exclusions. */
function andam_knowledge_query($filters, $page = 1) {
    $page = max(1, (int) $page);
    $args = [
        'post_type' => 'knowledge', 'post_status' => 'publish',
        'posts_per_page' => 8, 'paged' => $page,
        'ignore_sticky_posts' => true, 'orderby' => 'date', 'order' => 'DESC',
    ];
    if ($filters['search'] !== '') $args['s'] = $filters['search'];
    if ($filters['topic'] === -1) {
        $args['post__in'] = [0];
    } elseif ($filters['topic'] > 0) {
        $args['tax_query'] = [[
            'taxonomy' => 'knowledge_topic', 'field' => 'term_id',
            'terms' => [$filters['topic']], 'include_children' => false,
        ]];
    }
    if ($filters['search'] === '' && $filters['topic'] === 0) {
        $featured = andam_knowledge_editorial_ids();
        if ($featured) $args['post__not_in'] = $featured;
    }
    return new WP_Query($args);
}

function andam_knowledge_render_featured() {
    $ids = andam_knowledge_editorial_ids();
    $ids = array_values(array_filter($ids, static function ($id) {
        return get_post_type($id) === 'knowledge' && get_post_status($id) === 'publish';
    }));
    if (!$ids) return;
    $query = new WP_Query([
        'post_type' => 'knowledge', 'post_status' => 'publish',
        'post__in' => $ids, 'orderby' => 'post__in',
        'posts_per_page' => count($ids), 'no_found_rows' => true,
    ]);
    if (!$query->have_posts()) return;
    echo '<div class="ad-knowledge-list ad-knowledge-featured">';
    while ($query->have_posts()) {
        $query->the_post();
        andam_knowledge_render_card(get_the_ID());
    }
    echo '</div>';
    wp_reset_postdata();
}

function andam_knowledge_render_card($id, $use_heading = true) {
    $title = get_the_title($id);
    $url = get_permalink($id);
    $description = get_the_excerpt($id);
    $topics = taxonomy_exists('knowledge_topic') ? get_the_terms($id, 'knowledge_topic') : [];
    ?>
    <article class="ad-knowledge-card">
        <?php if (has_post_thumbnail($id)) : ?>
            <a class="ad-knowledge-card-image" href="<?php echo esc_url($url); ?>" tabindex="-1" aria-hidden="true">
                <?php echo get_the_post_thumbnail($id, 'medium', ['loading' => 'lazy', 'decoding' => 'async']); ?>
            </a>
        <?php endif; ?>
        <div class="ad-knowledge-card-body">
            <?php if ($use_heading) : ?>
                <h2><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($title); ?></a></h2>
            <?php else : ?>
                <div class="ad-knowledge-related-card-title"><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($title); ?></a></div>
            <?php endif; ?>
            <?php if ($description !== '') : ?>
                <p><?php echo esc_html(wp_trim_words($description, 25, '…')); ?></p>
            <?php endif; ?>
            <?php if (function_exists('andam_knowledge_detail_render_tags')) : ?>
                <?php andam_knowledge_detail_render_tags($id); ?>
            <?php elseif ($topics && !is_wp_error($topics)) : ?>
                <div class="ad-knowledge-card-tags">
                    <?php foreach (array_slice($topics, 0, 3) as $term) : ?>
                        <span><?php echo esc_html($term->name); ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </article>
    <?php
}

function andam_knowledge_render_results($filters, $page = 1) {
    $has_featured = $filters['search'] === '' && $filters['topic'] === 0 && $page === 1 && andam_knowledge_editorial_ids();
    if ($has_featured) andam_knowledge_render_featured();
    $query = andam_knowledge_query($filters, $page);
    if (!$query->have_posts() && !$has_featured) {
        echo '<p class="ad-knowledge-empty">Không tìm thấy bài Kiến thức phù hợp. Ba mẹ hãy thử từ khóa hoặc chủ đề khác nhé.</p>';
        return;
    }
    if ($query->have_posts()) echo '<div class="ad-knowledge-list">';
    while ($query->have_posts()) {
        $query->the_post();
        andam_knowledge_render_card(get_the_ID());
    }
    if ($query->post_count) echo '</div>';
    wp_reset_postdata();
    $max = (int) $query->max_num_pages;
    if ($max < 2) return;
    $base = get_post_type_archive_link('knowledge');
    echo '<nav class="ad-knowledge-pages" aria-label="Phân trang kiến thức">';
    for ($i = 1; $i <= min($max, 30); $i++) {
        $url = add_query_arg(array_filter([
            'ad_knowledge_search' => $filters['search'],
            'ad_topic' => $filters['topic'] > 0 ? $filters['topic'] : '',
            'ad_kpage' => $i > 1 ? $i : '',
        ]), $base);
        printf('<a href="%s" data-page="%d" %s>%d</a>',
            esc_url($url), $i, $i === (int) $page ? 'aria-current="page"' : '', $i);
    }
    echo '</nav>';
}

function andam_knowledge_admin_register() {
    add_theme_page('Kiến thức ưu tiên', 'Kiến thức ưu tiên', 'manage_options',
        'andam-knowledge-featured', 'andam_knowledge_admin_page');
}
add_action('admin_menu', 'andam_knowledge_admin_register');

function andam_knowledge_admin_page() {
    if (!current_user_can('manage_options')) wp_die('Không có quyền.');
    $selected = andam_knowledge_editorial_ids();
    $selected_topics = andam_knowledge_curated_topic_ids();
    $all_topics = taxonomy_exists('knowledge_topic') ? get_terms([
        'taxonomy' => 'knowledge_topic', 'hide_empty' => false, 'orderby' => 'name',
    ]) : [];
    if (is_wp_error($all_topics)) $all_topics = [];
    $posts = get_posts([
        'post_type' => 'knowledge', 'post_status' => 'publish',
        'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC',
    ]);
    ?>
    <div class="wrap">
      <h1>Kiến thức ưu tiên trên trang danh sách</h1>
      <p>Chọn tối đa 8 bài và sắp theo thứ tự các ô. Khi có lựa chọn, các bài này được ưu tiên ở trạng thái chưa tìm kiếm/chọn chủ đề. Để trống để hiển thị bài mới nhất.</p>
      <?php if (isset($_GET['saved']) && $_GET['saved'] === '1') : ?><div class="notice notice-success"><p>Đã lưu lựa chọn.</p></div><?php endif; ?>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="andam_save_knowledge_featured">
        <?php wp_nonce_field('andam_save_knowledge_featured'); ?>
        <?php for ($i = 0; $i < 8; $i++) : ?>
          <p><label>Vị trí <?php echo (int) ($i + 1); ?>
            <select name="featured_ids[]" style="width:360px;max-width:100%;">
              <option value="0">— Không chọn —</option>
              <?php foreach ($posts as $item) : ?>
                <option value="<?php echo (int) $item->ID; ?>" <?php selected($selected[$i] ?? 0, $item->ID); ?>><?php echo esc_html($item->post_title); ?></option>
              <?php endforeach; ?>
            </select>
          </label></p>
        <?php endfor; ?>
        <h2>Chủ đề gợi ý</h2>
        <p>Chọn tối đa 8 chủ đề. Thứ tự ô là thứ tự chip. Để trống tất cả thì hiển thị mọi chủ đề.</p>
        <?php for ($i = 0; $i < 8; $i++) : ?>
          <p><label>Vị trí <?php echo (int) ($i + 1); ?>
            <select name="topic_ids[]" style="width:360px;max-width:100%;">
              <option value="0">— Không chọn —</option>
              <?php foreach ($all_topics as $term) : ?>
                <option value="<?php echo (int) $term->term_id; ?>" <?php selected($selected_topics[$i] ?? 0, $term->term_id); ?>><?php echo esc_html($term->name); ?></option>
              <?php endforeach; ?>
            </select>
          </label></p>
        <?php endfor; ?>
        <?php submit_button('Lưu Kiến thức và Chủ đề'); ?>
      </form>
    </div>
    <?php
}

function andam_knowledge_admin_save() {
    if (!current_user_can('manage_options')) wp_die('Không có quyền.');
    check_admin_referer('andam_save_knowledge_featured');
    $raw = isset($_POST['featured_ids']) ? wp_unslash($_POST['featured_ids']) : [];
    if (!is_array($raw)) wp_die('Dữ liệu không hợp lệ.');
    $ids = [];
    foreach (array_slice($raw, 0, 8) as $value) {
        if (!is_scalar($value)) continue;
        $id = absint($value);
        if ($id && !in_array($id, $ids, true) && get_post_type($id) === 'knowledge' && get_post_status($id) === 'publish') {
            $ids[] = $id;
        }
    }
    update_option('andam_knowledge_featured_ids', $ids, false);
    $raw_topics = isset($_POST['topic_ids']) ? wp_unslash($_POST['topic_ids']) : [];
    if (!is_array($raw_topics)) wp_die('Chủ đề không hợp lệ.');
    $topic_ids = [];
    foreach (array_slice($raw_topics, 0, 8) as $value) {
        if (!is_scalar($value)) continue;
        $id = absint($value);
        if (!$id || in_array($id, $topic_ids, true)) continue;
        if (taxonomy_exists('knowledge_topic') && term_exists($id, 'knowledge_topic')) {
            $topic_ids[] = $id;
        }
    }
    update_option('andam_knowledge_curated_topics', $topic_ids, false);
    wp_safe_redirect(add_query_arg('saved', '1', admin_url('themes.php?page=andam-knowledge-featured')));
    exit;
}
add_action('admin_post_andam_save_knowledge_featured', 'andam_knowledge_admin_save');

function andam_knowledge_ajax() {
    if (!check_ajax_referer('andam_knowledge_archive', 'nonce', false)) {
        wp_send_json_error(['message' => 'Phiên truy cập đã hết hạn.'], 403);
    }
    $filters = andam_knowledge_filters(wp_unslash($_POST));
    $page = isset($_POST['ad_kpage']) ? absint($_POST['ad_kpage']) : 1;
    ob_start();
    andam_knowledge_render_results($filters, max(1, $page));
    wp_send_json_success(['html' => ob_get_clean()]);
}
add_action('wp_ajax_andam_knowledge_archive', 'andam_knowledge_ajax');
add_action('wp_ajax_nopriv_andam_knowledge_archive', 'andam_knowledge_ajax');

function andam_knowledge_enqueue() {
    if (!is_post_type_archive('knowledge')) return;
    $base = get_template_directory();
    $uri = get_template_directory_uri();
    $css = '/assets/css/knowledge-archive.css';
    $js = '/assets/js/knowledge-archive.js';
    if (file_exists($base . $css)) {
        wp_enqueue_style('andam-knowledge-archive', $uri . $css, ['andam-theme'], (string) filemtime($base . $css));
    }
    if (file_exists($base . $js)) {
        wp_enqueue_script('andam-knowledge-archive', $uri . $js, [], (string) filemtime($base . $js), true);
        wp_localize_script('andam-knowledge-archive', 'AndamKnowledgeArchive', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('andam_knowledge_archive'),
        ]);
    }
}
add_action('wp_enqueue_scripts', 'andam_knowledge_enqueue');
