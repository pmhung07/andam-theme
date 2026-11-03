<?php defined('ABSPATH') || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="ad-skip-link" href="#main-content">
    Bỏ qua menu, đến nội dung chính
</a>

<header class="ad-site-header">
    <div class="ad-container ad-header-inner">

        <a
            href="<?php echo esc_url(home_url('/')); ?>"
            class="ad-brand"
            aria-label="ĂN DẶM — Trang chủ"
        >
            <span>ĂN DẶM</span>
        </a>

        <button
            type="button"
            class="ad-menu-toggle"
            aria-expanded="false"
            aria-controls="ad-primary-navigation"
        >
            <span>Menu</span>
        </button>

        <nav
            id="ad-primary-navigation"
            class="ad-navigation"
            aria-label="Điều hướng chính"
        >
            <?php foreach (
                andam_theme_navigation_items() as $item
            ) : ?>
                <a
                    href="<?php echo esc_url($item['url']); ?>"
                    <?php if ($item['active']) : ?>
                        aria-current="page"
                    <?php endif; ?>
                >
                    <?php echo esc_html($item['label']); ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>

<main id="main-content" class="ad-main">
    <div class="ad-container">
