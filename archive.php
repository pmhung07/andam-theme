<?php

defined('ABSPATH') || exit;

get_header();
?>

<section class="ad-section">
    <h1 class="ad-page-title">
        <?php the_archive_title(); ?>
    </h1>

    <?php if (have_posts()) : ?>
        <div class="ad-grid">
            <?php
            while (have_posts()) :
                the_post();

                andam_theme_render_card(get_the_ID());
            endwhile;
            ?>
        </div>

        <div class="ad-pagination">
            <?php
            the_posts_pagination([
                'mid_size' => 2,
                'prev_text' => '← Trước',
                'next_text' => 'Tiếp →',
            ]);
            ?>
        </div>

    <?php else : ?>
        <div class="ad-empty">
            Chưa có nội dung phù hợp.
        </div>
    <?php endif; ?>
</section>

<?php get_footer(); ?>
