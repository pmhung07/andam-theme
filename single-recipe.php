<?php
/** 04.4B: Chi tiết Công thức — Mobile-first, hai cột trên Desktop. */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
    the_post();
    $recipe_id = get_the_ID();
    $ingredients = andam_detail_ingredients_complete($recipe_id);
    $manual_knowledge_ids = [];
    foreach ($ingredients as $item) {
        if (!empty($item->knowledge_id)) $manual_knowledge_ids[] = (int) $item->knowledge_id;
    }
    $related_knowledge_ids = andam_related_knowledge_for_recipe($recipe_id, $manual_knowledge_ids);
    $suggested_filters = andam_detail_auto_filters($recipe_id);
    $video_url = function_exists('andam_detail_video_url') ? andam_detail_video_url($recipe_id) : '';
    $video_embed = $video_url ? andam_detail_video_embed($video_url) : ['kind'=>'','src'=>'','original'=>''];
    $meta = [
        'age' => ['icon' => 'recipe_meta_age', 'fallback' => '▦', 'label' => 'Tháng tuổi'],
        'meal' => ['icon' => 'recipe_meta_meal', 'fallback' => '◷', 'label' => 'Bữa ăn'],
        'texture' => ['icon' => 'recipe_meta_texture', 'fallback' => '≋', 'label' => 'Kết cấu'],
    ];
    ?>
    <article <?php post_class('ad-detail ad-detail-v2'); ?> id="post-<?php the_ID(); ?>">
        <div class="ad-detail-layout">
            <div class="ad-detail-main">
                <header class="ad-detail-heading">
                    <h1><?php the_title(); ?></h1>
                    <div class="ad-detail-actions" aria-label="Lưu và chia sẻ Công thức">
                        <button type="button" class="ad-detail-action-icon" data-andam-bookmark
                            data-post-id="<?php echo esc_attr($recipe_id); ?>"
                            aria-pressed="<?php echo function_exists('andam_bookmark_is_saved') && is_user_logged_in() && andam_bookmark_is_saved(get_current_user_id(), $recipe_id) ? 'true' : 'false'; ?>"
                            aria-label="Lưu Công thức yêu thích" title="Lưu Công thức">
                            <?php echo andam_action_icon('bookmark'); ?>
                        </button>
                        <button type="button" class="ad-detail-action-icon" data-ad-share
                            data-ad-share-url="<?php echo esc_url(get_permalink($recipe_id)); ?>"
                            data-ad-share-title="<?php echo esc_attr(get_the_title($recipe_id)); ?>"
                            aria-label="Chia sẻ Công thức" title="Chia sẻ Công thức">
                            <?php echo andam_action_icon('share'); ?>
                        </button>
                    </div>
                    <?php if (has_excerpt()) : ?>
                        <p class="ad-detail-lead"><?php echo esc_html(get_the_excerpt()); ?></p>
                    <?php endif; ?>
                </header>

                <?php if ($ingredients) : ?>
                    <section class="ad-detail-section ad-detail-ingredients" aria-labelledby="ad-ingredient-heading">
                        <h2 id="ad-ingredient-heading">Nguyên liệu cần chuẩn bị</h2>
                        <p class="ad-detail-section-intro">Đây là định lượng tham khảo, ba mẹ điều chỉnh linh hoạt theo nhu cầu và khả năng ăn thực tế của bé.</p>
                        <ul class="ad-detail-ingredient-list">
                            <?php foreach ($ingredients as $item) :
                                $knowledge = andam_detail_knowledge_post($item->knowledge_id);
                                $icon = andam_detail_icon($item->ID);
                                ?>
                                <li class="ad-detail-ingredient-row">
                                    <span class="ad-detail-ingredient-icon" aria-hidden="true"><?php echo $icon ?: '•'; ?></span>
                                    <div class="ad-detail-ingredient-copy">
                                        <button type="button" class="ad-detail-ingredient-name ad-ip-direct-trigger" data-ad-ingredient-preview="<?php echo esc_attr((string) $item->ID); ?>" aria-label="Xem nhanh <?php echo esc_attr($item->post_title); ?>"><?php echo esc_html($item->post_title); ?></button>
                                        <?php if (!empty($item->note)) : ?>
                                            <span class="ad-detail-ingredient-note"><?php echo esc_html($item->note); ?></span>
                                        <?php endif; ?>
                                        <?php if ($knowledge) : ?>
                                            <a class="ad-detail-ingredient-knowledge" href="<?php echo esc_url(get_permalink($knowledge->ID)); ?>"><?php echo esc_html(get_the_title($knowledge->ID)); ?></a>
                                        <?php endif; ?>
                                    </div>
                                    <span class="ad-detail-ingredient-quantity"><?php echo esc_html($item->andam_quantity); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                <?php endif; ?>

                <?php if (trim(get_the_content()) !== '') : ?>
                    <section class="ad-detail-section ad-detail-steps" aria-label="Nội dung hướng dẫn cách làm">
                        <div class="ad-detail-richtext"><?php the_content(); ?></div>
                        <?php wp_link_pages(); ?>
                    </section>
                <?php endif; ?>

                <section class="ad-detail-section ad-detail-related" id="ad-detail-suggestions" aria-labelledby="ad-related-heading">
                    <?php andam_detail_render_suggestions($recipe_id, $suggested_filters, false); ?>
                </section>
                <?php if ($related_knowledge_ids) : ?>
                    <section class="ad-detail-section ad-detail-cross-knowledge" aria-labelledby="ad-detail-cross-knowledge-title">
                        <div class="ad-related-section-label" id="ad-detail-cross-knowledge-title">Kiến thức liên quan</div>
                        <div class="ad-knowledge-list">
                            <?php foreach ($related_knowledge_ids as $related_knowledge_id) :
                                andam_knowledge_render_card($related_knowledge_id, false);
                            endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            </div>

            <aside class="ad-detail-sidebar" aria-label="Hình ảnh, thông tin và sản phẩm tham khảo">
                <div class="ad-detail-visual">
                    <?php if (has_post_thumbnail()) : ?>
                        <figure class="ad-detail-hero">
                            <?php the_post_thumbnail('medium_large', [
                                'loading' => 'eager', 'fetchpriority' => 'high',
                                'decoding' => 'async',
                                'sizes' => '(max-width: 767px) 30vw, (max-width: 1200px) 30vw, 330px',
                            ]); ?>
                            <?php if ($video_url) : ?>
                                <button type="button" class="ad-detail-play" data-ad-video-open
                                    aria-label="Xem video hướng dẫn Công thức">
                                    <svg class="ad-detail-play-triangle" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7 4.5L20 12 7 19.5Z" fill="currentColor"/></svg>
                                </button>
                            <?php endif; ?>
                        </figure>
                    <?php endif; ?>
                    <div class="ad-detail-meta" aria-label="Thông tin Công thức">
                        <?php foreach ($meta as $kind => $data) :
                            $terms = andam_detail_terms($recipe_id, $kind);
                            if (!$terms) continue;
                            $labels = $kind === 'age' ? andam_age_display_labels($terms) : array_map(static function ($term) { return $term->name; }, $terms);
                            ?>
                            <div class="ad-detail-meta-row">
                                <?php echo andam_detail_meta_icon($data['icon'], $data['fallback']); ?>
                                <span class="ad-detail-meta-text"><?php echo esc_html(implode(', ', $labels)); ?></span>
                            </div>
                        <?php endforeach; ?>

                    </div>
                </div>

                <?php $recipe_products = function_exists('andam_detail_recipe_affiliate_products') ? andam_detail_recipe_affiliate_products($recipe_id) : []; ?>
                <?php if ($recipe_products) : ?>
                    <section class="ad-detail-section ad-detail-equipment" id="san-pham-tham-khao" aria-labelledby="ad-equipment-heading">
                        <div class="ad-related-section-label" id="ad-equipment-heading">Sản phẩm tham khảo</div>
                        <p class="ad-detail-suggest-caption">Để thuận tiện cho quá trình chuẩn bị, ba mẹ có thể tham khảo qua một vài nguyên liệu và dụng cụ thường dùng cho món ăn này bên dưới.</p>
                        <div class="ad-detail-equipment-track">
                            <?php foreach ($recipe_products as $product) : ?>
                                <article class="ad-detail-equipment-card">
                                    <a class="ad-detail-equipment-thumb" href="<?php echo esc_url($product['url']); ?>" target="_blank" rel="sponsored noopener noreferrer" aria-label="<?php echo esc_attr($product['title']); ?>">
                                        <?php if (has_post_thumbnail($product['id'])) : ?>
                                            <?php echo get_the_post_thumbnail($product['id'], 'medium', ['class' => 'ad-detail-equipment-image', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '']); ?>
                                        <?php else : ?>
                                            <span class="ad-detail-image-placeholder" aria-hidden="true">↗</span>
                                        <?php endif; ?>
                                    </a>
                                    <a class="ad-detail-equipment-name" href="<?php echo esc_url($product['url']); ?>" target="_blank" rel="sponsored noopener noreferrer"><?php echo esc_html($product['title']); ?></a>
                                    <a class="ad-detail-product-link ad-detail-equipment-product" href="<?php echo esc_url($product['url']); ?>" target="_blank" rel="sponsored noopener noreferrer" aria-label="Tham khảo <?php echo esc_attr($product['title']); ?>">
                                        <?php $product_icon = andam_detail_product_icon(); ?>
                                        <?php if ($product_icon) : ?><span class="ad-detail-product-icon-wrap" aria-hidden="true"><?php echo $product_icon; ?></span><?php endif; ?>
                                        <span class="ad-detail-product-text">Tham khảo<span>sản phẩm</span></span>
                                    </a>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            </aside>
        </div>
    </article>
    <?php if ($video_url) : ?>
        <div class="ad-detail-video-modal" data-ad-video-modal hidden role="dialog" aria-modal="true" aria-label="Video Công thức">
            <div class="ad-detail-video-backdrop" data-ad-video-close></div>
            <div class="ad-detail-video-panel" role="document">
                <button type="button" class="ad-detail-video-close" data-ad-video-close aria-label="Đóng video">×</button>
                <?php if ($video_embed['src']) : ?>
                    <iframe class="ad-detail-video-iframe" data-ad-video-iframe
                        data-ad-video-src="<?php echo esc_url($video_embed['src']); ?>"
                        title="Video hướng dẫn Công thức" loading="lazy"
                        allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
                <?php endif; ?>
                <p class="ad-detail-video-external"><a href="<?php echo esc_url($video_url); ?>" target="_blank" rel="noopener noreferrer">Xem video tại nền tảng gốc</a></p>
            </div>
        </div>
    <?php endif; ?>
    <div class="ad-detail-toast" role="status" aria-live="polite" hidden></div>
<?php endwhile; ?>
<?php get_footer(); ?>
