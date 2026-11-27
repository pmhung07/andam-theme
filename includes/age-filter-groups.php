<?php
/**
 * 06.5 — Nhóm tháng tuổi trên giao diện, độc lập với term_id trong WordPress.
 * Cấu hình đối chiếu bằng SLUG cố định; không tạo / sửa taxonomy hoặc dữ liệu đã gắn.
 */
defined('ABSPATH') || exit;

function andam_age_filter_taxonomy($post_type = 'recipe') {
    foreach (['age_month', 'age_months'] as $tax) {
        if (taxonomy_exists($tax) && is_object_in_taxonomy($post_type, $tax)) return $tax;
    }
    return '';
}

/** key ổn định trong URL/Session, label chỉ phục vụ hiển thị. */
function andam_age_filter_config() {
    return [
        'age-6'     => ['label' => '6 tháng',     'slugs' => ['6-thang']],
        'age-7'     => ['label' => '7 tháng',     'slugs' => ['7-thang']],
        'age-8'     => ['label' => '8 tháng',     'slugs' => ['8-thang']],
        'age-9'     => ['label' => '9 tháng',     'slugs' => ['9-thang']],
        'age-10-11' => ['label' => '10 - 11 tháng', 'slugs' => ['10-thang', '11-thang']],
    ];
}

/** Chỉ trả nhóm khi TẤT CẢ term cần thiết tồn tại, để không âm thầm lọc thiếu tháng. */
function andam_age_filter_groups($post_type = 'recipe') {
    $tax = andam_age_filter_taxonomy($post_type);
    if (!$tax) return [];
    $groups = [];
    foreach (andam_age_filter_config() as $key => $config) {
        $terms = [];
        foreach ($config['slugs'] as $slug) {
            $term = get_term_by('slug', $slug, $tax);
            if (!$term || is_wp_error($term)) {
                $terms = [];
                break;
            }
            $terms[] = $term;
        }
        if (!$terms) continue;
        $groups[$key] = [
            'key' => $key, 'label' => $config['label'],
            'term_ids' => array_map(static function ($term) { return (int) $term->term_id; }, $terms),
            'icon_term_id' => (int) $terms[0]->term_id,
        ];
    }
    return $groups;
}

/** Nhận group_key mới hoặc term_id cũ trong URL/Session. Không ép kiểu 'age-10-11' sang số. */
function andam_age_filter_normalize($raw, $post_type = 'recipe') {
    if (!is_scalar($raw)) return '';
    $value = trim((string) $raw);
    if ($value === '' || $value === '0') return '';
    $groups = andam_age_filter_groups($post_type);
    if (isset($groups[$value])) return $value;
    if (ctype_digit($value)) {
        foreach ($groups as $key => $group) {
            if (in_array((int) $value, $group['term_ids'], true)) return $key;
        }
    }
    return 'invalid'; // Không coi giá trị tuổi sai là Tất cả.
}

function andam_age_filter_term_ids($key, $post_type = 'recipe') {
    $groups = andam_age_filter_groups($post_type);
    return $groups[$key]['term_ids'] ?? [];
}

function andam_age_filter_legacy_ids($group) {
    return implode(',', $group['term_ids']);
}

/**
 * Nhãn tuổi cho bài viết: chỉ gộp khi CẢ tháng 10 và tháng 11 cùng được gắn.
 * Không sửa term, không suy diễn món chỉ gắn một tháng thành cả nhóm.
 * Dùng slug (không dùng tên hiển thị hoặc term_id hardcode).
 * Trả mỗi mục gồm label và term_id để tái dùng icon gốc.
 */
function andam_age_display_items($terms) {
    if (!is_array($terms) || !$terms) return [];
    $slugs = [];
    foreach ($terms as $term) {
        if (is_object($term) && isset($term->slug)) $slugs[(string) $term->slug] = true;
    }
    $combine = isset($slugs['10-thang'], $slugs['11-thang']);
    $items = [];
    $combined = false;
    foreach ($terms as $term) {
        if (!is_object($term) || !isset($term->slug, $term->name, $term->term_id)) continue;
        if ($combine && in_array($term->slug, ['10-thang', '11-thang'], true)) {
            if (!$combined) {
                $items[] = ['label' => '10 - 11 tháng', 'term_id' => (int) $term->term_id];
                $combined = true;
            }
            continue;
        }
        $items[] = ['label' => $term->name, 'term_id' => (int) $term->term_id];
    }
    return $items;
}

function andam_age_display_labels($terms) {
    return array_column(andam_age_display_items($terms), 'label');
}
