<?php
/**
 * Bài 04.7A — Danh sách Thực đơn (server-rendered).
 * Không sửa bảng nghiệp vụ; không dùng Session Filter Công thức.
 */
defined('ABSPATH') || exit;

/** Chỉ dùng taxonomy tháng đã đăng ký cho meal_plan. */
function andam_meal_archive_age_taxonomy() {
    foreach (['age_month', 'age_months'] as $name) {
        if (taxonomy_exists($name) && is_object_in_taxonomy('meal_plan', $name)) {
            return $name;
        }
    }
    return '';
}

function andam_meal_archive_age_terms() {
    $taxonomy = andam_meal_archive_age_taxonomy();
    if (!$taxonomy) return [];
    if (function_exists('andam_get_ordered_terms')) {
        return andam_get_ordered_terms($taxonomy);
    }
    $terms = get_terms([
        'taxonomy' => $taxonomy,
        'hide_empty' => false,
        'orderby' => 'name',
        'order' => 'ASC',
    ]);
    return is_wp_error($terms) ? [] : $terms;
}

/** ID không hợp lệ không được mặc định trở thành "Tất cả". */
function andam_meal_archive_requested_age($input) {
    if (!is_array($input) || !array_key_exists('ad_age', $input)) return '';
    $raw = $input['ad_age'];
    return andam_age_filter_normalize($raw, 'meal_plan');
}

function andam_meal_archive_requested_page($input) {
    $raw = is_array($input) ? ($input['ad_mpage'] ?? 1) : 1;
    return is_scalar($raw) ? min(9999, max(1, absint($raw))) : 1;
}

function andam_meal_archive_query($age, $page) {
    $args = [
        'post_type' => 'meal_plan',
        'post_status' => 'publish',
        'posts_per_page' => 9,
        'paged' => max(1, (int) $page),
        'orderby' => 'date',
        'order' => 'DESC',
        'ignore_sticky_posts' => true,
    ];
    if ($age === 'invalid') {
        $args['post__in'] = [0];
    } elseif ($age !== '') {
        $ids = andam_age_filter_term_ids($age, 'meal_plan');
        if (!$ids) {
            $args['post__in'] = [0];
        } else {
            $args['tax_query'] = [[
                'taxonomy' => andam_meal_archive_age_taxonomy(),
                'field' => 'term_id',
                'terms' => $ids,
                'operator' => 'IN',
                'include_children' => false,
            ]];
        }
    }
    return new WP_Query($args);
}

/** Trả về term tháng theo đúng thứ tự Admin, không tự suy diễn khoảng tuổi. */
function andam_meal_archive_post_ages($post_id) {
    $tax = andam_meal_archive_age_taxonomy();
    if (!$tax) return [];
    $attached = get_the_terms($post_id, $tax);
    if (!is_array($attached) || is_wp_error($attached)) return [];
    $by_id = [];
    foreach ($attached as $term) $by_id[(int) $term->term_id] = $term;
    $sorted = [];
    foreach (andam_meal_archive_age_terms() as $term) {
        if (isset($by_id[(int) $term->term_id])) {
            $sorted[] = $term;
            unset($by_id[(int) $term->term_id]);
        }
    }
    return array_merge($sorted, array_values($by_id));
}

/** Số ngày có trong Thực đơn; chỉ đọc bảng nghiệp vụ nếu tồn tại. */
function andam_meal_archive_days_count($post_id) {
    if (!function_exists('andam_db_table_names')) return 0;
    $tables = andam_db_table_names();
    $table = $tables['meal_days'] ?? '';
    if (!$table || !preg_match('/^[A-Za-z0-9_]+$/', $table)) return 0;
    global $wpdb;
    $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
    if ($found !== $table) return 0;
    $count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM `{$table}` WHERE meal_plan_id = %d", $post_id));
    return $wpdb->last_error === '' ? max(0, (int) $count) : 0;
}

/** Icon tháng tuổi lấy trực tiếp từ termmeta đã cấu hình dùng chung. */
function andam_meal_archive_age_icon($term_id) {
    if (function_exists('andam_entity_term_icon_id')) {
        $id = absint(andam_entity_term_icon_id($term_id));
        if ($id) return wp_get_attachment_image($id, 'thumbnail', false, ['class'=>'ad-meal-age-icon','alt'=>'','loading'=>'lazy']);
    }
    $id = absint(get_term_meta($term_id, 'andam_icon_id', true));
    if ($id) return wp_get_attachment_image($id, 'thumbnail', false, ['class'=>'ad-meal-age-icon','alt'=>'','loading'=>'lazy']);
    if (function_exists('andam_polish_icon')) {
        $icon = andam_polish_icon('recipe_meta_age', 'ad-meal-age-icon');
        if ($icon) return $icon;
    }
    return function_exists('andam_ui_icon') ? andam_ui_icon('calendar') : '▦';
}

function andam_meal_archive_render_card($post_id) {
    $url = get_permalink($post_id);
    $title = get_the_title($post_id);
    $ages = andam_meal_archive_post_ages($post_id);
    $display_ages = andam_age_display_items($ages);
    $days = andam_meal_archive_days_count($post_id);
    $selected_age = andam_meal_archive_requested_age(wp_unslash($_GET));
    ?>
    <article class="ad-meal-archive-card">
        <a class="ad-meal-archive-image" href="<?php echo esc_url($url); ?>" aria-label="<?php echo esc_attr($title); ?>">
            <?php if (has_post_thumbnail($post_id)) : ?>
                <?php echo get_the_post_thumbnail($post_id, 'medium_large', ['loading'=>'lazy','decoding'=>'async']); ?>
            <?php else : ?>
                <span class="ad-meal-archive-placeholder" aria-hidden="true">☷</span>
            <?php endif; ?>
        </a>
        <div class="ad-meal-archive-copy">
            <h2><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($title); ?></a></h2>
            <?php if ($days) : ?>
                <p class="ad-meal-archive-duration">
                    <?php echo function_exists('andam_meal_detail_icon') ? andam_meal_detail_icon('duration','calendar') : ''; ?>
                    <span><?php echo esc_html(sprintf('Thực đơn %d ngày', $days)); ?></span>
                </p>
            <?php endif; ?>
            <?php if ($display_ages) : ?>
                <div class="ad-meal-archive-meta" aria-label="Tháng tuổi phù hợp">
                    <?php foreach ($display_ages as $age_item) :
                        $active = in_array((int) $age_item['term_id'], andam_age_filter_term_ids($selected_age, 'meal_plan'), true);
                    ?>
                        <span class="ad-meal-archive-age<?php echo $active ? ' is-active' : ''; ?>">
                            <?php echo andam_meal_archive_age_icon((int) $age_item['term_id']); ?>
                            <?php echo esc_html($age_item['label']); ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </article>
    <?php
}

function andam_meal_archive_enqueue() {
    if (!is_post_type_archive('meal_plan')) return;
    $file = '/assets/css/meal-plan-archive.css';
    $path = get_template_directory() . $file;
    if (!file_exists($path)) return;
    wp_enqueue_style('andam-meal-archive', get_template_directory_uri() . $file,
        ['andam-theme'], (string) filemtime($path));
}
add_action('wp_enqueue_scripts', 'andam_meal_archive_enqueue');
