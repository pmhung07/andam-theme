<?php

defined('ABSPATH') || exit;

get_header();

$filters = andam_home_parse_filters(
    wp_unslash($_GET)
);

$ages = andam_home_terms('age');
$ingredients = andam_home_ingredients();

$selected_ingredients = $filters['ingredients'];

$archive_url = get_post_type_archive_link('recipe') ?: '';
?>

<section class="ad-home-intro">
    <h1>BA MẸ NẤU GÌ CHO BÉ?</h1>

    <span class="ad-home-heading-line" aria-hidden="true"></span>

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
                    <?php
                    $is_selected =
                        (int) $filters['age'] ===
                        (int) $term->term_id;
                    ?>

                    <label class="ad-home-chip ad-home-age-chip">
                        <input
                            type="checkbox"
                            name="ad_age"
                            value="<?php echo esc_attr(
                                (string) $term->term_id
                            ); ?>"
                            <?php checked($is_selected); ?>
                        >

                        <span class="ad-home-chip-label">
                            <span
                                class="ad-home-chip-icon"
                                aria-hidden="true"
                            >▦</span>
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
                    <?php
                    $is_selected = in_array(
                        (int) $ingredient->ID,
                        $selected_ingredients,
                        true
                    );
                    ?>

                    <label class="ad-home-chip ad-home-ingredient-chip">
                        <input
                            type="checkbox"
                            name="ad_ingredients[]"
                            value="<?php echo esc_attr(
                                (string) $ingredient->ID
                            ); ?>"
                            <?php checked($is_selected); ?>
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
                <?php if (!andam_home_has_filters($filters)) : ?>
                    hidden
                <?php endif; ?>
            >
                Xóa bộ lọc
            </button>
        </div>

        <noscript>
            <button type="submit" class="ad-home-noscript-submit">
                Xem Công thức
            </button>
        </noscript>
    </form>

    <div class="ad-home-carousel-shell">
        <button
            type="button"
            class="ad-home-carousel-arrow ad-home-arrow-prev"
            aria-label="Xem các Công thức phía trước"
            hidden
        >
            ‹
        </button>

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
            aria-label="Xem các Công thức tiếp theo"
            hidden
        >
            ›
        </button>
    </div>

    <div class="ad-home-more">
        <a
            id="ad-home-more-link"
            href="<?php echo esc_url($archive_url ?: '#'); ?>"
        >
            Khám phá thêm nhiều công thức khác
        </a>
    </div>
</section>

<?php
/**
 * Section Kiến thức hiện tại — giữ làm dữ liệu thử.
 * Bài 04.2D sẽ thay theo thiết kế Trang chủ đầy đủ.
 */
if (post_type_exists('knowledge')) :
    $knowledge = new WP_Query([
        'post_type'      => 'knowledge',
        'post_status'    => 'publish',
        'posts_per_page' => 3,
        'no_found_rows'  => true,
    ]);
    ?>

    <section class="ad-section">
        <div class="ad-section-heading">
            <h2>NHỮNG ĐIỀU BA MẸ NÊN BIẾT</h2>
        </div>

        <p>
            Giải đáp những thắc mắc thường gặp
            để ba mẹ tự tin hơn trong từng giai đoạn
            ăn dặm của bé.
        </p>

        <?php if ($knowledge->have_posts()) : ?>
            <div class="ad-grid">
                <?php while ($knowledge->have_posts()) : ?>
                    <?php
                    $knowledge->the_post();
                    andam_theme_render_card(get_the_ID());
                    ?>
                <?php endwhile; ?>
            </div>
        <?php else : ?>
            <div class="ad-empty">
                Chưa có bài Kiến thức được xuất bản.
            </div>
        <?php endif; ?>
    </section>

    <?php
    wp_reset_postdata();
endif;

get_footer();
