<?php

defined('ABSPATH') || exit;

get_header();

$filters = andam_home_parse_filters(
    wp_unslash($_GET)
);

$is_filtered = andam_home_has_filters($filters);

$ages = andam_home_terms('age');
$meals = andam_home_terms('meal');
$textures = andam_home_terms('texture');
$ingredients = andam_home_ingredients();

$archive_url = get_post_type_archive_link('recipe') ?: '#';
?>

<section class="ad-hero">
    <h1>Ăn dặm dễ dàng hơn cùng ba mẹ</h1>
    <p>
        Khám phá các Công thức ăn dặm theo tháng tuổi,
        nguyên liệu, bữa ăn và kết cấu phù hợp với bé.
    </p>
</section>

<section
    class="ad-section ad-home-recipes"
    id="cong-thuc-goi-y"
>
    <div class="ad-section-heading">
        <h2>Gợi ý Công thức ăn dặm</h2>
    </div>

    <button
        type="button"
        class="ad-home-change-filters"
        id="ad-home-change-filters"
        aria-expanded="<?php echo $is_filtered ? 'false' : 'true'; ?>"
        aria-controls="ad-home-filter-form"
        <?php if (!$is_filtered) echo 'hidden'; ?>
    >
        Thay đổi bộ lọc
    </button>

    <form
        id="ad-home-filter-form"
        class="ad-home-filter-form"
        method="get"
        action="<?php echo esc_url(home_url('/')); ?>"
        <?php if ($is_filtered) echo 'hidden'; ?>
    >
        <div class="ad-home-filter-grid">

            <label class="ad-home-filter-field">
                <span>Tháng tuổi</span>
                <select name="ad_age">
                    <option value="">Tất cả tháng tuổi</option>

                    <?php foreach ($ages as $term) : ?>
                        <option
                            value="<?php echo esc_attr($term->term_id); ?>"
                            <?php selected(
                                $filters['age'],
                                $term->term_id
                            ); ?>
                        >
                            <?php echo esc_html($term->name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="ad-home-filter-field">
                <span>Bữa ăn</span>
                <select name="ad_meal">
                    <option value="">Tất cả bữa ăn</option>

                    <?php foreach ($meals as $term) : ?>
                        <option
                            value="<?php echo esc_attr($term->term_id); ?>"
                            <?php selected(
                                $filters['meal'],
                                $term->term_id
                            ); ?>
                        >
                            <?php echo esc_html($term->name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="ad-home-filter-field">
                <span>Kết cấu</span>
                <select name="ad_texture">
                    <option value="">Tất cả kết cấu</option>

                    <?php foreach ($textures as $term) : ?>
                        <option
                            value="<?php echo esc_attr($term->term_id); ?>"
                            <?php selected(
                                $filters['texture'],
                                $term->term_id
                            ); ?>
                        >
                            <?php echo esc_html($term->name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <fieldset class="ad-home-ingredients">
            <legend>Nguyên liệu</legend>

            <div class="ad-home-ingredient-list">
                <?php foreach ($ingredients as $ingredient) : ?>
                    <label>
                        <input
                            type="checkbox"
                            name="ad_ingredients[]"
                            value="<?php echo esc_attr(
                                $ingredient->ID
                            ); ?>"
                            <?php checked(
                                in_array(
                                    (int) $ingredient->ID,
                                    $filters['ingredients'],
                                    true
                                )
                            ); ?>
                        >
                        <span>
                            <?php echo esc_html(
                                $ingredient->post_title
                            ); ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="ad-home-filter-actions">
            <button
                type="button"
                id="ad-home-reset"
                class="ad-home-reset"
            >
                Xóa bộ lọc
            </button>

            <button
                type="submit"
                class="ad-home-apply"
            >
                Xem Công thức
            </button>
        </div>
    </form>

    <div
        id="ad-home-results"
        aria-live="polite"
        aria-busy="false"
    >
        <?php andam_home_render_results($filters); ?>
    </div>

    <div class="ad-home-more">
        <a
            id="ad-home-more-link"
            href="<?php echo esc_url($archive_url); ?>"
        >
            Khám phá thêm Công thức
        </a>
    </div>
</section>

<?php
// Khu vực Kiến thức tạm giữ để kiểm tra nội dung thật.
if (post_type_exists('knowledge')) :
    $knowledge = new WP_Query([
        'post_type' => 'knowledge',
        'post_status' => 'publish',
        'posts_per_page' => 3,
        'no_found_rows' => true,
    ]);
    ?>

    <section class="ad-section">
        <div class="ad-section-heading">
            <h2>Kiến thức ăn dặm</h2>
        </div>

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
