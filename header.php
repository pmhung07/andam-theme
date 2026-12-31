<?php
/**
 * ĂN DẶM — 04.3C.1: Slogan chỉ ở Trang chủ;
 * các trang khác dùng breadcrumb ngay dưới tên website.
 */
defined('ABSPATH') || exit;

$ad_crumbs = [];

if (!is_front_page()) {
    $ad_crumbs[] = [
        'label' => 'Trang chủ',
        'url'   => home_url('/'),
    ];

    if (is_post_type_archive()) {
        $ad_object = get_queried_object();
        $ad_crumbs[] = [
            'label' => $ad_object instanceof WP_Post_Type ? $ad_object->labels->name : 'Danh sách',
            'url'   => '',
        ];
    } elseif (is_singular()) {
        $ad_type = get_post_type();
        $ad_type_object = get_post_type_object($ad_type);

        if ($ad_type !== 'page' && $ad_type_object && $ad_type_object->has_archive) {
            $ad_archive_url = get_post_type_archive_link($ad_type);
            if ($ad_archive_url) {
                $ad_crumbs[] = [
                    'label' => $ad_type_object->labels->name,
                    'url'   => $ad_archive_url,
                ];
            }
        } elseif ($ad_type === 'page') {
            $ad_parent_id = wp_get_post_parent_id(get_queried_object_id());
            if ($ad_parent_id) {
                $ad_crumbs[] = [
                    'label' => get_the_title($ad_parent_id),
                    'url'   => get_permalink($ad_parent_id),
                ];
            }
        }

        $ad_crumbs[] = [
            'label' => get_the_title(get_queried_object_id()),
            'url'   => '',
        ];
    } elseif (is_tax('knowledge_topic')) {
        $ad_archive_url = get_post_type_archive_link('knowledge');
        $ad_crumbs[] = ['label' => 'Kiến thức', 'url' => $ad_archive_url ?: ''];
    } elseif (is_tax() || is_category() || is_tag()) {
        $ad_term = get_queried_object();
        $ad_crumbs[] = [
            'label' => $ad_term instanceof WP_Term ? $ad_term->name : 'Danh mục',
            'url'   => '',
        ];
    } elseif (is_search()) {
        $ad_crumbs[] = [
            'label' => 'Kết quả tìm kiếm',
            'url'   => '',
        ];
    } elseif (is_home()) {
        $ad_crumbs[] = [
            'label' => 'Bài viết',
            'url'   => '',
        ];
    } else {
        $ad_crumbs[] = [
            'label' => 'Nội dung',
            'url'   => '',
        ];
    }
}
?>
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
                <?php if (has_custom_logo()) : ?>
                    <?php the_custom_logo(); ?>
                <?php else : ?>
                    <a href="<?php echo esc_url(home_url('/')); ?>" aria-label="Trang chủ ĂN DẶM" class="ad-logo-placeholder">🌿</a>
                <?php endif; ?>
            </div>
            <div class="ad-brand-copy">
                <a class="ad-brand-title" href="<?php echo esc_url(home_url('/')); ?>">
                    <strong>Công Thức Ăn Dặm</strong>
                </a>
                <?php if (is_front_page()) : ?>
                    <span class="ad-brand-slogan">
                        Đồng hành cùng ba mẹ trong
                        <span class="ad-slogan-line">hành trình ăn dặm</span>
                    </span>
                <?php else : ?>
                    <nav class="ad-brand-breadcrumb" aria-label="Đường dẫn">
                        <?php foreach ($ad_crumbs as $ad_index => $ad_crumb) : ?>
                            <?php if ($ad_index > 0) : ?>
                                <span class="ad-brand-breadcrumb-separator" aria-hidden="true">›</span>
                            <?php endif; ?>
                            <?php if ($ad_crumb['url']) : ?>
                                <a href="<?php echo esc_url($ad_crumb['url']); ?>">
                                    <?php echo esc_html($ad_crumb['label']); ?>
                                </a>
                            <?php else : ?>
                                <span aria-current="page"><?php echo esc_html($ad_crumb['label']); ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
        <nav class="ad-header-desktop-nav" aria-label="Điều hướng chính">
            <?php foreach (andam_layout_mobile_navigation() as $item) : ?>
                <?php if (!$item['url']) : ?>
                    <span class="ad-header-nav-unavailable"><?php echo esc_html($item['title']); ?></span>
                <?php else : ?>
                    <a href="<?php echo esc_url($item['url']); ?>" <?php if ($item['active']) : ?>aria-current="page"<?php endif; ?>>
                        <?php echo esc_html($item['title']); ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </div>
</header>
<main id="main-content" class="ad-main">
    <div class="ad-container">
        <?php andam_toc_render(); ?>
