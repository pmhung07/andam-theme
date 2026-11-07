<?php
/** Bài 04.5B — Trang Cá nhân theo giao diện Mobile, giữ nguyên Bookmark backend. */
defined('ABSPATH') || exit;
get_header();

$labels = ['recipe' => 'Công thức', 'meal_plan' => 'Thực đơn', 'knowledge' => 'Kiến thức'];
$slugs = ['recipe' => 'cong-thuc', 'meal_plan' => 'thuc-don', 'knowledge' => 'kien-thuc'];
$tab = isset($_GET['tab']) && is_string($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'cong-thuc';
$type = array_search($tab, $slugs, true);
if ($type === false) $type = 'recipe';

$requested_redirect = isset($_GET['redirect_to']) && is_string($_GET['redirect_to']) ? wp_unslash($_GET['redirect_to']) : '';
$redirect = wp_validate_redirect($requested_redirect, get_permalink());
$bookmark_id = isset($_GET['bookmark_id']) ? absint($_GET['bookmark_id']) : 0;
if ($bookmark_id && in_array(get_post_type($bookmark_id), ['recipe', 'meal_plan', 'knowledge'], true) && get_permalink($bookmark_id) === $redirect) {
    $redirect = add_query_arg('andam_bookmark_after_login', $bookmark_id, $redirect);
}

function andam_personal_045b_initials($name) {
    $words = preg_split('/\s+/u', trim($name));
    $parts = array_values(array_filter((array) $words));
    if (!$parts) return '?';
    $first = mb_substr($parts[0], 0, 1, 'UTF-8');
    $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1, 'UTF-8') : '';
    return mb_strtoupper($first . $last, 'UTF-8');
}

function andam_personal_045b_term_labels($id, $kind) {
    if (!function_exists('andam_detail_terms')) return [];
    $terms = andam_detail_terms($id, $kind);
    return array_map(static function ($term) { return $term->name; }, $terms);
}

function andam_personal_045b_saved_item($post_id, $type) {
    $title = get_the_title($post_id);
    $url = get_permalink($post_id);
    $excerpt = get_the_excerpt($post_id);
    ?>
    <article class="ad-personal-saved-item" data-saved-item>
        <?php if (has_post_thumbnail($post_id)) : ?>
            <a class="ad-personal-saved-image" href="<?php echo esc_url($url); ?>" aria-label="<?php echo esc_attr($title); ?>">
                <?php echo get_the_post_thumbnail($post_id, 'medium', ['loading' => 'lazy', 'decoding' => 'async']); ?>
            </a>
        <?php endif; ?>
        <div class="ad-personal-saved-content">
            <h2><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($title); ?></a></h2>
            <?php if ($type === 'recipe') : ?>
                <div class="ad-personal-recipe-meta">
                    <?php foreach (['age'=>'calendar', 'meal'=>'clock', 'texture'=>'layers'] as $kind=>$icon) :
                        $values = andam_personal_045b_term_labels($post_id, $kind);
                        if (!$values) continue;
                    ?>
                    <p><span class="ad-personal-meta-glyph" aria-hidden="true"><?php echo esc_html(['calendar'=>'▦','clock'=>'◷','layers'=>'≋'][$icon]); ?></span>
                        <?php echo esc_html(implode(', ', $values)); ?></p>
                    <?php endforeach; ?>
                </div>
                <?php if (function_exists('andam_home_card_ingredients')) :
                    $ingredients = andam_home_card_ingredients($post_id);
                    if ($ingredients) : ?>
                    <div class="ad-personal-tags">
                        <?php foreach (array_slice($ingredients, 0, 3) as $ingredient) : ?>
                            <span><?php echo esc_html($ingredient->post_title); ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif;
                endif; ?>
            <?php elseif ($type === 'meal_plan') : ?>
                <div class="ad-personal-tags">
                    <?php
                    foreach (['age_month', 'age_months'] as $taxonomy) {
                        if (!taxonomy_exists($taxonomy) || !is_object_in_taxonomy('meal_plan', $taxonomy)) continue;
                        $terms = get_the_terms($post_id, $taxonomy);
                        if (is_array($terms) && !is_wp_error($terms)) {
                            foreach (array_slice($terms, 0, 3) as $term) echo '<span>' . esc_html($term->name) . '</span>';
                        }
                        break;
                    }
                    ?>
                </div>
            <?php else : ?>
                <?php if ($excerpt) : ?><p class="ad-personal-excerpt"><?php echo esc_html(wp_trim_words($excerpt, 22, '…')); ?></p><?php endif; ?>
                <?php $tags = get_the_terms($post_id, 'post_tag');
                if (is_array($tags) && !is_wp_error($tags)) : ?>
                    <div class="ad-personal-tags">
                        <?php foreach (array_slice($tags, 0, 3) as $tag) : ?><span><?php echo esc_html($tag->name); ?></span><?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <button class="ad-personal-remove" data-andam-remove-bookmark data-post-id="<?php echo esc_attr((string) $post_id); ?>"
            type="button" aria-label="Bỏ lưu <?php echo esc_attr($title); ?>" title="Bỏ lưu">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18l-7-5-7 5z"/></svg>
        </button>
    </article>
    <?php
}
?>
<section class="ad-personal-page">
<?php if (is_user_logged_in()) :
    $user = wp_get_current_user();
    $display = $user->display_name ?: $user->user_login;
    $avatar_data = get_avatar_data($user->ID, ['size'=>56, 'default'=>'404']);
    $has_avatar = !empty($avatar_data['found_avatar']) && !empty($avatar_data['url']);
?>
    <div class="ad-personal-profile">
        <div class="ad-personal-avatar" aria-hidden="true">
            <?php if ($has_avatar) : ?>
                <?php echo get_avatar($user->ID, 56, '', $display); ?>
            <?php else : ?>
                <span><?php echo esc_html(andam_personal_045b_initials($display)); ?></span>
            <?php endif; ?>
        </div>
        <div class="ad-personal-user"><strong><?php echo esc_html($display); ?></strong><span><?php echo esc_html($user->user_email); ?></span></div>
        <a class="ad-personal-logout" href="<?php echo esc_url(wp_logout_url(get_permalink())); ?>">Đăng xuất</a>
    </div>
<?php else : ?>
    <div class="ad-personal-login">
        <?php if (shortcode_exists('nextend_social_login')) : ?>
            <?php echo do_shortcode('[nextend_social_login provider="google" redirect="' . esc_url_raw($redirect) . '"]'); ?>
        <?php else : ?>
            <p>Đăng nhập bằng Google sẽ được bật sau khi cấu hình Google OAuth.</p>
            <p class="ad-personal-login-hint">Hãy kiểm tra plugin đăng nhập Google trong Admin.</p>
        <?php endif; ?>
    </div>
<?php endif; ?>
<nav class="ad-personal-tabs" aria-label="Danh sách yêu thích">
    <?php foreach ($labels as $key => $label) : ?>
        <a href="<?php echo esc_url(add_query_arg('tab', $slugs[$key], get_permalink())); ?>"
            <?php if ($type === $key) : ?>aria-current="page"<?php endif; ?>><?php echo esc_html($label); ?></a>
    <?php endforeach; ?>
</nav>
<?php if (!is_user_logged_in()) : ?>
    <p class="ad-personal-guest">Đăng nhập để lưu lại những nội dung yêu thích</p>
<?php elseif (!andam_bookmark_table_ready()) : ?>
    <p>Không thể đọc danh sách yêu thích. Hãy kiểm tra cấu trúc bảng Bookmark.</p>
<?php else :
    $ids = andam_bookmark_get_posts(get_current_user_id(), $type);
    if ($ids) : ?>
        <div class="ad-personal-saved-list">
            <?php foreach ($ids as $post_id) andam_personal_045b_saved_item($post_id, $type); ?>
        </div>
    <?php else :
        $name = $type === 'recipe' ? 'công thức' : ($type === 'meal_plan' ? 'thực đơn' : 'bài viết');
        $archive = get_post_type_archive_link($type);
        ?>
        <div class="ad-personal-empty">
            <h2>Ba mẹ chưa lưu <?php echo esc_html($name); ?> nào</h2>
            <p>Khám phá những nội dung phù hợp và lưu lại để dễ dàng xem lại khi cần nhé.</p>
            <?php if ($archive) : ?>
                <a href="<?php echo esc_url($archive); ?>">Khám phá thêm <?php echo esc_html($type === 'knowledge' ? 'kiến thức' : $name); ?></a>
            <?php endif; ?>
        </div>
    <?php endif;
endif; ?>
<p class="ad-personal-toast" aria-live="polite" hidden></p>
</section>
<?php get_footer(); ?>
