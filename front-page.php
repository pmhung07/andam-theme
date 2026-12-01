<?php
/** Trang chủ ĂN DẶM — Bài 04.2E. */
defined('ABSPATH') || exit;
get_header();
$filters = andam_home_parse_filters(wp_unslash($_GET));
$ages = andam_age_filter_groups('recipe');
$ingredients = andam_home_ingredients();
$selected_ingredients = $filters['ingredients'];
$recipe_archive = andam_layout_archive_url('recipe');
$meal_archive = andam_layout_archive_url('meal_plan');
$equipment_archive = andam_layout_archive_url('equipment');
$prep_url = function_exists('andam_prep_page_url') ? andam_prep_page_url() : '';
$ingredient_archive = andam_layout_archive_url('ingredient');
$knowledge_archive = andam_layout_archive_url('knowledge');
// Bài hướng dẫn được Admin chọn riêng. Không có lựa chọn thì không hiện banner.
$intro_id = absint(get_option('andam_home_intro_knowledge', 0));
if (!$intro_id || get_post_type($intro_id) !== 'knowledge' || get_post_status($intro_id) !== 'publish') {
    $intro_id = 0;
}

$featured_knowledge = andam_layout_featured_knowledge();
$preparation_cards = [
    [
        'title' => 'DỤNG CỤ HỖ TRỢ BÉ ĂN',
        'description' => 'Gợi ý các món đồ giúp bé tập ăn gọn gàng, thoải mái ngay từ những bữa đầu',
        'icon' => 'spoon', 'key' => 'prep_spoon', 'tab' => 'eat',
        'more' => ['Xem thêm'],
    ],
    [
        'title' => "DỤNG CỤ CHẾ BIẾN\nVÀ BẢO QUẢN",
        'description' => 'Tổng hợp đồ dùng hỗ trợ mẹ chế biến và bảo quản đồ ăn dặm nhanh gọn, an toàn',
        'icon' => 'blender', 'key' => 'prep_blender', 'tab' => 'cook',
        'more' => ['Xem thêm'],
    ],
    [
        'title' => 'NGUYÊN LIỆU CẦN CÓ',
        'description' => 'Danh sách thực phẩm nền tảng dễ chế biến cho giai đoạn đầu ăn dặm cho bé',
        'icon' => 'jar', 'key' => 'prep_jar', 'tab' => 'ingredients',
        'more' => ['Xem thêm'],
    ],
];
?>
<section class="ad-home-intro" aria-labelledby="home-recipe-heading">
    <h1 id="home-recipe-heading">GỢI Ý MÓN ĂN CHO BÉ</h1>
    <span class="ad-home-heading-line" aria-hidden="true"></span>
    <p>Khám phá các công thức ăn dặm theo <strong>độ tuổi, nguyên liệu</strong> và khả năng ăn của bé.</p>
</section>
<section class="ad-home-recipe-section" id="cong-thuc-goi-y" aria-label="Công thức ăn dặm gợi ý">
    <form id="ad-home-filter-form" class="ad-home-chip-form" action="<?php echo esc_url(home_url('/')); ?>" method="get">
        <fieldset class="ad-home-chip-group">
            <legend class="screen-reader-text">Lọc theo tháng tuổi</legend>
            <div class="ad-home-chip-track ad-home-age-track" aria-label="Chọn tháng tuổi">
                <?php foreach ($ages as $group) : ?>
                    <label class="ad-home-chip ad-home-age-chip">
                        <input type="checkbox" name="ad_age" value="<?php echo esc_attr($group['key']); ?>" data-legacy-term-ids="<?php echo esc_attr(andam_age_filter_legacy_ids($group)); ?>" <?php checked($filters['age'], $group['key']); ?>>
                        <span class="ad-home-chip-label">
                            <span class="ad-home-chip-icon" aria-hidden="true"><?php echo function_exists('andam_entity_term_icon_id') && andam_entity_term_icon_id($group['icon_term_id']) ? andam_polish_image(andam_entity_term_icon_id($group['icon_term_id']), 'ad-age-term-icon') : andam_ui_icon('calendar'); ?></span>
                            <span class="ad-home-chip-text"><?php echo esc_html($group['label']); ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <fieldset class="ad-home-chip-group">
            <legend class="screen-reader-text">Lọc theo nguyên liệu</legend>
            <div class="ad-home-chip-track ad-home-ingredient-track" aria-label="Chọn nguyên liệu">
                <?php foreach ($ingredients as $ingredient) : ?>
                    <label class="ad-home-chip ad-home-ingredient-chip">
                        <input type="checkbox" name="ad_ingredients[]" value="<?php echo esc_attr((string)$ingredient->ID); ?>" <?php checked(in_array((int)$ingredient->ID, $selected_ingredients, true)); ?>>
                        <span class="ad-home-chip-label"><?php andam_polish_ingredient_label($ingredient->ID, $ingredient->post_title); ?></span>
                    </label>
                <?php endforeach; ?>
                <?php if (!$ingredients) : ?><span class="ad-home-chip-empty">Admin chưa chọn nguyên liệu hiển thị.</span><?php endif; ?>
            </div>
        </fieldset>
        <div class="ad-home-filter-utility">
            <button type="button" id="ad-home-reset" class="ad-home-clear" <?php if (!andam_home_has_filters($filters)) echo 'hidden'; ?>>Xóa bộ lọc</button>
        </div>
        <noscript><button type="submit" class="ad-home-noscript-submit">Xem Công thức</button></noscript>
    </form>
    <!-- Session đã có tiêu chí: JavaScript thay form bằng nhãn chỉ xem. -->
    <div id="ad-home-session-summary" class="ad-home-session-summary" hidden aria-live="polite">
        <div id="ad-home-session-chips" class="ad-home-session-chips" aria-label="Các tiêu chí đã chọn"></div>
        <p id="ad-home-session-note" class="ad-home-session-note" hidden>
            Ba mẹ hãy khám phá thêm nhiều công thức khác với bộ lọc hoàn chỉnh
            <a id="ad-home-session-link" href="<?php echo esc_url($recipe_archive ?: '#'); ?>">tại đây</a>.
        </p>
    </div>
    <div class="ad-home-carousel-shell">
        <button type="button" class="ad-home-carousel-arrow ad-home-arrow-prev" aria-label="Công thức phía trước" hidden>‹</button>
        <div id="ad-home-results" class="ad-home-results" aria-live="polite" aria-busy="false"><?php andam_home_render_results($filters); ?></div>
        <button type="button" class="ad-home-carousel-arrow ad-home-arrow-next" aria-label="Công thức tiếp theo" hidden>›</button>
    </div>
    <div class="ad-home-more"><a id="ad-home-more-link" href="<?php echo esc_url($recipe_archive ?: '#'); ?>" <?php if (!$recipe_archive) echo 'aria-disabled="true"'; ?>>Khám phá thêm nhiều công thức khác</a></div>
</section>
<?php if ($intro_id) : ?>
<section class="ad-home-new-parent" aria-labelledby="ad-home-new-parent-title">
    <span class="ad-home-new-parent-icon" aria-hidden="true">
        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="24" cy="26" r="17"/><path d="M18 12c-1-6 7-9 9-3 1 4-4 7-6 4M8 22l-4 4 4 4M40 22l4 4-4 4"/><circle cx="18" cy="25" r="1.4" fill="currentColor" stroke="none"/><circle cx="30" cy="25" r="1.4" fill="currentColor" stroke="none"/><path d="M20 32c3 3 6 3 9 0"/></svg>
    </span>
    <div class="ad-home-new-parent-copy">
        <h2 id="ad-home-new-parent-title"><a class="ad-home-new-parent-title-link" href="<?php echo esc_url(get_permalink($intro_id)); ?>"><?php echo esc_html(get_the_title($intro_id)); ?></a></h2>
        <?php $intro_excerpt = trim((string) get_post_field('post_excerpt', $intro_id)); ?>
        <?php if ($intro_excerpt !== '') : ?><p><?php echo esc_html($intro_excerpt); ?></p><?php endif; ?>
        <a class="ad-home-new-parent-link" href="<?php echo esc_url(get_permalink($intro_id)); ?>">Xem hướng dẫn <span aria-hidden="true">⟶</span></a>
    </div>
</section>
<?php endif; ?>
<section class="ad-home-content-section ad-home-preparation-section" aria-labelledby="home-preparation-heading">
    <h2 class="ad-home-section-title" id="home-preparation-heading">BA MẸ MỚI CẦN CHUẨN BỊ!</h2>
    <span class="ad-home-section-line" aria-hidden="true"></span>
    <p class="ad-home-section-description">Lên kế hoạch chuẩn bị những dụng cụ và nguyên liệu cần thiết để duy trì việc chế biến ăn dặm nhẹ nhàng mỗi ngày.</p>
    <div class="ad-home-preparation-grid">
        <?php foreach ($preparation_cards as $card) : ?>
            <?php
            $tab = $card['tab'];
            // Chính nguồn dữ liệu của trang Chuẩn bị: checklist + equipment_group của Admin.
            $items = function_exists('andam_prep_checklist') ? array_slice(andam_prep_checklist($tab), 0, 3) : [];
            $url = $prep_url ? add_query_arg('ad_prep', $tab, $prep_url) : '';
            ?>
            <article class="ad-home-preparation-card">
                <span class="ad-home-preparation-icon" aria-hidden="true">
                    <?php echo andam_polish_icon_id($card['key']) ? andam_polish_icon($card['key'], 'ad-custom-preparation-icon') : andam_ui_icon($card['icon']); ?>
                </span>
                <h3 class="ad-home-preparation-title"><?php echo nl2br(esc_html($card['title'])); ?></h3>
                <p class="ad-home-preparation-description"><?php echo esc_html($card['description']); ?></p>
                <div class="ad-home-preparation-items">
                    <?php foreach ($items as $item) : ?>
                        <?php $object_id = absint($item['id']); ?>
                        <a class="ad-home-preparation-item" href="<?php echo esc_url(get_permalink($object_id)); ?>">
                            <span class="ad-home-preparation-item-icon" aria-hidden="true"><?php echo function_exists('andam_prep_entity_icon') ? andam_prep_entity_icon($object_id) : ''; ?></span>
                            <span class="ad-home-preparation-item-name"><?php echo esc_html(get_the_title($object_id)); ?></span>
                        </a>
                    <?php endforeach; ?>
                    <?php if ($url) : ?>
                        <a class="ad-home-preparation-more-tile" href="<?php echo esc_url($url); ?>">
                            <span aria-hidden="true">...</span>
                            <?php foreach ($card['more'] as $line) : ?><span><?php echo esc_html($line); ?></span><?php endforeach; ?>
                        </a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<section class="ad-home-content-section ad-home-knowledge-section" aria-labelledby="home-knowledge-heading">
    <h2 class="ad-home-section-title" id="home-knowledge-heading">NHỮNG ĐIỀU BA MẸ NÊN BIẾT</h2>
    <span class="ad-home-section-line" aria-hidden="true"></span>
    <p class="ad-home-section-description ad-home-knowledge-description">Giải đáp những thắc mắc thường gặp để ba mẹ tự tin hơn trong từng giai đoạn ăn dặm của bé.</p>
    <?php
    $featured_id = $featured_knowledge ? (int)$featured_knowledge->ID : 0;
    $knowledge_ids = ($featured_id && $featured_id !== $intro_id) ? [$featured_id] : [];
    $excluded_knowledge_ids = $intro_id ? [$intro_id] : [];
    $excluded_knowledge_ids = array_merge($excluded_knowledge_ids, $knowledge_ids);
    if (post_type_exists('knowledge')) {
        $recent = get_posts([
            'post_type' => 'knowledge', 'post_status' => 'publish', 'posts_per_page' => 5,
            'post__not_in' => $excluded_knowledge_ids, 'orderby' => 'date', 'order' => 'DESC',
        ]);
        foreach ($recent as $item) {
            if (count($knowledge_ids) >= 5) break;
            $knowledge_ids[] = (int)$item->ID;
        }
    }
    ?>
    <?php if ($knowledge_ids) : ?>
        <div class="ad-home-knowledge-list">
            <?php foreach ($knowledge_ids as $index => $knowledge_id) : ?>
                <article class="ad-home-knowledge-feature<?php echo $index === 0 ? ' is-featured' : ''; ?>">
                    <div class="ad-home-knowledge-copy"><h3><a href="<?php echo esc_url(get_permalink($knowledge_id)); ?>"><?php echo esc_html(get_the_title($knowledge_id)); ?></a></h3>
                        <?php $excerpt = get_the_excerpt($knowledge_id); if ($excerpt !== '') : ?><p><?php echo esc_html(wp_trim_words($excerpt, 22, '…')); ?></p><?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else : ?><div class="ad-empty">Chưa có bài Kiến thức được xuất bản.</div><?php endif; ?>
    <?php if ($knowledge_archive) : ?><div class="ad-home-more"><a href="<?php echo esc_url($knowledge_archive); ?>">Khám phá thêm nhiều kiến thức khác</a></div><?php endif; ?>
</section>
<?php get_footer(); ?>
