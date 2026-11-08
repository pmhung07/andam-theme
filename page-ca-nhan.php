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
if ($bookmark_id && get_post_type($bookmark_id) === 'recipe' && get_permalink($bookmark_id) === $redirect) {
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

/** Reuse markup from each archive so cards stay visually identical. */
function andam_personal_045b_saved_item($post_id, $type) {
    $title = get_the_title($post_id);
    ?>
    <div class="ad-personal-saved-item ad-personal-<?php echo esc_attr($type); ?>" data-saved-item>
      <div class="ad-personal-card-content">
      <?php
      if ($type === 'recipe' && function_exists('andam_recipe_archive_render_card')) {
          andam_recipe_archive_render_card($post_id, ['age'=>0, 'meal'=>[], 'texture'=>[], 'ingredients'=>[]]);
      } elseif ($type === 'meal_plan' && function_exists('andam_meal_archive_render_card')) {
          andam_meal_archive_render_card($post_id);
      } elseif ($type === 'knowledge' && function_exists('andam_knowledge_render_card')) {
          andam_knowledge_render_card($post_id);
      } else {
          echo '<a href="' . esc_url(get_permalink($post_id)) . '">' . esc_html($title) . '</a>';
      }
      ?>
      </div>
      <button class="ad-personal-remove" type="button" data-andam-remove-bookmark
          data-post-id="<?php echo esc_attr((string)$post_id); ?>"
          aria-label="Bỏ lưu <?php echo esc_attr($title); ?>"
          aria-pressed="true" title="Bỏ lưu">
          <?php echo function_exists('andam_action_icon') ? andam_action_icon('bookmark') : '▣'; ?>
      </button>
    </div>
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
