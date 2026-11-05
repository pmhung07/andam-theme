<?php defined('ABSPATH') || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="ad-skip-link" href="#main-content">Đến nội dung chính</a>
<header class="ad-site-header">
    <div class="ad-container ad-header-inner">
        <div class="ad-header-brand">
            <div class="ad-logo">
                <?php if (has_custom_logo()) : the_custom_logo(); else : ?>
                    <a href="<?php echo esc_url(home_url('/')); ?>" aria-label="Trang chủ ĂN DẶM" class="ad-logo-placeholder">🌿</a>
                <?php endif; ?>
            </div>
            <a class="ad-brand-copy" href="<?php echo esc_url(home_url('/')); ?>">
                <strong>Công Thức Ăn Dặm</strong>
                <span>Tất cả những gì ba mẹ cần<span class="ad-slogan-line">trong thời kỳ ăn dặm của con</span></span>
            </a>
        </div>
        <nav class="ad-header-desktop-nav" aria-label="Điều hướng chính">
            <?php foreach (andam_layout_mobile_navigation() as $item) : ?>
                <?php if (!$item['url']) : ?><span class="ad-header-nav-unavailable"><?php echo esc_html($item['title']); ?></span>
                <?php else : ?><a href="<?php echo esc_url($item['url']); ?>" <?php if ($item['active']) echo 'aria-current="page"'; ?>><?php echo esc_html($item['title']); ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </div>
    <?php if (is_post_type_archive('recipe')) : ?>
        <nav class="ad-header-breadcrumb ad-container" aria-label="Đường dẫn">
            <a href="<?php echo esc_url(home_url('/')); ?>">Trang chủ</a>
            <span aria-hidden="true">›</span>
            <span aria-current="page">Công thức</span>
        </nav>
    <?php endif; ?>
</header>
<main id="main-content" class="ad-main"><div class="ad-container">
