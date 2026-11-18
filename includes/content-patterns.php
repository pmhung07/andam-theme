<?php
/** ANDAM Content Design System — native Gutenberg patterns. */
defined('ABSPATH') || exit;

/** Shared pattern scope, not a new content type. */
function andam_content_pattern_post_types() {
    return ['ingredient', 'knowledge', 'recipe'];
}

/** Media placeholder uses the native block uploader; no external image URLs. */
function andam_content_media_pattern($right = false) {
    $attrs = [
        'mediaPosition' => $right ? 'right' : 'left',
        'mediaWidth' => 30,
        'isStackedOnMobile' => false,
        'className' => 'ad-content-media',
    ];
    $classes = 'wp-block-media-text' . ($right ? ' has-media-on-the-right' : '') . ' ad-content-media';
    $columns = $right ? 'auto 30%' : '30% auto';
    return '<!-- wp:media-text ' . wp_json_encode($attrs) . ' -->' . "\n"
        . '<div class="' . $classes . '" style="grid-template-columns:' . $columns . '"><figure class="wp-block-media-text__media"></figure><div class="wp-block-media-text__content">'
        . '<!-- wp:paragraph --><p><strong>Tiêu đề ngắn</strong></p><!-- /wp:paragraph -->'
        . '<!-- wp:paragraph --><p>Nhập nội dung minh họa tại đây.</p><!-- /wp:paragraph -->'
        . '</div></div><!-- /wp:media-text -->';
}

function andam_content_register_patterns() {
    if (!function_exists('register_block_pattern') || !function_exists('register_block_pattern_category')) {
        return;
    }
    register_block_pattern_category('andam-content', ['label' => 'ĂN DẶM — Nội dung']);

    $patterns = [
        'media-left' => ['Ảnh trái – Văn bản phải (30:70)', 'Chèn ảnh minh họa và đoạn văn bên phải.', andam_content_media_pattern()],
        'media-right' => ['Ảnh phải – Văn bản trái (30:70)', 'Chèn ảnh minh họa và đoạn văn bên trái.', andam_content_media_pattern(true)],
        'full-image' => ['Ảnh toàn chiều rộng', 'Chọn ảnh từ Media Library và thêm chú thích nếu cần.', '<!-- wp:image {"className":"ad-content-full"} /-->'],
        'note' => ['Khung lưu ý', 'Khung nội dung ngắn để nhấn mạnh thông tin.', '<!-- wp:group {"className":"ad-content-note","layout":{"type":"default"}} --><div class="wp-block-group ad-content-note"><!-- wp:paragraph --><p><strong>Ba mẹ lưu ý</strong></p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Nhập nội dung cần lưu ý tại đây.</p><!-- /wp:paragraph --></div><!-- /wp:group -->'],
        'information-list' => ['Danh sách thông tin', 'Đề mục H2 và danh sách gạch đầu dòng.', '<!-- wp:heading --><h2 class="wp-block-heading">Tiêu đề đề mục</h2><!-- /wp:heading --><!-- wp:list --><ul class="wp-block-list"><!-- wp:list-item --><li>Thông tin thứ nhất</li><!-- /wp:list-item --><!-- wp:list-item --><li>Thông tin thứ hai</li><!-- /wp:list-item --></ul><!-- /wp:list -->'],
        'wide-table' => ['Bảng thông tin – Cuộn ngang', 'Bảng ba cột có tiêu đề; thêm hoặc xóa hàng/cột nếu cần.', '<!-- wp:table {"hasFixedLayout":false,"className":"ad-content-table-wide"} --><figure class="wp-block-table ad-content-table-wide"><table><thead><tr><th>Tiêu đề 1</th><th>Tiêu đề 2</th><th>Tiêu đề 3</th></tr></thead><tbody><tr><td>Nội dung</td><td>Nội dung</td><td>Nội dung</td></tr><tr><td>Nội dung</td><td>Nội dung</td><td>Nội dung</td></tr></tbody></table></figure><!-- /wp:table -->'],
    ];
    foreach ($patterns as $slug => $pattern) {
        register_block_pattern('andam/' . $slug, [
            'title' => $pattern[0],
            'description' => $pattern[1],
            'content' => $pattern[2],
            'categories' => ['andam-content'],
            'postTypes' => andam_content_pattern_post_types(),
            'viewportWidth' => 390,
            'inserter' => true,
        ]);
    }
}
add_action('init', 'andam_content_register_patterns');

/** Reuse the same frontend stylesheet inside the block editor canvas only.
 * Gutenberg scopes settings.styles to its canvas (including iframe editors).
 * No global wp-admin CSS and no duplicate physical stylesheet.
 */
function andam_content_editor_settings($settings, $context) {
    if (empty($context->post) || !in_array($context->post->post_type, andam_content_pattern_post_types(), true)) {
        return $settings;
    }
    $path = get_template_directory() . '/assets/css/content-design.css';
    if (!is_readable($path)) {
        return $settings;
    }
    $css = file_get_contents($path);
    if (!is_string($css) || $css === '') {
        return $settings;
    }
    $frontend_scope = ':is(.ad-ingredient-detail-content,.ad-knowledge-detail-body,.ad-detail-richtext)';
    // Root content canvas and inserter preview, never the WordPress admin chrome.
    $editor_scope = ':is(.is-root-container,.block-editor-block-preview__content)';
    $css = str_replace($frontend_scope, $editor_scope, $css);
    // ACDS frontend geometry must not override the editor's content column.
    // Native patterns can also insert wide/full root blocks. Contain them in
    // the same editing column, without rewriting saved alignment attributes.
    $css .= <<<'CSS'

.is-root-container {
    --ad-editor-content-width: var(--wp--style--global--content-size, 840px);
}
.is-root-container > :is(.wp-block,.block-editor-block-list__block,[data-block],.ad-content-media,.ad-content-full,.ad-content-note,.ad-content-table-wide) {
    box-sizing: border-box;
    max-width: min(100%, var(--ad-editor-content-width)) !important;
    min-width: 0;
    margin-inline: auto !important;
}
.is-root-container > :is(.alignwide,.alignfull,.ad-content-media,.ad-content-full,.ad-content-note,.ad-content-table-wide) {
    width: 100% !important;
}
/* Nested full/wide blocks stay within their parent, not the viewport. */
.is-root-container .block-editor-inner-blocks :is(.alignwide,.alignfull),
.is-root-container .wp-block :is(.alignwide,.alignfull) {
    box-sizing: border-box;
    max-width: 100% !important;
    min-width: 0;
    margin-inline: auto !important;
}
.is-root-container :is(.wp-block-column,.wp-block-media-text__content,.wp-block-media-text__media) {
    min-width: 0;
}
CSS;
    $settings['styles'][] = ['css' => $css];
    return $settings;
}
add_filter('block_editor_settings_all', 'andam_content_editor_settings', 10, 2);
