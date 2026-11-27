<?php
/** Bài 04.3B — Bộ lọc chi tiết theo thiết kế Mobile. */
defined('ABSPATH') || exit;
get_header();
$filters = andam_recipe_archive_parse_filters(wp_unslash($_GET));
$archive_url = get_post_type_archive_link('recipe') ?: home_url('/');
$ages = andam_age_filter_groups('recipe');
$meals = andam_recipe_archive_terms('meal');
$textures = andam_recipe_archive_terms('texture');
$groups = andam_recipe_archive_ingredient_groups();
global $wp_query;
?>
<section class="ad-ra" id="ad-recipe-archive">
    <form id="ad-ra-form" action="<?php echo esc_url($archive_url); ?>" method="get" autocomplete="off">
        <fieldset class="ad-ra-age">
            <legend class="screen-reader-text">Tháng tuổi</legend>
            <div class="ad-ra-age-track">
                <?php foreach ($ages as $group) : ?>
                    <label class="ad-ra-age-option">
                        <input type="checkbox" name="ad_age" value="<?php echo esc_attr($group['key']); ?>" data-legacy-term-ids="<?php echo esc_attr(andam_age_filter_legacy_ids($group)); ?>" <?php checked($filters['age'], $group['key']); ?>>
                        <span><?php $icon = andam_recipe_archive_icon('term', $group['icon_term_id']); echo $icon ?: '<span class="ad-ra-age-calendar" aria-hidden="true">▦</span>'; ?><?php echo esc_html($group['label']); ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <div class="ad-ra-primary-filters">
            <div class="ad-ra-dropdown" data-filter-panel="meal">
                <button class="ad-ra-dropdown-trigger" type="button" aria-expanded="false" aria-controls="ad-ra-panel-meal">
                    <span>Bữa ăn</span><span class="ad-ra-trigger-count" hidden></span><span class="ad-ra-chevron" aria-hidden="true">⌄</span>
                </button>
                <div class="ad-ra-dropdown-panel" id="ad-ra-panel-meal" hidden>
                    <div class="ad-ra-panel-heading"><strong>Bữa ăn</strong><div><button type="button" class="ad-ra-panel-cancel">Hủy</button><button type="button" class="ad-ra-panel-done">Xong</button></div></div>
                    <div class="ad-ra-option-grid ad-ra-meal-options">
                        <?php foreach ($meals as $term) : ?>
                            <label class="ad-ra-checkbox-option"><input type="checkbox" name="ad_meal[]" value="<?php echo esc_attr((string) $term->term_id); ?>" <?php checked(in_array((int) $term->term_id, $filters['meal'], true)); ?>><span class="ad-ra-checkbox" aria-hidden="true"></span><?php echo andam_recipe_archive_icon('term', $term->term_id); ?><span><?php echo esc_html($term->name); ?></span></label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="ad-ra-dropdown" data-filter-panel="texture">
                <button class="ad-ra-dropdown-trigger" type="button" aria-expanded="false" aria-controls="ad-ra-panel-texture">
                    <span>Kết cấu món ăn</span><span class="ad-ra-trigger-count" hidden></span><span class="ad-ra-chevron" aria-hidden="true">⌄</span>
                </button>
                <div class="ad-ra-dropdown-panel" id="ad-ra-panel-texture" hidden>
                    <div class="ad-ra-panel-heading"><strong>Kết cấu món ăn</strong><div><button type="button" class="ad-ra-panel-cancel">Hủy</button><button type="button" class="ad-ra-panel-done">Xong</button></div></div>
                    <div class="ad-ra-option-grid ad-ra-texture-options">
                        <?php foreach ($textures as $term) : ?>
                            <label class="ad-ra-checkbox-option"><input type="checkbox" name="ad_texture[]" value="<?php echo esc_attr((string) $term->term_id); ?>" <?php checked(in_array((int) $term->term_id, $filters['texture'], true)); ?>><span class="ad-ra-checkbox" aria-hidden="true"></span><?php echo andam_recipe_archive_icon('term', $term->term_id); ?><span><?php echo esc_html($term->name); ?></span></label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="ad-ra-ingredient-groups">
            <?php foreach ($groups as $name => $items) :
                $panel_id = 'ad-ra-ingredient-' . md5($name);
                $selected_count = 0;
                foreach ($items as $item) if (in_array((int) $item->ID, $filters['ingredients'], true)) $selected_count++;
                ?>
                <div class="ad-ra-dropdown ad-ra-ingredient-dropdown" data-filter-panel="ingredients">
                    <button class="ad-ra-dropdown-trigger" type="button" aria-expanded="false" aria-controls="<?php echo esc_attr($panel_id); ?>">
                        <span><?php echo esc_html($name); ?></span><span class="ad-ra-trigger-count" data-count-for="ingredients" <?php if (!$selected_count) echo 'hidden'; ?>><?php echo esc_html((string) $selected_count); ?></span><span class="ad-ra-chevron" aria-hidden="true">⌄</span>
                    </button>
                    <div class="ad-ra-dropdown-panel" id="<?php echo esc_attr($panel_id); ?>" hidden>
                        <div class="ad-ra-panel-heading"><strong><?php echo esc_html($name); ?></strong><div><button type="button" class="ad-ra-panel-cancel">Hủy</button><button type="button" class="ad-ra-panel-done">Xong</button></div></div>
                        <div class="ad-ra-option-grid ad-ra-ingredient-options">
                            <?php foreach ($items as $item) : ?>
                                <label class="ad-ra-checkbox-option"><input type="checkbox" name="ad_ingredients[]" value="<?php echo esc_attr((string) $item->ID); ?>" <?php checked(in_array((int) $item->ID, $filters['ingredients'], true)); ?>><span class="ad-ra-checkbox" aria-hidden="true"></span><?php echo andam_recipe_archive_icon('post', $item->ID); ?><span><?php echo esc_html($item->post_title); ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="ad-ra-form-utility"><a href="<?php echo esc_url($archive_url); ?>" class="ad-ra-clear-all">Xóa toàn bộ bộ lọc</a><noscript><button type="submit">Áp dụng bộ lọc</button></noscript></div>
    </form>
    <div id="ad-ra-results" aria-live="polite" aria-busy="false">
        <?php andam_recipe_archive_render_results($wp_query, $filters, $archive_url, max(1, (int) get_query_var('paged'))); ?>
    </div>
</section>
<?php get_footer(); ?>
