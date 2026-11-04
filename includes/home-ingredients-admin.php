<?php

defined('ABSPATH') || exit;

/**
 * Bài 04.2B — Nguyên liệu bộ lọc nhanh Trang chủ.
 */

function andam_home_curated_ingredient_ids() {
    $ids = get_option('andam_home_ingredient_ids', []);

    if (!is_array($ids)) {
        return [];
    }

    return array_values(array_unique(
        array_filter(array_map('absint', $ids))
    ));
}

function andam_home_ingredients_admin_menu() {
    add_theme_page(
        'Nguyên liệu Trang chủ',
        'Nguyên liệu Trang chủ',
        'manage_options',
        'andam-home-ingredients',
        'andam_home_ingredients_admin_page'
    );
}
add_action(
    'admin_menu',
    'andam_home_ingredients_admin_menu'
);

function andam_home_ingredients_admin_page() {
    if (!current_user_can('manage_options')) {
        wp_die('Bạn không có quyền truy cập.');
    }

    $selected_ids = andam_home_curated_ingredient_ids();

    $all = get_posts([
        'post_type'      => 'ingredient',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ]);

    $by_id = [];

    foreach ($all as $ingredient) {
        $by_id[(int) $ingredient->ID] = $ingredient;
    }

    $selected = [];

    foreach ($selected_ids as $id) {
        if (isset($by_id[$id])) {
            $selected[] = $by_id[$id];
            unset($by_id[$id]);
        }
    }

    // Những nguyên liệu chưa chọn được đặt phía sau.
    $remaining = array_values($by_id);

    ?>
    <div class="wrap" id="andam-home-ingredients-admin">
        <h1>Nguyên liệu hiển thị Trang chủ</h1>

        <p>
            Chọn những Nguyên liệu muốn hiển thị trong
            bộ lọc nhanh. Dùng nút Lên/Xuống để sắp xếp.
        </p>

        <?php if (
            isset($_GET['saved']) &&
            $_GET['saved'] === '1'
        ) : ?>
            <div class="notice notice-success inline">
                <p>Đã lưu danh sách Nguyên liệu.</p>
            </div>
        <?php endif; ?>

        <form
            id="andam-home-ingredients-form"
            method="post"
            action="<?php echo esc_url(
                admin_url('admin-post.php')
            ); ?>"
        >
            <input
                type="hidden"
                name="action"
                value="andam_save_home_ingredients"
            >

            <?php wp_nonce_field(
                'andam_save_home_ingredients'
            ); ?>

            <p>
                <label for="andam-ingredient-admin-search">
                    <strong>Tìm Nguyên liệu</strong>
                </label>
            </p>

            <p>
                <input
                    type="search"
                    id="andam-ingredient-admin-search"
                    class="regular-text"
                    placeholder="Nhập tên Nguyên liệu..."
                    autocomplete="off"
                >
            </p>

            <table class="widefat striped"
                   style="max-width:850px;">
                <thead>
                    <tr>
                        <th style="width:70px;">Chọn</th>
                        <th>Nguyên liệu</th>
                        <th style="width:165px;">Thứ tự</th>
                    </tr>
                </thead>

                <tbody id="andam-ingredient-admin-rows">
                    <?php foreach (
                        array_merge($selected, $remaining)
                        as $ingredient
                    ) : ?>
                        <?php
                        $checked = in_array(
                            (int) $ingredient->ID,
                            $selected_ids,
                            true
                        );
                        ?>

                        <tr class="andam-ingredient-admin-row">
                            <td>
                                <input
                                    type="checkbox"
                                    class="andam-ingredient-admin-check"
                                    name="ingredient_ids[]"
                                    value="<?php echo esc_attr(
                                        (string) $ingredient->ID
                                    ); ?>"
                                    <?php checked($checked); ?>
                                >
                            </td>

                            <td>
                                <strong class="andam-ingredient-admin-name">
                                    <?php echo esc_html(
                                        $ingredient->post_title
                                    ); ?>
                                </strong>
                            </td>

                            <td>
                                <button type="button"
                                        class="button andam-ingredient-up">
                                    ↑ Lên
                                </button>

                                <button type="button"
                                        class="button andam-ingredient-down">
                                    ↓ Xuống
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <p class="description">
                Thứ tự các Nguyên liệu được đánh dấu chọn
                sẽ là thứ tự hiển thị trên Trang chủ.
                Nguyên liệu chưa chọn không xuất hiện
                trong bộ lọc nhanh.
            </p>

            <?php submit_button('Lưu Nguyên liệu Trang chủ'); ?>
        </form>
    </div>
    <?php
}

/**
 * Xác thực và lưu thứ tự các ID.
 */
function andam_home_ingredients_admin_save() {
    if (!current_user_can('manage_options')) {
        wp_die('Bạn không có quyền lưu.');
    }

    check_admin_referer(
        'andam_save_home_ingredients'
    );

    $raw = isset($_POST['ingredient_ids'])
        ? wp_unslash($_POST['ingredient_ids'])
        : [];

    if (!is_array($raw)) {
        wp_die('Dữ liệu Nguyên liệu không hợp lệ.');
    }

    if (count($raw) > 500) {
        wp_die('Danh sách Nguyên liệu quá dài.');
    }

    $ids = [];

    foreach ($raw as $value) {
        if (!is_scalar($value)) {
            wp_die('ID Nguyên liệu không hợp lệ.');
        }

        $id = absint($value);

        if (!$id) {
            continue;
        }

        if (
            get_post_type($id) !== 'ingredient' ||
            get_post_status($id) !== 'publish'
        ) {
            wp_die('Có Nguyên liệu không hợp lệ.');
        }

        if (!in_array($id, $ids, true)) {
            $ids[] = $id;
        }
    }

    update_option(
        'andam_home_ingredient_ids',
        $ids,
        false
    );

    wp_safe_redirect(
        add_query_arg(
            'saved',
            '1',
            admin_url(
                'themes.php?page=andam-home-ingredients'
            )
        )
    );

    exit;
}
add_action(
    'admin_post_andam_save_home_ingredients',
    'andam_home_ingredients_admin_save'
);

/**
 * Chỉ tải JS tại trang cấu hình Nguyên liệu.
 */
function andam_home_ingredients_admin_assets($hook) {
    if ($hook !== 'appearance_page_andam-home-ingredients') {
        return;
    }

    $file = '/assets/js/home-ingredients-admin.js';
    $path = get_template_directory() . $file;

    if (!file_exists($path)) {
        return;
    }

    wp_enqueue_script(
        'andam-home-ingredients-admin',
        get_template_directory_uri() . $file,
        [],
        (string) filemtime($path),
        true
    );
}
add_action(
    'admin_enqueue_scripts',
    'andam_home_ingredients_admin_assets'
);
