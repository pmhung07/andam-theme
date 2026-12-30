    </div>
</main>
<footer class="ad-site-footer">
    <div class="ad-container ad-footer-inner">
        <div class="ad-footer-info">
            <div class="ad-footer-brand">
                <div class="ad-footer-brand-logo">
                    <?php if (has_custom_logo()) : ?>
                        <?php echo get_custom_logo(); // Cùng logo đang sử dụng ở Header. ?>
                    <?php else : ?>
                        <span class="ad-footer-brand-placeholder" aria-hidden="true">🌿</span>
                    <?php endif; ?>
                </div>
                <div class="ad-footer-brand-copy">
                    <strong>Công Thức Ăn Dặm</strong>
                    <div>Đồng hành cùng ba mẹ trong hành trình ăn dặm.</div>
                </div>
            </div>
            <?php
            // Chỉ tạo liên kết nếu Page đã được xuất bản để không dẫn tới 404.
            $andam_footer_pages = [
                'gioi-thieu' => 'Giới thiệu',
                'mien-tru-trach-nhiem' => 'Miễn trừ trách nhiệm',
            ];
            // Email liên hệ hiển thị trước các trang thông tin, có icon hộp thư.
            ?>
            <a class="ad-footer-contact" href="mailto:contact@congthucandam.vn" aria-label="Gửi email tới contact@congthucandam.vn">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <rect x="2" y="4" width="20" height="16" rx="2"/>
                    <path d="m3 6 9 7 9-7"/>
                </svg>
                <span>contact@congthucandam.vn</span>
            </a>
            <?php
            $andam_footer_links = [];
            foreach ($andam_footer_pages as $slug => $label) {
                $page = get_page_by_path($slug, OBJECT, 'page');
                if ($page && $page->post_status === 'publish') {
                    $andam_footer_links[] = '<a href="' . esc_url(get_permalink($page)) . '">' . esc_html($label) . '</a>';
                }
            }
            ?>
        </div>
        <div class="ad-footer-meta">
            <?php if ($andam_footer_links) : ?>
                <nav class="ad-footer-links" aria-label="Thông tin website">
                    <?php echo implode('', $andam_footer_links); // Các anchor đã được escape. ?>
                </nav>
            <?php endif; ?>
            <div class="ad-footer-copyright">&copy; 2026 CÔNG THỨC ĂN DẶM</div>
        </div>
    </div>
</footer>
<nav class="ad-mobile-bottom-nav" aria-label="Điều hướng nhanh">
    <?php foreach (andam_layout_mobile_navigation() as $item) : ?>
        <?php $icon_key = 'nav_' . $item['icon']; ?>
        <?php if ($item['url']) : ?>
            <a href="<?php echo esc_url($item['url']); ?>" class="ad-mobile-nav-item" <?php if ($item['active']) echo 'aria-current="page"'; ?>>
                <?php echo andam_polish_icon_id($icon_key) ? andam_polish_icon($icon_key, 'ad-nav-custom-icon') : andam_ui_icon($item['icon']); ?>
                <span><?php echo esc_html($item['title']); ?></span>
            </a>
        <?php else : ?>
            <span class="ad-mobile-nav-item ad-mobile-nav-disabled" aria-disabled="true" title="Trang đang được phát triển">
                <?php echo andam_polish_icon_id($icon_key) ? andam_polish_icon($icon_key, 'ad-nav-custom-icon') : andam_ui_icon($item['icon']); ?>
                <span><?php echo esc_html($item['title']); ?></span>
            </span>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>
<?php wp_footer(); ?>
</body>
</html>
