<?php
/** Template slug: dung-cu-va-nguyen-lieu-can-thiet */
defined('ABSPATH') || exit;
get_header();
$tab = andam_prep_active_tab();
$tabs = andam_prep_tabs();
$items = andam_prep_checklist($tab);
?>
<section class="ad-prep-page" aria-labelledby="ad-prep-heading">
    <h1 id="ad-prep-heading" class="screen-reader-text">Dụng cụ và Nguyên liệu cần thiết</h1>
    <nav class="ad-prep-tabs" aria-label="Các nhóm cần chuẩn bị">
        <?php foreach ($tabs as $key => $data) : ?>
            <a class="ad-prep-tab" href="<?php echo esc_url(andam_prep_page_url($key)); ?>"
                <?php if ($tab === $key) echo 'aria-current="page"'; ?>>
                <span class="ad-prep-tab-icon" aria-hidden="true">
                    <?php
                    $icon = function_exists('andam_polish_icon') ? andam_polish_icon($data['icon'], 'ad-prep-tab-img') : '';
                    if (!$icon && function_exists('andam_ui_icon')) {
                        $fallback = ['eat' => 'spoon', 'cook' => 'blender', 'ingredients' => 'jar'];
                        $icon = andam_ui_icon($fallback[$key]);
                    }
                    echo $icon;
                    ?>
                </span>
                <span><?php echo esc_html($data['label']); ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <p class="ad-prep-description">
        <?php if ($tab === 'ingredients') : ?>
            Tham khảo những nguyên liệu cần thiết để chuẩn bị bữa ăn dặm thuận tiện và phù hợp với nhu cầu của bé.
        <?php elseif ($tab === 'cook') : ?>
            Tham khảo những dụng cụ chế biến và bảo quản giúp ba mẹ chuẩn bị bữa ăn dặm thuận tiện hơn mỗi ngày.
        <?php else : ?>
            Ba mẹ tham khảo những dụng cụ hữu ích để chuẩn bị bữa ăn an toàn, thuận tiện và phù hợp với nhu cầu của bé.
        <?php endif; ?>
    </p>
    <?php if ($items) : ?>
        <div class="ad-prep-list">
            <?php foreach ($items as $index => $item) : ?>
                <?php andam_prep_render_item($item, $index + 1, $index === 0); ?>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <p class="ad-empty">Chưa có mục chuẩn bị nào trong nhóm này. Admin hãy biên tập checklist và kiểm tra nhóm Dụng cụ.</p>
    <?php endif; ?>
</section>
<?php get_footer(); ?>
