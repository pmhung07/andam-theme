<?php

defined('ABSPATH') || exit;

get_header();
?>

<section class="ad-hero">
    <h1>Ăn dặm dễ dàng hơn cùng ba mẹ</h1>

    <p>
        Khám phá công thức, thực đơn và kiến thức
        giúp ba mẹ chuẩn bị bữa ăn phù hợp cho bé.
    </p>
</section>

<?php
$sections = [
    [
        'post_type' => 'recipe',
        'title' => 'Công thức ăn dặm',
    ],
    [
        'post_type' => 'knowledge',
        'title' => 'Kiến thức ăn dặm',
    ],
];

foreach ($sections as $section) :
    $type = $section['post_type'];

    if (!post_type_exists($type)) {
        continue;
    }

    $query = new WP_Query([
        'post_type' => $type,
        'post_status' => 'publish',
        'posts_per_page' => 6,
        'no_found_rows' => true,
        'ignore_sticky_posts' => true,
    ]);

    $archive_url = get_post_type_archive_link($type);
    ?>

    <section class="ad-section">
        <div class="ad-section-heading">
            <h2>
                <?php echo esc_html($section['title']); ?>
            </h2>

            <?php if ($archive_url) : ?>
                <a href="<?php echo esc_url($archive_url); ?>">
                    Xem tất cả
                </a>
            <?php endif; ?>
        </div>

        <?php if ($query->have_posts()) : ?>
            <div class="ad-grid">
                <?php
                while ($query->have_posts()) :
                    $query->the_post();

                    andam_theme_render_card(get_the_ID());
                endwhile;
                ?>
            </div>
        <?php else : ?>
            <div class="ad-empty">
                Chưa có nội dung được xuất bản.
            </div>
        <?php endif; ?>
    </section>

    <?php
    wp_reset_postdata();
endforeach;
?>

<?php get_footer(); ?>
