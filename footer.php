    </div>
</main>

<footer class="ad-site-footer">
    <div class="ad-container ad-footer-inner">
        <div>
            <strong>Công Thức Ăn Dặm</strong>
            <div>
                Đồng hành cùng ba mẹ trong hành trình ăn dặm.
            </div>
        </div>

        <div>
            &copy; <?php echo esc_html(
                wp_date('Y')
            ); ?>
            ĂN DẶM
        </div>
    </div>
</footer>

<nav
    class="ad-mobile-bottom-nav"
    aria-label="Điều hướng nhanh"
>
    <?php foreach (
        andam_layout_mobile_navigation() as $item
    ) : ?>
        <?php if ($item['url']) : ?>
            <a
                href="<?php echo esc_url($item['url']); ?>"
                class="ad-mobile-nav-item"
                <?php if ($item['active']) : ?>
                    aria-current="page"
                <?php endif; ?>
            >
                <?php echo andam_ui_icon($item['icon']); ?>
                <span>
                    <?php echo esc_html($item['title']); ?>
                </span>
            </a>
        <?php else : ?>
            <span
                class="ad-mobile-nav-item ad-mobile-nav-disabled"
                aria-disabled="true"
                title="Trang đang được phát triển"
            >
                <?php echo andam_ui_icon($item['icon']); ?>
                <span>
                    <?php echo esc_html($item['title']); ?>
                </span>
            </span>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>

<?php wp_footer(); ?>
</body>
</html>
