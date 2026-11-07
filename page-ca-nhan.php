<?php
/** Trang Cá nhân — bản nền tảng 04.5A. Google OAuth qua Nextend Social Login. */
defined('ABSPATH') || exit;
get_header();
$labels=['recipe'=>'Công thức','meal_plan'=>'Thực đơn','knowledge'=>'Kiến thức'];
$tabs=['recipe'=>'cong-thuc','meal_plan'=>'thuc-don','knowledge'=>'kien-thuc'];
$tab = isset($_GET['tab']) && is_string($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'cong-thuc';
$type = array_search($tab, $tabs, true); if (!$type) $type='recipe';
$redirect_raw=isset($_GET['redirect_to']) && is_string($_GET['redirect_to']) ? wp_unslash($_GET['redirect_to']) : '';
$redirect=wp_validate_redirect($redirect_raw, get_permalink());
$bookmark_id=isset($_GET['bookmark_id']) ? absint($_GET['bookmark_id']) : 0;
if ($bookmark_id && get_post_type($bookmark_id)==='recipe' && get_permalink($bookmark_id)===$redirect) {
    $redirect=add_query_arg('andam_bookmark_after_login',$bookmark_id,$redirect);
}
?>
<section class="ad-personal-page">
<?php if (is_user_logged_in()) :
    $user=wp_get_current_user();
    $display=$user->display_name ?: $user->user_login;
?>
    <div class="ad-personal-profile">
        <div class="ad-personal-avatar"><?php echo get_avatar($user->ID,56,'',$display); ?></div>
        <div class="ad-personal-user"><strong><?php echo esc_html($display); ?></strong><span><?php echo esc_html($user->user_email); ?></span></div>
        <a class="ad-personal-logout" href="<?php echo esc_url(wp_logout_url(get_permalink())); ?>">Đăng xuất</a>
    </div>
<?php else : ?>
    <div class="ad-personal-login">
        <?php if (shortcode_exists('nextend_social_login')) : ?>
            <?php echo do_shortcode('[nextend_social_login provider="google" redirect="'.esc_url_raw($redirect).'"]'); ?>
        <?php else : ?>
            <p>Đăng nhập bằng Google sẽ được bật sau khi cấu hình Google OAuth.</p>
            <p class="ad-personal-login-hint">Cài đặt và kích hoạt Nextend Social Login, sau đó cấu hình nhà cung cấp Google.</p>
        <?php endif; ?>
    </div>
<?php endif; ?>
<nav class="ad-personal-tabs" aria-label="Danh sách yêu thích">
<?php foreach($labels as $key=>$label):
    $url=add_query_arg('tab',$tabs[$key],get_permalink()); ?>
    <a href="<?php echo esc_url($url); ?>" <?php if($type===$key): ?>aria-current="page"<?php endif; ?>><?php echo esc_html($label); ?></a>
<?php endforeach; ?>
</nav>
<?php if (!is_user_logged_in()) : ?>
    <p class="ad-personal-guest">Đăng nhập để lưu lại những nội dung yêu thích</p>
<?php elseif (!andam_bookmark_table_ready()) : ?>
    <p>Không thể đọc danh sách yêu thích. Hãy kiểm tra cấu trúc bảng Bookmark.</p>
<?php else :
    $ids=andam_bookmark_get_posts(get_current_user_id(),$type);
    if ($ids) : ?>
        <div class="ad-personal-saved-list">
        <?php foreach ($ids as $post_id) : ?>
            <article class="ad-personal-saved-item" data-saved-item>
                <?php if (has_post_thumbnail($post_id)) : ?>
                    <a class="ad-personal-saved-image" href="<?php echo esc_url(get_permalink($post_id)); ?>"><?php echo get_the_post_thumbnail($post_id,'medium',['loading'=>'lazy']); ?></a>
                <?php endif; ?>
                <div class="ad-personal-saved-content">
                    <h2><a href="<?php echo esc_url(get_permalink($post_id)); ?>"><?php echo esc_html(get_the_title($post_id)); ?></a></h2>
                    <?php $excerpt=get_the_excerpt($post_id); if($excerpt): ?><p><?php echo esc_html(wp_trim_words($excerpt, 15, '…')); ?></p><?php endif; ?>
                </div>
                <button class="ad-personal-remove" data-andam-remove-bookmark data-post-id="<?php echo esc_attr($post_id); ?>" type="button" aria-label="Bỏ lưu <?php echo esc_attr(get_the_title($post_id)); ?>" title="Bỏ lưu">✦</button>
            </article>
        <?php endforeach; ?>
        </div>
    <?php else :
        $name = $type==='recipe'?'công thức':($type==='meal_plan'?'thực đơn':'bài viết');
        $link = $type==='recipe' ? get_post_type_archive_link('recipe') : get_post_type_archive_link($type); ?>
        <div class="ad-personal-empty">
            <h2>Ba mẹ chưa lưu <?php echo esc_html($name); ?> nào</h2>
            <p>Khám phá những nội dung phù hợp và lưu lại để dễ dàng xem lại khi cần nhé.</p>
            <?php if ($link): ?><a href="<?php echo esc_url($link); ?>">Khám phá thêm <?php echo esc_html($type==='knowledge'?'kiến thức':$name); ?></a><?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
<p class="ad-personal-toast" aria-live="polite" hidden></p>
</section>
<?php get_footer(); ?>
