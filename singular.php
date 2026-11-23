<?php

defined('ABSPATH') || exit;

get_header();

while (have_posts()) :
    the_post();
    ?>

    <article
        id="post-<?php the_ID(); ?>"
        <?php post_class('ad-article'); ?>
    >
        <h1 class="ad-page-title">
            <?php the_title(); ?>
        </h1>

        <?php if (has_post_thumbnail()) : ?>
            <figure class="ad-article-featured">
                <?php
                the_post_thumbnail(
                    'large',
                    [
                        'loading' => 'eager',
                        'fetchpriority' => 'high',
                    ]
                );
                ?>
            </figure>
        <?php endif; ?>

        <div class="ad-article-content<?php echo get_post_type() === 'equipment' ? ' ad-detail-richtext' : ''; ?>">
            <?php
            the_content();

            wp_link_pages([
                'before' => '<nav aria-label="Các trang nội dung">',
                'after' => '</nav>',
            ]);
            ?>
        </div>
    </article>

    <?php
endwhile;

get_footer();
