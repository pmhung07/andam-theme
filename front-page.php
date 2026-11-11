<?php
/** Trang chủ ĂN DẶM — Bài 04.2E. */
defined('ABSPATH') || exit;
get_header();
$filters = andam_home_parse_filters(wp_unslash($_GET));
$ages = andam_home_terms('age');
$ingredients = andam_home_ingredients();
$selected_ingredients = $filters['ingredients'];
$recipe_archive = andam_layout_archive_url('recipe');
$meal_archive = andam_layout_archive_url('meal_plan');
$equipment_archive = andam_layout_archive_url('equipment');
$prep_url = function_exists('andam_prep_page_url') ? andam_prep_page_url() : '';
$ingredient_archive = andam_layout_archive_url('ingredient');
$knowledge_archive = andam_layout_archive_url('knowledge');
$meal_ages = andam_layout_meal_age_terms();
$featured_knowledge = andam_layout_featured_knowledge();
$preparation_cards = [
    ['title' => 'DỤNG CỤ', 'subtitle' => 'HỖ TRỢ BÉ ĂN', 'icon' => 'spoon', 'key' => 'prep_spoon', 'url' => ($prep_url ? add_query_arg('ad_prep','eat',$prep_url) : '')],
    ['title' => 'CHẾ BIẾN', 'subtitle' => 'VÀ BẢO QUẢN', 'icon' => 'blender', 'key' => 'prep_blender', 'url' => ($prep_url ? add_query_arg('ad_prep','cook',$prep_url) : '')],
    ['title' => 'NGUYÊN LIỆU', 'subtitle' => 'CẦN CÓ', 'icon' => 'jar', 'key' => 'prep_jar', 'url' => ($prep_url ? add_query_arg('ad_prep','ingredients',$prep_url) : '')],
];
?>
<section class="ad-home-intro" aria-labelledby="home-recipe-heading">
    <h1 id="home-recipe-heading">BA MẸ NẤU GÌ CHO BÉ?</h1>
    <span class="ad-home-heading-line" aria-hidden="true"></span>
    <p>Khám phá các công thức ăn dặm theo <strong>độ tuổi, nguyên liệu</strong> và khả năng ăn của bé.</p>
</section>
<section class="ad-home-recipe-section" id="cong-thuc-goi-y" aria-label="Công thức ăn dặm gợi ý">
    <form id="ad-home-filter-form" class="ad-home-chip-form" action="<?php echo esc_url(home_url('/')); ?>" method="get">
        <fieldset class="ad-home-chip-group">
            <legend class="screen-reader-text">Lọc theo tháng tuổi</legend>
            <div class="ad-home-chip-track ad-home-age-track" aria-label="Chọn tháng tuổi">
                <?php foreach ($ages as $term) : ?>
                    <label class="ad-home-chip ad-home-age-chip">
                        <input type="checkbox" name="ad_age" value="<?php echo esc_attr((string)$term->term_id); ?>" <?php checked((int)$filters['age'], (int)$term->term_id); ?>>
                        <span class="ad-home-chip-label">
                            <span class="ad-home-chip-icon" aria-hidden="true"><?php echo function_exists('andam_entity_term_icon_id') && andam_entity_term_icon_id($term->term_id) ? andam_polish_image(andam_entity_term_icon_id($term->term_id), 'ad-age-term-icon') : andam_ui_icon('calendar'); ?></span>
                            <span class="ad-home-chip-text"><?php echo esc_html($term->name); ?></span>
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
<section class="ad-home-content-section ad-home-meal-section" aria-labelledby="home-meal-heading">
    <h2 class="ad-home-section-title" id="home-meal-heading">THỰC ĐƠN CHO BÉ HÔM NAY</h2>
    <span class="ad-home-section-line" aria-hidden="true"></span>
    <p class="ad-home-section-description">Tham khảo những thực đơn được chọn lọc theo từng giai đoạn ăn dặm của bé.</p>
    <?php if ($meal_ages) : ?>
        <div class="ad-home-meal-grid">
            <?php foreach ($meal_ages as $term) : ?>
                <?php $url = $meal_archive ? add_query_arg('ad_age', (int)$term->term_id, $meal_archive) : ''; ?>
                <?php if ($url) : ?><a class="ad-home-meal-tile" href="<?php echo esc_url($url); ?>">
                <?php else : ?><div class="ad-home-meal-tile" aria-disabled="true">
                <?php endif; ?>
                    <span class="ad-home-meal-icon" aria-hidden="true"><?php echo function_exists('andam_entity_term_icon_id') && andam_entity_term_icon_id($term->term_id) ? andam_polish_image(andam_entity_term_icon_id($term->term_id), 'ad-age-term-icon') : andam_ui_icon('calendar'); ?></span>
                    <span class="ad-home-meal-label"><?php echo esc_html($term->name); ?></span>
                <?php echo $url ? '</a>' : '</div>'; ?>
            <?php endforeach; ?>
        </div>
    <?php else : ?><div class="ad-empty">Chưa có các tháng tuổi dành cho Thực đơn.</div><?php endif; ?>
</section>
<section class="ad-home-content-section ad-home-preparation-section" aria-labelledby="home-preparation-heading">
    <h2 class="ad-home-section-title" id="home-preparation-heading">BA MẸ MỚI CẦN CHUẨN BỊ!</h2>
    <span class="ad-home-section-line" aria-hidden="true"></span>
    <p class="ad-home-section-description">Lên kế hoạch chuẩn bị những dụng cụ và nguyên liệu cần thiết để duy trì việc chế biến ăn dặm nhẹ nhàng mỗi ngày.</p>
    <div class="ad-home-preparation-grid">
        <?php foreach ($preparation_cards as $card) : ?>
            <?php if ($card['url']) : ?><a class="ad-home-preparation-card" href="<?php echo esc_url($card['url']); ?>">
            <?php else : ?><div class="ad-home-preparation-card" aria-disabled="true">
            <?php endif; ?>
                <span class="ad-home-preparation-icon" aria-hidden="true">
                    <?php echo andam_polish_icon_id($card['key']) ? andam_polish_icon($card['key'], 'ad-custom-preparation-icon') : andam_ui_icon($card['icon']); ?>
                </span>
                <span class="ad-home-preparation-title"><?php echo esc_html($card['title']); ?><span><?php echo esc_html($card['subtitle']); ?></span></span>
            <?php echo $card['url'] ? '</a>' : '</div>'; ?>
        <?php endforeach; ?>
    </div>
</section>
<section class="ad-home-content-section ad-home-knowledge-section" aria-labelledby="home-knowledge-heading">
    <h2 class="ad-home-section-title" id="home-knowledge-heading">NHỮNG ĐIỀU BA MẸ NÊN BIẾT</h2>
    <span class="ad-home-section-line" aria-hidden="true"></span>
    <p class="ad-home-section-description">Giải đáp những thắc mắc thường gặp để ba mẹ tự tin hơn trong từng giai đoạn ăn dặm của bé.</p>
    <?php
    $featured_id = $featured_knowledge ? (int)$featured_knowledge->ID : 0;
    $knowledge_ids = $featured_id ? [$featured_id] : [];
    if (post_type_exists('knowledge')) {
        $recent = get_posts([
            'post_type' => 'knowledge', 'post_status' => 'publish', 'posts_per_page' => 5,
            'post__not_in' => $knowledge_ids, 'orderby' => 'date', 'order' => 'DESC',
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
                    <?php if (has_post_thumbnail($knowledge_id)) : ?>
                        <a class="ad-home-knowledge-image" href="<?php echo esc_url(get_permalink($knowledge_id)); ?>" aria-label="<?php echo esc_attr(get_the_title($knowledge_id)); ?>">
                            <?php echo get_the_post_thumbnail($knowledge_id, 'medium_large', ['loading' => 'lazy', 'decoding' => 'async']); ?>
                        </a>
                    <?php endif; ?>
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
