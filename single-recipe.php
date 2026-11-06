<?php
/**
 * Bài 04.4A — Chi tiết Công thức.
 * Dữ liệu động: taxonomy, post_content, quan hệ Nguyên liệu/Dụng cụ, related.
 */
defined('ABSPATH') || exit;
get_header();

while (have_posts()) :
    the_post();
    $recipe_id = get_the_ID();
    $ingredients = function_exists('andam_detail_ingredients') ? andam_detail_ingredients($recipe_id) : [];
    $equipment = function_exists('andam_detail_equipment') ? andam_detail_equipment($recipe_id) : [];
    $related = function_exists('andam_detail_related') ? andam_detail_related($recipe_id) : [];
    ?>
    <article <?php post_class('ad-detail'); ?> id="post-<?php the_ID(); ?>">
        <header class="ad-detail-heading">
            <h1><?php the_title(); ?></h1>
            <?php if (has_excerpt()) : ?>
                <p class="ad-detail-lead"><?php echo esc_html(get_the_excerpt()); ?></p>
            <?php endif; ?>
        </header>

        <?php if (has_post_thumbnail()) : ?>
            <figure class="ad-detail-hero">
                <?php the_post_thumbnail('large', [
                    'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async',
                    'sizes' => '(max-width: 760px) 100vw, 720px',
                ]); ?>
                <?php if (get_the_post_thumbnail_caption()) : ?>
                    <figcaption><?php echo esc_html(get_the_post_thumbnail_caption()); ?></figcaption>
                <?php endif; ?>
            </figure>
        <?php endif; ?>

        <div class="ad-detail-meta" aria-label="Thông tin Công thức">
            <?php
            $metadata = [
                'age' => ['age' => 'recipe_meta_age', 'label' => 'Tháng tuổi', 'fallback' => '▦'],
                'meal' => ['age' => 'recipe_meta_meal', 'label' => 'Bữa ăn', 'fallback' => '◷'],
                'texture' => ['age' => 'recipe_meta_texture', 'label' => 'Kết cấu', 'fallback' => '≋'],
            ];
            foreach ($metadata as $kind => $options) :
                $terms = andam_detail_terms($recipe_id, $kind);
                if (!$terms) continue;
                $names = array_map(static function ($term) { return $term->name; }, $terms);
                ?>
                <div class="ad-detail-meta-row">
                    <?php echo andam_detail_meta_icon($options['age'], $options['fallback']); ?>
                    <div>
                        <span class="ad-detail-meta-label"><?php echo esc_html($options['label']); ?></span>
                        <span><?php echo esc_html(implode(', ', $names)); ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="ad-detail-columns">
            <div class="ad-detail-primary">
                <?php if ($ingredients) : ?>
                    <section class="ad-detail-section" aria-labelledby="ad-detail-ingredient-heading">
                        <h2 id="ad-detail-ingredient-heading">Nguyên liệu</h2>
                        <ul class="ad-detail-object-list">
                            <?php foreach ($ingredients as $item) : ?>
                                <li>
                                    <?php echo andam_detail_icon($item->ID); ?>
                                    <a href="<?php echo esc_url(get_permalink($item->ID)); ?>">
                                        <?php echo esc_html($item->post_title); ?>
                                    </a>
                                    <?php if (!empty($item->knowledge_id) && get_post_type($item->knowledge_id) === 'knowledge' && get_post_status($item->knowledge_id) === 'publish') : ?>
                                        <a class="ad-detail-help-link" href="<?php echo esc_url(get_permalink($item->knowledge_id)); ?>">Kiến thức liên quan</a>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <p class="ad-detail-small-note">Định lượng chi tiết sẽ được nối với trường dữ liệu Admin ở bài tiếp theo.</p>
                    </section>
                <?php endif; ?>

                <?php if (trim(get_the_content()) !== '') : ?>
                    <section class="ad-detail-section ad-detail-post-content" aria-labelledby="ad-detail-steps-heading">
                        <h2 id="ad-detail-steps-heading">Hướng dẫn chế biến</h2>
                        <div class="ad-detail-richtext"><?php the_content(); ?></div>
                        <?php wp_link_pages(); ?>
                    </section>
                <?php endif; ?>

                <p class="ad-detail-disclaimer">Công thức chỉ mang tính tham khảo. Ba mẹ hãy điều chỉnh nguyên liệu, kết cấu và lượng ăn theo độ tuổi, khả năng ăn uống và nhu cầu của bé.</p>
            </div>

            <?php if ($equipment) : ?>
                <aside class="ad-detail-aside" aria-label="Dụng cụ chế biến">
                    <section class="ad-detail-section" id="dung-cu-tham-khao">
                        <h2>Dụng cụ chế biến tham khảo</h2>
                        <ul class="ad-detail-object-list">
                            <?php foreach ($equipment as $item) : ?>
                                <li>
                                    <?php echo andam_detail_icon($item->ID); ?>
                                    <a href="<?php echo esc_url(get_permalink($item->ID)); ?>"><?php echo esc_html($item->post_title); ?></a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                </aside>
            <?php endif; ?>
        </div>

        <?php if ($related) : ?>
            <section class="ad-detail-section ad-detail-related" aria-labelledby="ad-detail-related-heading">
                <h2 id="ad-detail-related-heading">Công thức liên quan</h2>
                <div class="ad-detail-related-grid">
                    <?php foreach ($related as $id) : ?>
                        <article class="ad-detail-related-item">
                            <a href="<?php echo esc_url(get_permalink($id)); ?>">
                                <?php if (has_post_thumbnail($id)) : ?>
                                    <?php echo get_the_post_thumbnail($id, 'medium', ['loading' => 'lazy', 'decoding' => 'async']); ?>
                                <?php else : ?>
                                    <span class="ad-detail-related-placeholder">Chưa có ảnh</span>
                                <?php endif; ?>
                                <h3><?php echo esc_html(get_the_title($id)); ?></h3>
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </article>
<?php endwhile; ?>
<?php get_footer(); ?>
