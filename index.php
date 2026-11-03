<?php

defined('ABSPATH') || exit;

get_header();
?>

<section class="ad-section">
    <h1 class="ad-page-title">
        Nội dung mới nhất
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
            <?php the_posts_pagination(); ?>
        </div>

    <?php else : ?>
        <div class="ad-empty">
            Chưa có nội dung.
        </div>
    <?php endif; ?>
</section>

<?php get_footer(); ?>
