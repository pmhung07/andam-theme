<?php
/** Bài 04.7A — Danh sách Thực đơn theo tháng; bản GET + SSR. */
defined('ABSPATH') || exit;
get_header();
$archive_url = get_post_type_archive_link('meal_plan') ?: home_url('/');
$input = wp_unslash($_GET);
$age = andam_meal_archive_requested_age($input);
$page = andam_meal_archive_requested_page($input);
$ages = andam_age_filter_groups('meal_plan');
$query = andam_meal_archive_query($age, $page);
?>
<section class="ad-meal-archive" aria-labelledby="ad-meal-archive-heading">
    <h1 id="ad-meal-archive-heading">THỰC ĐƠN CHO BÉ</h1>
    <p class="ad-meal-archive-intro">Tham khảo những thực đơn được chọn lọc theo từng giai đoạn ăn dặm của bé.</p>

    <nav class="ad-meal-archive-ages" aria-label="Chọn tháng tuổi thực đơn">
        <a href="<?php echo esc_url($archive_url); ?>" <?php if ($age === '') echo 'aria-current="page"'; ?>>Tất cả</a>
        <?php foreach ($ages as $group) :
            $key = $group['key'];
            $url = add_query_arg('ad_age', $key, $archive_url);
            ?>
            <a href="<?php echo esc_url($url); ?>" <?php if ($age === $key) echo 'aria-current="page"'; ?>>
                <?php if (function_exists('andam_ui_icon')) echo andam_ui_icon('calendar'); ?>
                <?php echo esc_html($group['label']); ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($query->have_posts()) : ?>
        <div class="ad-meal-archive-list">
            <?php while ($query->have_posts()) : $query->the_post();
                andam_meal_archive_render_card(get_the_ID());
            endwhile; wp_reset_postdata(); ?>
        </div>

        <?php if ((int) $query->max_num_pages > 1) : ?>
            <nav class="ad-meal-archive-pages" aria-label="Phân trang thực đơn">
                <?php for ($number = 1; $number <= min(50, (int) $query->max_num_pages); $number++) :
                    $args = ['ad_mpage' => $number];
                    if ($age !== '' && $age !== 'invalid') $args['ad_age'] = $age;
                    $url = add_query_arg($args, $archive_url);
                    ?>
                    <a href="<?php echo esc_url($url); ?>" <?php if ($number === $page) echo 'aria-current="page"'; ?>><?php echo esc_html((string) $number); ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php else : ?>
        <p class="ad-meal-archive-empty">Chưa có Thực đơn phù hợp với tháng tuổi này. Ba mẹ hãy thử tháng tuổi khác nhé.</p>
        <?php wp_reset_postdata(); ?>
    <?php endif; ?>
</section>
<?php get_footer(); ?>
