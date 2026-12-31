<?php
/**
 * 06.12 — ANDAM Table of Contents.
 * UI-only: no post-content rewrites, database writes or external dependencies.
 */
defined('ABSPATH') || exit;

/** Restrict the component to readable detail pages of the four supported CPTs. */
function andam_toc_enabled() {
    return is_singular(['recipe', 'knowledge', 'ingredient', 'equipment'])
        && !post_password_required(get_queried_object_id());
}

function andam_toc_enqueue_assets() {
    if (!andam_toc_enabled()) {
        return;
    }

    $base = get_template_directory();
    $uri = get_template_directory_uri();
    $css = '/assets/css/table-of-contents.css';
    $js = '/assets/js/table-of-contents.js';

    if (!is_file($base . $css) || !is_file($base . $js)) {
        return;
    }

    wp_enqueue_style('andam-toc', $uri . $css, ['andam-home-layout'], (string) filemtime($base . $css));
    wp_enqueue_script('andam-toc', $uri . $js, [], (string) filemtime($base . $js), true);
}
add_action('wp_enqueue_scripts', 'andam_toc_enqueue_assets', 90);

/** The shell is the first child of the main 768px column; JS reveals it only
 * when at least two eligible headings exist in the rendered article.
 */
function andam_toc_render() {
    if (!andam_toc_enabled()) {
        return;
    }
    ?>
    <div class="ad-toc" data-ad-toc="<?php echo esc_attr(get_post_type(get_queried_object_id())); ?>" hidden>
        <button type="button" class="ad-toc-toggle" aria-expanded="false" aria-controls="ad-toc-panel">
            <svg class="ad-toc-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false">
                <path d="M8 6h12M8 12h12M8 18h12M4 6h.1M4 12h.1M4 18h.1"/>
            </svg>
            <span>Mục lục bài viết</span>
            <svg class="ad-toc-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <path d="m6 9 6 6 6-6"/>
            </svg>
        </button>
        <nav id="ad-toc-panel" class="ad-toc-panel" aria-label="Mục lục bài viết" hidden>
            <ul class="ad-toc-list"></ul>
        </nav>
    </div>
    <?php
}
