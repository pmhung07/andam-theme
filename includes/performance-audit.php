<?php
/**
 * AN DAM 05.3A — Read-only performance inventory.
 * No public hook; executes only when an administrator opens Tools > Hieu nang AN DAM.
 */
defined('ABSPATH') || exit;

add_action('admin_menu', 'andam_perf_register_audit_page');

function andam_perf_register_audit_page() {
    add_management_page(
        'Hiệu năng ĂN DẶM',
        'Hiệu năng ĂN DẶM',
        'manage_options',
        'andam-performance-audit',
        'andam_perf_render_audit_page'
    );
}

/**
 * Only list assets within the active theme, never traverse uploads or plugins.
 * Do not follow symlinks or inspect arbitrary requested paths.
 */
function andam_perf_theme_assets() {
    $root = wp_normalize_path(get_stylesheet_directory());
    $assets_dir = $root . '/assets';
    $files = [];

    if (!is_dir($assets_dir)) {
        return $files;
    }

    try {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $assets_dir,
                FilesystemIterator::SKIP_DOTS
            )
        );

        foreach ($iterator as $entry) {
            if (count($files) >= 500) {
                break;
            }
            if (!$entry->isFile() || $entry->isLink()) {
                continue;
            }
            $extension = strtolower(pathinfo($entry->getFilename(), PATHINFO_EXTENSION));
            if (!in_array($extension, ['css', 'js'], true)) {
                continue;
            }
            $bytes = (int) $entry->getSize();
            $relative = ltrim(substr(wp_normalize_path($entry->getPathname()), strlen($root)), '/');
            $files[] = [
                'path' => $relative,
                'type' => $extension,
                'bytes' => $bytes,
            ];
        }
    } catch (UnexpectedValueException $exception) {
        // Unreadable directory: retain any entries already collected.
    }

    usort($files, static function ($a, $b) {
        return $b['bytes'] <=> $a['bytes'];
    });

    return $files;
}

/**
 * A bounded sample of recent Media Library images.
 * This reports original local file size, NOT network transfer size.
 */
function andam_perf_image_sample() {
    $query = new WP_Query([
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'post_mime_type' => 'image',
        'posts_per_page' => 60,
        'orderby' => 'date',
        'order' => 'DESC',
        'fields' => 'ids',
        'no_found_rows' => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => false,
    ]);
    $sample = [];

    foreach ($query->posts as $attachment_id) {
        $path = get_attached_file($attachment_id);
        if (!$path || !is_file($path) || !is_readable($path)) {
            continue;
        }
        $bytes = @filesize($path);
        if ($bytes === false) {
            continue;
        }
        $metadata = wp_get_attachment_metadata($attachment_id);
        $sample[] = [
            'id' => (int) $attachment_id,
            'name' => get_the_title($attachment_id),
            'bytes' => (int) $bytes,
            'width' => is_array($metadata) ? (int) ($metadata['width'] ?? 0) : 0,
            'height' => is_array($metadata) ? (int) ($metadata['height'] ?? 0) : 0,
            'has_alt' => trim((string) get_post_meta($attachment_id, '_wp_attachment_image_alt', true)) !== '',
        ];
    }

    usort($sample, static function ($a, $b) {
        return $b['bytes'] <=> $a['bytes'];
    });

    return $sample;
}

function andam_perf_format_bytes($bytes) {
    return size_format(max(0, (int) $bytes), 1);
}

function andam_perf_render_audit_page() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Bạn không có quyền truy cập.', 'andam-theme'));
    }

    $assets = andam_perf_theme_assets();
    $images = andam_perf_image_sample();
    $css = array_values(array_filter($assets, static function ($item) {
        return $item['type'] === 'css';
    }));
    $js = array_values(array_filter($assets, static function ($item) {
        return $item['type'] === 'js';
    }));
    $css_bytes = array_sum(array_column($css, 'bytes'));
    $js_bytes = array_sum(array_column($js, 'bytes'));
    $large_images = array_values(array_filter($images, static function ($item) {
        return $item['bytes'] > 500 * 1024;
    }));
    $missing_alt = count(array_filter($images, static function ($item) {
        return !$item['has_alt'];
    }));
    ?>
    <div class="wrap">
        <h1>Kiểm tra hiệu năng ĂN DẶM — Bài 05.3A</h1>
        <p><strong>Chỉ đọc:</strong> báo cáo này không sửa file, ảnh, cơ sở dữ liệu hay cấu hình.</p>
        <p><strong>Giới hạn:</strong> dung lượng CSS/JS dưới đây là dung lượng file nguồn trong theme, không phải lượng tải trên mỗi trang. Ảnh là mẫu tối đa 60 ảnh mới nhất, dung lượng là file gốc chứ không phải thumbnail thực tế trình duyệt tải.</p>

        <h2>Tổng quan file tĩnh</h2>
        <table class="widefat striped" style="max-width:900px">
            <thead><tr><th>Loại</th><th>Số file</th><th>Tổng dung lượng nguồn</th></tr></thead>
            <tbody>
                <tr><td>CSS</td><td><?php echo esc_html((string) count($css)); ?></td><td><?php echo esc_html(andam_perf_format_bytes($css_bytes)); ?></td></tr>
                <tr><td>JavaScript</td><td><?php echo esc_html((string) count($js)); ?></td><td><?php echo esc_html(andam_perf_format_bytes($js_bytes)); ?></td></tr>
            </tbody>
        </table>
        <p class="description">Nhiều file trong theme không nhất thiết đều được tải ở một trang. Kiểm tra Chrome DevTools → Network để xác định file thực sự tải.</p>

        <h2>25 file CSS/JS lớn nhất</h2>
        <table class="widefat striped" style="max-width:1100px">
            <thead><tr><th>File</th><th>Loại</th><th>Dung lượng nguồn</th></tr></thead>
            <tbody>
            <?php foreach (array_slice($assets, 0, 25) as $asset) : ?>
                <tr>
                    <td><code><?php echo esc_html($asset['path']); ?></code></td>
                    <td><?php echo esc_html(strtoupper($asset['type'])); ?></td>
                    <td><?php echo esc_html(andam_perf_format_bytes($asset['bytes'])); ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$assets) : ?><tr><td colspan="3">Không tìm thấy file trong thư mục assets của theme đang hoạt động.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <p><strong>Lưu ý file vá CSS:</strong> nếu thấy tên file như <code>*-fix.css</code> hoặc <code>*-polish.css</code>, chỉ đánh dấu để rà soát ở 05.3B; không xóa ngay.</p>

        <h2>Ảnh Media Library — mẫu <?php echo esc_html((string) count($images)); ?> ảnh mới nhất</h2>
        <p>Ảnh gốc lớn hơn 500 KB trong mẫu: <strong><?php echo esc_html((string) count($large_images)); ?></strong>. Ảnh chưa có Alt trong mẫu: <strong><?php echo esc_html((string) $missing_alt); ?></strong>. Đây là dấu hiệu cần xem xét, không phải kết luận trang tải chậm.</p>
        <table class="widefat striped" style="max-width:1100px">
            <thead><tr><th>Ảnh</th><th>Kích thước gốc</th><th>File gốc</th><th>Alt</th><th>Chỉnh sửa</th></tr></thead>
            <tbody>
            <?php foreach (array_slice($images, 0, 25) as $image) : ?>
                <tr>
                    <td><?php echo esc_html($image['name'] ?: ('Ảnh #' . $image['id'])); ?></td>
                    <td><?php echo esc_html($image['width'] . ' × ' . $image['height']); ?></td>
                    <td><?php echo esc_html(andam_perf_format_bytes($image['bytes'])); ?></td>
                    <td><?php echo $image['has_alt'] ? 'Có' : 'Thiếu'; ?></td>
                    <td><a href="<?php echo esc_url(admin_url('post.php?post=' . $image['id'] . '&action=edit')); ?>">Mở ảnh</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$images) : ?><tr><td colspan="5">Chưa có ảnh phù hợp trong mẫu.</td></tr><?php endif; ?>
            </tbody>
        </table>

        <h2>Việc kiểm thử tiếp theo</h2>
        <ol>
            <li>Đo Mobile tại Trang chủ, Danh sách Công thức, Chi tiết Công thức, Thực đơn, Kiến thức, Cá nhân.</li>
            <li>Trong DevTools → Network, lọc CSS/JS/Img và xác nhận chỉ file cần thiết được tải.</li>
            <li>Với ảnh đầu màn hình: kiểm tra kích thước đúng và không ép lazy-load nếu đó là ảnh LCP.</li>
            <li>Đo lại sau mỗi thay đổi; giữ nguyên phiên bản Git trước tối ưu.</li>
        </ol>
    </div>
    <?php
}
