<?php

defined('ABSPATH') || exit;

/**
 * Thiết lập theme.
 */
function andam_theme_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('responsive-embeds');

    add_theme_support('html5', [
        'search-form',
        'gallery',
        'caption',
        'style',
        'script',
    ]);

    register_nav_menus([
        'primary' => 'Menu chính',
    ]);
}
add_action('after_setup_theme', 'andam_theme_setup');

/**
 * Tải CSS và JavaScript.
 */
function andam_theme_enqueue() {
    $css = get_stylesheet_directory() . '/style.css';
    $js = get_template_directory() . '/assets/js/site.js';

    wp_enqueue_style(
        'andam-theme',
        get_stylesheet_uri(),
        [],
        file_exists($css)
            ? (string) filemtime($css)
            : '0.1.0'
    );

    // 06.1D: CSS nội dung biên tập, chỉ nạp ở ba trang chi tiết.
    if (is_singular(['ingredient', 'knowledge', 'recipe', 'equipment'])) {
        $content_css = '/assets/css/content-design.css';
        $content_path = get_template_directory() . $content_css;
        if (is_file($content_path)) {
            wp_enqueue_style(
                'andam-content-design',
                get_template_directory_uri() . $content_css,
                ['andam-theme'],
                (string) filemtime($content_path)
            );
        }
    }

    if (file_exists($js)) {
        wp_enqueue_script(
            'andam-theme-site',
            get_template_directory_uri() . '/assets/js/site.js',
            [],
            (string) filemtime($js),
            true
        );
    }
}
add_action('wp_enqueue_scripts', 'andam_theme_enqueue');

/**
 * Các module có trang danh sách công khai.
 *
 * Không hardcode đường dẫn CPT.
 * Lấy URL archive do WordPress sinh ra.
 */
function andam_theme_navigation_items() {
    $items = [
        [
            'label' => 'Trang chủ',
            'url' => home_url('/'),
            'active' => is_front_page(),
        ],
    ];

    $modules = [
        'recipe' => 'Công thức',
        'meal_plan' => 'Thực đơn',
        'ingredient' => 'Nguyên liệu',
        'equipment' => 'Dụng cụ',
        'knowledge' => 'Kiến thức',
    ];

    foreach ($modules as $type => $label) {
        $object = get_post_type_object($type);

        if (!$object || !$object->public || !$object->has_archive) {
            continue;
        }

        $url = get_post_type_archive_link($type);

        if (!$url) {
            continue;
        }

        $items[] = [
            'label' => $label,
            'url' => $url,
            'active' => is_post_type_archive($type)
                || is_singular($type),
        ];
    }

    return $items;
}

/**
 * Render thẻ nội dung cơ bản.
 */
function andam_theme_render_card($post_id) {
    $post_id = absint($post_id);
    $post = get_post($post_id);

    if (
        !$post ||
        $post->post_status !== 'publish'
    ) {
        return;
    }

    $url = get_permalink($post_id);
    $title = get_the_title($post_id);
    $excerpt = get_the_excerpt($post_id);

    ?>
    <article class="ad-card">
        <a
            class="ad-card-image"
            href="<?php echo esc_url($url); ?>"
            aria-label="<?php echo esc_attr($title); ?>"
        >
            <?php if (has_post_thumbnail($post_id)) : ?>
                <?php
                echo get_the_post_thumbnail(
                    $post_id,
                    'medium_large',
                    [
                        'loading' => 'lazy',
                        'decoding' => 'async',
                    ]
                );
                ?>
            <?php else : ?>
                <span class="ad-card-placeholder">
                    Chưa có ảnh
                </span>
            <?php endif; ?>
        </a>

        <div class="ad-card-content">
            <h3>
                <a href="<?php echo esc_url($url); ?>">
                    <?php echo esc_html($title); ?>
                </a>
            </h3>

            <?php if ($excerpt !== '') : ?>
                <p>
                    <?php echo esc_html(
                        wp_trim_words($excerpt, 16, '…')
                    ); ?>
                </p>
            <?php endif; ?>
        </div>
    </article>
    <?php
}

require_once get_template_directory() . '/includes/age-filter-groups.php';
require_once get_template_directory() . '/includes/home-recipes.php';
require_once get_template_directory() . '/includes/home-ingredients-admin.php';
require_once get_template_directory() . '/includes/home-layout.php';
require_once get_template_directory() . '/includes/home-polish.php';
require_once get_template_directory() . '/includes/recipe-archive.php';
require_once get_template_directory() . '/includes/recipe-detail.php';
require_once get_template_directory() . '/includes/recipe-video-admin.php';
require_once get_template_directory() . '/includes/bookmarks-frontend.php';
require_once get_template_directory() . '/includes/knowledge-archive.php';
require_once get_template_directory() . '/includes/knowledge-detail.php';
require_once get_template_directory() . '/includes/related-content.php';
require_once get_template_directory() . '/includes/tag-archive.php';
require_once get_template_directory() . '/includes/meal-plan-archive.php';
require_once get_template_directory() . '/includes/meal-plan-detail.php';
require_once get_template_directory() . '/includes/ingredient-pages.php';
require_once get_template_directory() . '/includes/preparation-page.php';
require_once get_template_directory() . '/includes/site-integration-audit.php';
require_once get_template_directory() . '/includes/seo-technical.php';
require_once get_template_directory() . '/includes/seo-content.php';
require_once get_template_directory() . '/includes/performance-audit.php';
require_once get_template_directory() . '/includes/performance-frontend.php';
require_once get_template_directory() . '/includes/content-patterns.php';
require_once get_template_directory() . '/includes/ingredient-popover.php';
require_once get_template_directory() . '/includes/table-of-contents.php';

add_action('wp_enqueue_scripts', function () {
    $base = get_template_directory();
    $uri = get_template_directory_uri();
    if (is_singular('recipe')) {
        $file = '/assets/css/recipe-action-fix.css';
        wp_enqueue_style('andam-recipe-actions-fix', $uri . $file, ['andam-recipe-detail'], (string) filemtime($base . $file));
    }
    if (is_page('ca-nhan')) {
        $file = '/assets/css/personal-polish.css';
        wp_enqueue_style('andam-personal-polish', $uri . $file, ['andam-personal'], (string) filemtime($base . $file));
    }
}, 80);