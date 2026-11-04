<?php

defined('ABSPATH') || exit;

get_header();

$filters = andam_home_parse_filters(
    wp_unslash($_GET)
);

$ages = andam_home_terms('age');
$ingredients = andam_home_ingredients();

$selected_ingredients = $filters['ingredients'];

$recipe_archive = andam_layout_archive_url('recipe');
$meal_archive = andam_layout_archive_url('meal_plan');
$equipment_archive = andam_layout_archive_url('equipment');
$ingredient_archive = andam_layout_archive_url('ingredient');
$knowledge_archive = andam_layout_archive_url('knowledge');

$meal_ages = andam_layout_meal_age_terms();
$featured_knowledge = andam_layout_featured_knowledge();

$preparation_cards = [
    [
        'title' => 'DỤNG CỤ',
        'subtitle' => 'HỖ TRỢ BÉ ĂN',
        'icon' => 'spoon',
        'url' => $equipment_archive,
    ],
    [
        'title' => 'CHẾ BIẾN',
        'subtitle' => 'VÀ BẢO QUẢN',
        'icon' => 'blender',
        'url' => andam_layout_page_url(
            'che-bien-va-bao-quan'
        ) ?: $equipment_archive,
    ],
    [
        'title' => 'NGUYÊN LIỆU',
        'subtitle' => 'CẦN CÓ',
        'icon' => 'jar',
        'url' => andam_layout_page_url(
            'nguyen-lieu-can-co'
        ) ?: $ingredient_archive,
    ],
];
?>

<section
    class="ad-home-intro"
    aria-labelledby="home-recipe-heading"
>
    <h1 id="home-recipe-heading">
        BA MẸ NẤU GÌ CHO BÉ?
    </h1>

    <span
        class="ad-home-heading-line"
        aria-hidden="true"
    ></span>

    <p>
        Khám phá các công thức ăn dặm theo
        <strong>độ tuổi, nguyên liệu</strong>
        và khả năng ăn của bé.
    </p>
</section>

<section
    class="ad-home-recipe-section"
    id="cong-thuc-goi-y"
    aria-label="Công thức ăn dặm gợi ý"
>
    <form
        id="ad-home-filter-form"
        class="ad-home-chip-form"
        action="<?php echo esc_url(home_url('/')); ?>"
        method="get"
    >
        <fieldset class="ad-home-chip-group">
            <legend class="screen-reader-text">
                Lọc theo tháng tuổi
            </legend>

            <div
                class="ad-home-chip-track ad-home-age-track"
                aria-label="Chọn tháng tuổi"
            >
                <?php foreach ($ages as $term) : ?>
                    <label
                        class="ad-home-chip ad-home-age-chip"
                    >
                        <input
                            type="checkbox"
                            name="ad_age"
                            value="<?php echo esc_attr(
                                (string) $term->term_id
                            ); ?>"
                            <?php checked(
                                (int) $filters['age'],
                                (int) $term->term_id
                            ); ?>
                        >

                        <span class="ad-home-chip-label">
                            <span class="ad-home-chip-icon">
                                <?php echo andam_ui_icon('calendar'); ?>
                            </span>

                            <?php echo esc_html($term->name); ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <fieldset class="ad-home-chip-group">
            <legend class="screen-reader-text">
                Lọc theo Nguyên liệu
            </legend>

            <div
                class="ad-home-chip-track ad-home-ingredient-track"
                aria-label="Chọn Nguyên liệu"
            >
                <?php foreach ($ingredients as $ingredient) : ?>
                    <label
                        class="ad-home-chip ad-home-ingredient-chip"
                    >
                        <input
                            type="checkbox"
                            name="ad_ingredients[]"
                            value="<?php echo esc_attr(
                                (string) $ingredient->ID
                            ); ?>"
                            <?php checked(
                                in_array(
                                    (int) $ingredient->ID,
                                    $selected_ingredients,
                                    true
                                )
                            ); ?>
                        >

                        <span class="ad-home-chip-label">
                            <?php echo esc_html(
                                $ingredient->post_title
                            ); ?>
                        </span>
                    </label>
                <?php endforeach; ?>

                <?php if (!$ingredients) : ?>
                    <span class="ad-home-chip-empty">
                        Admin chưa chọn Nguyên liệu hiển thị.
                    </span>
                <?php endif; ?>
            </div>
        </fieldset>

        <div class="ad-home-filter-utility">
            <button
                type="button"
                id="ad-home-reset"
                class="ad-home-clear"
                <?php if (
                    !andam_home_has_filters($filters)
                ) : ?>
                    hidden
                <?php endif; ?>
            >
                Xóa bộ lọc
            </button>
        </div>

        <noscript>
            <button
                type="submit"
                class="ad-home-noscript-submit"
            >
                Xem Công thức
            </button>
        </noscript>
    </form>

    <div class="ad-home-carousel-shell">
        <button
            type="button"
            class="ad-home-carousel-arrow ad-home-arrow-prev"
            aria-label="Công thức phía trước"
            hidden
        >‹</button>

        <div
            id="ad-home-results"
            class="ad-home-results"
            aria-live="polite"
            aria-busy="false"
        >
            <?php andam_home_render_results($filters); ?>
        </div>

        <button
            type="button"
            class="ad-home-carousel-arrow ad-home-arrow-next"
            aria-label="Công thức tiếp theo"
            hidden
        >›</button>
    </div>

    <div class="ad-home-more">
        <a
            id="ad-home-more-link"
            href="<?php echo esc_url(
                $recipe_archive ?: '#'
            ); ?>"
        >
            Khám phá thêm nhiều công thức khác
        </a>
    </div>
</section>

<section
    class="ad-home-content-section ad-home-meal-section"
    aria-labelledby="home-meal-heading"
>
    <h2
        id="home-meal-heading"
        class="ad-home-section-title"
    >
        THỰC ĐƠN CHO BÉ HÔM NAY
    </h2>

    <span
        class="ad-home-section-line"
        aria-hidden="true"
    ></span>

    <p class="ad-home-section-description">
        Tham khảo những thực đơn được chọn lọc theo
        từng giai đoạn ăn dặm của bé.
    </p>

    <?php if ($meal_ages) : ?>
        <div class="ad-home-meal-grid">
            <?php foreach ($meal_ages as $term) : ?>
                <?php
                // Trang archive Thực đơn sẽ xử lý tham số
                // ad_age ở bài triển khai module Thực đơn.
                $url = $meal_archive
                    ? add_query_arg(
                        'ad_age',
                        (int) $term->term_id,
                        $meal_archive
                    )
                    : '';
                ?>

                <?php if ($url) : ?>
                    <a
                        class="ad-home-meal-tile"
                        href="<?php echo esc_url($url); ?>"
                    >
                        <?php echo andam_ui_icon('calendar'); ?>
                        <span>
                            <?php echo esc_html($term->name); ?>
                        </span>
                    </a>
                <?php else : ?>
                    <div
                        class="ad-home-meal-tile"
                        aria-disabled="true"
                    >
                        <?php echo andam_ui_icon('calendar'); ?>
                        <span>
                            <?php echo esc_html($term->name); ?>
                        </span>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <div class="ad-empty">
            Chưa có các tháng tuổi dành cho Thực đơn.
        </div>
    <?php endif; ?>
</section>

<section
    class="ad-home-content-section ad-home-preparation-section"
    aria-labelledby="home-preparation-heading"
>
    <h2
        id="home-preparation-heading"
        class="ad-home-section-title"
    >
        BA MẸ MỚI CẦN CHUẨN BỊ!
    </h2>

    <span
        class="ad-home-section-line"
        aria-hidden="true"
    ></span>

    <p class="ad-home-section-description">
        Lên kế hoạch chuẩn bị những dụng cụ và nguyên liệu
        cần thiết để duy trì việc chế biến ăn dặm
        nhẹ nhàng mỗi ngày.
    </p>

    <div class="ad-home-preparation-grid">
        <?php foreach ($preparation_cards as $card) : ?>
            <?php
            $tag = $card['url'] ? 'a' : 'div';
            ?>

            <<?php echo $tag; ?>
                class="ad-home-preparation-card"
                <?php if ($card['url']) : ?>
                    href="<?php echo esc_url(
                        $card['url']
                    ); ?>"
                <?php else : ?>
                    aria-disabled="true"
                <?php endif; ?>
            >
                <span class="ad-home-preparation-icon">
                    <?php echo andam_ui_icon(
                        $card['icon']
                    ); ?>
                </span>

                <span class="ad-home-preparation-title">
                    <?php echo esc_html(
                        $card['title']
                    ); ?>

                    <span>
                        <?php echo esc_html(
                            $card['subtitle']
                        ); ?>
                    </span>
                </span>
            </<?php echo $tag; ?>>
        <?php endforeach; ?>
    </div>
</section>

<section
    class="ad-home-content-section ad-home-knowledge-section"
    aria-labelledby="home-knowledge-heading"
>
    <h2
        id="home-knowledge-heading"
        class="ad-home-section-title"
    >
        NHỮNG ĐIỀU BA MẸ NÊN BIẾT
    </h2>

    <span
        class="ad-home-section-line"
        aria-hidden="true"
    ></span>

    <p class="ad-home-section-description">
        Giải đáp những thắc mắc thường gặp để ba mẹ
        tự tin hơn trong từng giai đoạn ăn dặm của bé.
    </p>

    <?php if ($featured_knowledge) : ?>
        <article class="ad-home-knowledge-feature">
            <?php if (
                has_post_thumbnail($featured_knowledge->ID)
            ) : ?>
                <a
                    class="ad-home-knowledge-image"
                    href="<?php echo esc_url(
                        get_permalink($featured_knowledge->ID)
                    ); ?>"
                    tabindex="-1"
                    aria-hidden="true"
                >
                    <?php echo get_the_post_thumbnail(
                        $featured_knowledge->ID,
                        'medium_large',
                        [
                            'loading' => 'lazy',
                            'decoding' => 'async',
                        ]
                    ); ?>
                </a>
            <?php endif; ?>

            <div class="ad-home-knowledge-copy">
                <h3>
                    <a href="<?php echo esc_url(
                        get_permalink($featured_knowledge->ID)
                    ); ?>">
                        <?php echo esc_html(
                            get_the_title($featured_knowledge->ID)
                        ); ?>
                    </a>
                </h3>

                <?php
                $excerpt = get_the_excerpt(
                    $featured_knowledge->ID
                );

                if ($excerpt !== '') :
                    ?>
                    <p>
                        <?php echo esc_html(
                            wp_trim_words(
                                $excerpt,
                                25,
                                '…'
                            )
                        ); ?>
                    </p>
                <?php endif; ?>
            </div>
        </article>
    <?php else : ?>
        <div class="ad-empty">
            Chưa có bài Kiến thức được xuất bản.
        </div>
    <?php endif; ?>

    <?php if ($knowledge_archive) : ?>
        <div class="ad-home-more">
            <a href="<?php echo esc_url(
                $knowledge_archive
            ); ?>">
                Khám phá thêm nhiều kiến thức khác
            </a>
        </div>
    <?php endif; ?>
</section>

<?php get_footer(); ?>
