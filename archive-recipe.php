<?php
/** Recipe archive — Bài 04.3A. Server-rendered filters + pagination. */
defined('ABSPATH') || exit;
get_header();
$filters = andam_recipe_archive_parse_filters(wp_unslash($_GET));
$archive_url = get_post_type_archive_link('recipe') ?: home_url('/');
$age_terms = andam_recipe_archive_terms('age');
$meal_terms = andam_recipe_archive_terms('meal');
$texture_terms = andam_recipe_archive_terms('texture');
$ingredient_groups = andam_recipe_archive_ingredient_groups();
$selected_ingredients = $filters['ingredients'];
?>
<section class="ad-recipe-archive" aria-labelledby="ad-recipe-heading">
    <header class="ad-recipe-archive-intro">
        <h1 id="ad-recipe-heading">CÔNG THỨC ĂN DẶM</h1>
        <p>Khám phá công thức theo tháng tuổi, bữa ăn, kết cấu và nguyên liệu phù hợp với bé.</p>
    </header>

    <form class="ad-recipe-filters" method="get" action="<?php echo esc_url($archive_url); ?>" id="ad-recipe-filter-form">
        <div class="ad-recipe-filters-row">
            <?php foreach ([
                ['age', 'ad_age', 'Tháng tuổi', $age_terms],
                ['meal', 'ad_meal', 'Bữa ăn', $meal_terms],
                ['texture', 'ad_texture', 'Kết cấu', $texture_terms],
            ] as $filter) : ?>
                <label class="ad-recipe-select-field">
                    <span><?php echo esc_html($filter[2]); ?></span>
                    <select name="<?php echo esc_attr($filter[1]); ?>">
                        <option value="">Tất cả</option>
                        <?php foreach ($filter[3] as $term) : ?>
                            <option value="<?php echo esc_attr((string) $term->term_id); ?>"
                                <?php selected((int) $filters[$filter[0]], (int) $term->term_id); ?>>
                                <?php echo esc_html($term->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endforeach; ?>
        </div>
        <details class="ad-recipe-ingredients-panel" <?php echo $selected_ingredients ? 'open' : ''; ?>>
            <summary>Nguyên liệu<?php echo $selected_ingredients ? ' (' . esc_html((string) count($selected_ingredients)) . ' đã chọn)' : ''; ?></summary>
            <div class="ad-recipe-ingredient-groups">
                <?php foreach ($ingredient_groups as $label => $ingredients) : ?>
                    <fieldset>
                        <legend><?php echo esc_html($label); ?></legend>
                        <div class="ad-recipe-ingredient-options">
                            <?php foreach ($ingredients as $ingredient) : ?>
                                <label class="ad-recipe-ingredient-option">
                                    <input type="checkbox" name="ad_ingredients[]"
                                        value="<?php echo esc_attr((string) $ingredient->ID); ?>"
                                        <?php checked(in_array((int) $ingredient->ID, $selected_ingredients, true)); ?>>
                                    <span><?php echo esc_html($ingredient->post_title); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endforeach; ?>
            </div>
        </details>
        <div class="ad-recipe-filter-actions">
            <a class="ad-recipe-reset" href="<?php echo esc_url($archive_url); ?>">Xóa bộ lọc</a>
            <button type="submit" class="ad-recipe-submit">Xem công thức</button>
        </div>
    </form>

    <div class="ad-recipe-results-header">
        <h2>Kết quả công thức</h2>
        <p><?php global $wp_query; echo esc_html(number_format_i18n((int) $wp_query->found_posts)); ?> công thức</p>
    </div>

    <?php if (have_posts()) : ?>
        <div class="ad-recipe-results-grid">
            <?php while (have_posts()) : the_post(); ?>
                <?php andam_theme_render_card(get_the_ID()); ?>
            <?php endwhile; ?>
        </div>
        <nav class="ad-recipe-pagination" aria-label="Phân trang công thức">
            <?php echo paginate_links([
                'total' => max(1, (int) $wp_query->max_num_pages),
                'current' => max(1, (int) get_query_var('paged')),
                'prev_text' => '← Trước',
                'next_text' => 'Tiếp →',
                'add_args' => andam_recipe_archive_query_args_for_links($filters),
            ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </nav>
    <?php else : ?>
        <div class="ad-empty" role="status">Không tìm thấy Công thức phù hợp. Ba mẹ hãy thử bỏ bớt tiêu chí.</div>
    <?php endif; ?>
</section>
<?php get_footer(); ?>
