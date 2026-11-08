<?php
/** ĂN DẶM — Bài 04.7B: Thực đơn chi tiết. */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) : the_post();
    $plan_id = get_the_ID();
    $days = andam_meal_detail_days($plan_id);
    $ages = function_exists('andam_meal_archive_post_ages') ? andam_meal_archive_post_ages($plan_id) : [];
    $selected = isset($_GET['ad_day']) && is_scalar($_GET['ad_day']) ? absint($_GET['ad_day']) : 0;
    $available = array_map(static function($day) { return (int)$day['day_number']; }, $days);
    if (!in_array($selected, $available, true)) $selected = $available[0] ?? 0;
    ?>
    <article class="ad-meal-detail" id="meal-plan-<?php echo esc_attr((string)$plan_id); ?>">
        <header class="ad-meal-detail-heading">
            <h1><?php the_title(); ?></h1>
            <div class="ad-meal-detail-meta">
                <span><?php echo andam_meal_detail_icon('duration','calendar'); ?><?php echo esc_html(sprintf('Thực đơn %d ngày', count($days))); ?></span>
                <?php if ($ages) : ?><span><?php echo function_exists('andam_ui_icon') ? andam_ui_icon('calendar') : '▦'; ?><?php echo esc_html('Dành cho bé ' . implode(', ', array_map(static function($t){ return $t->name; }, $ages))); ?></span><?php endif; ?>
            </div>
            <div class="ad-meal-detail-actions" aria-label="Tương tác Thực đơn">
                <button type="button" class="ad-meal-bookmark" data-andam-meal-bookmark
                    data-post-id="<?php echo esc_attr((string) $plan_id); ?>"
                    aria-label="Lưu hoặc bỏ lưu Thực đơn"
                    aria-pressed="<?php echo is_user_logged_in() && function_exists('andam_bookmark_is_saved') && andam_bookmark_is_saved(get_current_user_id(), $plan_id) ? 'true' : 'false'; ?>">
                    <svg viewBox="0 0 24 24" width="27" height="27" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 3h14v18l-7-5-7 5z"/></svg>
                </button>
                <button type="button" class="ad-meal-share" data-andam-meal-share
                    data-url="<?php echo esc_url(get_permalink($plan_id)); ?>"
                    data-title="<?php echo esc_attr(get_the_title($plan_id)); ?>"
                    aria-label="Chia sẻ Thực đơn">
                    <svg viewBox="0 0 24 24" width="27" height="27" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M15 8l5-4v10l-5-4M4 12h10M14 12l-4 4m4-4-4-4"/></svg>
                </button>
            </div>
        </header>
        <div class="ad-meal-toast" role="status" aria-live="polite" hidden></div>

        <?php $description = get_the_excerpt(); if ($description !== '') : ?>
            <p class="ad-meal-detail-description"><?php echo esc_html($description); ?></p>
        <?php endif; ?>

        <?php if ($days) : ?>
            <nav class="ad-meal-detail-days" aria-label="Chọn ngày trong Thực đơn" role="tablist">
                <?php foreach ($days as $day) : $day_number=(int)$day['day_number']; ?>
                    <button type="button" class="ad-meal-detail-day" role="tab"
                        id="ad-meal-day-tab-<?php echo esc_attr((string)$day_number); ?>"
                        data-day="<?php echo esc_attr((string)$day_number); ?>"
                        aria-controls="ad-meal-day-panel-<?php echo esc_attr((string)$day_number); ?>"
                        aria-selected="<?php echo $day_number === $selected ? 'true' : 'false'; ?>"
                        tabindex="<?php echo $day_number === $selected ? '0' : '-1'; ?>">
                        <?php echo esc_html((string)$day_number); ?>
                    </button>
                <?php endforeach; ?>
            </nav>
            <div class="ad-meal-detail-panels">
                <?php foreach ($days as $day) : $day_number = (int)$day['day_number']; ?>
                    <section class="ad-meal-detail-panel" role="tabpanel"
                        id="ad-meal-day-panel-<?php echo esc_attr((string)$day_number); ?>"
                        aria-labelledby="ad-meal-day-tab-<?php echo esc_attr((string)$day_number); ?>"
                        <?php if ($day_number !== $selected) echo 'hidden'; ?>>
                        <?php if ($day['slots']) : ?>
                            <?php foreach ($day['slots'] as $index => $slot) : ?>
                                <section class="ad-meal-detail-slot">
                                    <h2><span class="ad-meal-detail-slot-icon"><?php echo andam_meal_detail_icon('slot','utensils'); ?></span><?php echo esc_html($slot['label'] !== '' ? $slot['label'] : 'Bữa ' . ($index + 1)); ?> · Ngày <?php echo esc_html((string)$day_number); ?></h2>
                                    <?php if (!$slot['items']) : ?><p>Chưa có món ăn trong bữa này.</p><?php endif; ?>
                                    <?php foreach ($slot['items'] as $item) :
                                        $post = andam_meal_detail_item_object($item);
                                        $type = (string)($item['object_type'] ?? '');
                                        $title = trim((string)($item['display_name'] ?? ''));
                                        if ($title === '' && $post) $title = get_the_title($post);
                                        if ($title === '') continue;
                                        $knowledge_id = absint($item['knowledge_id'] ?? 0);
                                        $knowledge = $knowledge_id && get_post_type($knowledge_id) === 'knowledge' && get_post_status($knowledge_id) === 'publish' ? get_post($knowledge_id) : null;
                                        $affiliate = andam_meal_detail_item_affiliate($item, $post);
                                        ?>
                                        <div class="ad-meal-detail-item">
                                            <div class="ad-meal-detail-item-image"><?php echo andam_meal_detail_item_image($item, $post); ?></div>
                                            <div class="ad-meal-detail-item-copy">
                                                <h3><?php if ($post && $type === 'recipe') : ?><a href="<?php echo esc_url(get_permalink($post)); ?>"><?php echo esc_html($title); ?></a><?php else : ?><?php echo esc_html($title); ?><?php endif; ?></h3>
                                                <?php if (trim((string) ($item['note'] ?? '')) !== '') : ?>
                                                    <p class="ad-meal-detail-note"><?php echo esc_html($item['note']); ?></p>
                                                <?php endif; ?>
                                                <?php if ($post && $type === 'recipe') : ?><a class="ad-meal-detail-text-link" href="<?php echo esc_url(get_permalink($post)); ?>">Xem công thức</a><?php endif; ?>
                                                <?php if ($knowledge) : ?><a class="ad-meal-detail-text-link" href="<?php echo esc_url(get_permalink($knowledge)); ?>"><?php echo esc_html(get_the_title($knowledge)); ?></a><?php endif; ?>
                                                <?php if ($affiliate) : ?>
                                                    <div class="ad-meal-detail-affiliate">
                                                        <?php if (has_post_thumbnail($affiliate['id'])) echo get_the_post_thumbnail($affiliate['id'], 'thumbnail', ['loading'=>'lazy','alt'=>'']); ?>
                                                        <div><span><?php echo esc_html(get_the_title($affiliate['id'])); ?></span>
                                                            <a href="<?php echo esc_url($affiliate['url']); ?>" target="_blank" rel="sponsored nofollow noopener noreferrer">
                                                                <?php if (function_exists('andam_detail_product_icon')) echo andam_detail_product_icon(); ?>
                                                                <span class="ad-meal-affiliate-button-label">Tham khảo sản phẩm</span>
                                                            </a>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </section>
                            <?php endforeach; ?>
                        <?php else : ?><p>Chưa có bữa ăn cho ngày này.</p><?php endif; ?>

                        <?php $knowledge_ids = andam_meal_detail_knowledge_for_day($day); ?>
                        <?php if ($knowledge_ids) : ?>
                            <section class="ad-meal-detail-related" aria-label="Bài viết liên quan">
                                <h2>Bài viết liên quan</h2>
                                <?php foreach (array_slice($knowledge_ids, 0, 6) as $knowledge_id) andam_meal_detail_render_knowledge($knowledge_id); ?>
                                <?php $archive = get_post_type_archive_link('knowledge'); if ($archive) : ?><a class="ad-meal-detail-more" href="<?php echo esc_url($archive); ?>">Khám phá thêm kiến thức</a><?php endif; ?>
                            </section>
                        <?php endif; ?>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <div class="ad-empty">Thực đơn này chưa có Ngày được biên tập.</div>
        <?php endif; ?>
    </article>
<?php endwhile; get_footer(); ?>
