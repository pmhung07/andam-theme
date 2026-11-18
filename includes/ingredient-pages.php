<?php
/** ĂN DẶM — 04.8A: Nguyên liệu. Không tạo taxonomy dinh dưỡng riêng. */
defined('ABSPATH') || exit;

function andam_ingredient_group_taxonomy() {
    return taxonomy_exists('ingredient_group') && is_object_in_taxonomy('ingredient', 'ingredient_group') ? 'ingredient_group' : '';
}
function andam_ingredient_group_terms() {
    $tax = andam_ingredient_group_taxonomy();
    if (!$tax) return [];
    if (function_exists('andam_get_ordered_terms')) return andam_get_ordered_terms($tax);
    $terms = get_terms(['taxonomy' => $tax, 'hide_empty' => false, 'orderby' => 'name']);
    return is_wp_error($terms) ? [] : $terms;
}
function andam_ingredient_selected_group() {
    $tax = andam_ingredient_group_taxonomy();
    if (!$tax) return 0;
    $raw = isset($_GET['ad_group']) && is_scalar($_GET['ad_group']) ? absint($_GET['ad_group']) : 0;
    if ($raw && term_exists($raw, $tax)) return $raw;
    // Mặc định hiển thị nhóm đầu tiên có dữ liệu, theo thứ tự Admin.
    foreach (andam_ingredient_group_terms() as $term) {
        $found = get_posts(['post_type'=>'ingredient','post_status'=>'publish','posts_per_page'=>1,'fields'=>'ids',
            'tax_query'=>[['taxonomy'=>$tax,'terms'=>[(int)$term->term_id],'field'=>'term_id','include_children'=>false]]]);
        if ($found) return (int)$term->term_id;
    }
    return 0;
}
function andam_ingredient_posts_in_group($group_id) {
    $tax = andam_ingredient_group_taxonomy();
    $args = ['post_type'=>'ingredient','post_status'=>'publish','posts_per_page'=>-1,'orderby'=>'title','order'=>'ASC'];
    if ($tax && $group_id) $args['tax_query'] = [[ 'taxonomy'=>$tax,'field'=>'term_id','terms'=>[$group_id], 'include_children'=>false ]];
    return get_posts($args);
}
function andam_ingredient_picture($post_id, $class = '') {
    $icon_id = function_exists('andam_entity_post_icon_id') ? absint(andam_entity_post_icon_id($post_id)) : 0;
    if ($icon_id && wp_attachment_is_image($icon_id)) return wp_get_attachment_image($icon_id, 'medium', false, ['class'=>$class,'loading'=>'lazy','alt'=>'']);
    if (has_post_thumbnail($post_id)) return get_the_post_thumbnail($post_id, 'medium', ['class'=>$class,'loading'=>'lazy','alt'=>'']);
    return '<span aria-hidden="true" class="ad-ingredient-no-image">◌</span>';
}
/** Chỉ lấy bài kiến thức được Admin liên kết đến Nguyên liệu qua quan hệ một chiều. */
function andam_ingredient_knowledge_links($ingredient_id, $limit = 8) {
    if (!function_exists('andam_db_table_names')) return [];
    global $wpdb;
    $tables = andam_db_table_names();
    $table = $tables['content_relations'] ?? '';
    if (!$table || !preg_match('/^[A-Za-z0-9_]+$/', $table)) return [];
    $ids = $wpdb->get_col($wpdb->prepare("SELECT target_post_id FROM `{$table}` WHERE source_post_id=%d AND relation_type=%s ORDER BY sort_order ASC, id ASC LIMIT %d", $ingredient_id, 'related', min(30, max(1, (int)$limit))));
    if ($wpdb->last_error || !$ids) return [];
    $result = [];
    foreach ($ids as $id) {
        $id = absint($id);
        if (get_post_type($id) === 'knowledge' && get_post_status($id) === 'publish' && !isset($result[$id])) $result[$id] = $id;
    }
    return array_values($result);
}
/** Liên kết recipe_ingredients là nguồn sự thật; không tự suy đoán nguyên liệu qua từ khóa. */
function andam_ingredient_recipes_query($ingredient_id, $page = 1) {
    global $wpdb;
    $ids = [];
    if (function_exists('andam_db_table_names')) {
        $table = andam_db_table_names()['recipe_ingredients'] ?? '';
        if ($table && preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            $ids = array_map('absint', (array) $wpdb->get_col($wpdb->prepare("SELECT DISTINCT recipe_id FROM `{$table}` WHERE ingredient_id=%d", $ingredient_id)));
            if ($wpdb->last_error) $ids = [];
        }
    }
    return new WP_Query([
        'post_type'=>'recipe','post_status'=>'publish','has_password'=>false,'posts_per_page'=>6,
        'paged'=>max(1,(int)$page),'post__in'=>$ids ?: [0],
        'orderby'=>'date','order'=>'DESC','ignore_sticky_posts'=>true,
    ]);
}
function andam_ingredient_pages_assets() {
    if (!is_post_type_archive('ingredient') && !is_singular('ingredient')) return;
    $file = '/assets/css/ingredient-pages.css';
    $path = get_template_directory() . $file;
    if (file_exists($path)) wp_enqueue_style('andam-ingredient-pages',get_template_directory_uri().$file,['andam-theme'],(string)filemtime($path));
    // Dùng lại CSS thẻ Công thức chuẩn, không tạo card khác.
    if (is_singular('ingredient')) {
        $r = '/assets/css/recipe-archive.css';
        if (file_exists(get_template_directory().$r)) wp_enqueue_style('andam-recipe-archive-cards',get_template_directory_uri().$r,['andam-ingredient-pages'],(string)filemtime(get_template_directory().$r));
        // Dùng lại giao diện nút sản phẩm chuẩn của trang Chuẩn bị.
        $prep = '/assets/css/preparation-page.css';
        if (is_file(get_template_directory().$prep)) wp_enqueue_style('andam-preparation-page',get_template_directory_uri().$prep,['andam-ingredient-pages'],(string)filemtime(get_template_directory().$prep));
        $js = '/assets/js/ingredient-pages.js';
        if (file_exists(get_template_directory().$js)) wp_enqueue_script('andam-ingredient-pages',get_template_directory_uri().$js,[],(string)filemtime(get_template_directory().$js),true);
    }
}
add_action('wp_enqueue_scripts','andam_ingredient_pages_assets',95);

/** 06.1C — đọc dữ liệu biên tập từ Core, không ghi database. */
function andam_ingredient_detail_editorial($id) {
    $data = function_exists('andam_ingredient_editorial_get') ? andam_ingredient_editorial_get($id) : [];
    return is_array($data) ? $data : [];
}
function andam_ingredient_detail_text($value) {
    return is_string($value) ? trim($value) : '';
}
function andam_ingredient_detail_public_post($id, $type) {
    $post = $id ? get_post($id) : null;
    return $post && $post->post_type === $type && $post->post_status === 'publish' && empty($post->post_password);
}
function andam_ingredient_detail_hero($id) {
    if (has_post_thumbnail($id)) return get_the_post_thumbnail($id, 'medium', ['class'=>'ad-ingredient-detail-icon']);
    return andam_ingredient_picture($id, 'ad-ingredient-detail-icon');
}
function andam_ingredient_detail_fact_icon($key) {
    $icon = function_exists('andam_polish_icon') ? andam_polish_icon('ingredient_fact_'.$key, 'ad-ingredient-fact-icon') : '';
    if ($icon) return $icon;
    $paths = [
        'start_age'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/>',
        'nutrition_highlights'=>'<path d="M20 4C8 4 4 10 5 16c6 1 13-2 15-12ZM4 21l10-10"/>',
        'allergy_notice'=>'<path d="M12 3 2 20h20L12 3Zm0 6v5m0 3v1"/>',
        'cooking_methods'=>'<path d="M4 11h16v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-7ZM2 11h20M7 7h10m-5-3v3"/>',
    ];
    return isset($paths[$key]) ? '<svg class="ad-ingredient-fact-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths[$key].'</svg>' : '';
}
function andam_ingredient_detail_render_facts($data) {
    if (!function_exists('andam_ingredient_editorial_facts_schema')) return;
    $facts = [];
    foreach (andam_ingredient_editorial_facts_schema() as $key=>$label) {
        $value = andam_ingredient_detail_text($data['facts'][$key] ?? '');
        if ($value !== '') $facts[$key] = [$label,$value];
    }
    if (!$facts) return;
    ?>
    <section class="ad-ingredient-section ad-ingredient-facts" aria-labelledby="ad-ingredient-facts-title">
        <h2 id="ad-ingredient-facts-title">Thông tin nhanh</h2>
        <dl><?php foreach ($facts as $key=>$fact) : ?>
            <div class="ad-ingredient-fact">
                <dt><span aria-hidden="true"><?php echo andam_ingredient_detail_fact_icon($key); ?></span><?php echo esc_html($fact[0]); ?></dt>
                <dd><?php echo esc_html($fact[1]); ?></dd>
            </div>
        <?php endforeach; ?></dl>
    </section>
    <?php
}
/** ID là nguồn liên kết; tên dự phòng chỉ dùng khi đối tượng không công khai. */
function andam_ingredient_detail_related($source_id, $data) {
    $items = []; $seen = [];
    foreach ((array)($data['related'] ?? []) as $row) {
        if (!is_array($row)) continue;
        $id = absint($row['ingredient_id'] ?? 0);
        if ($id === $source_id) continue;
        $public = andam_ingredient_detail_public_post($id,'ingredient');
        $url = $public ? get_permalink($id) : '';
        $name = $public ? get_the_title($id) : andam_ingredient_detail_text($row['name'] ?? '');
        if (!$name) continue;
        $key = $id ? 'id:'.$id : 'name:'.strtolower(remove_accents($name));
        if (isset($seen[$key])) continue;
        $seen[$key] = true;
        $items[] = ['id'=>$public ? $id : 0,'name'=>$name,'url'=>$url,'note'=>andam_ingredient_detail_text($row['note'] ?? '')];
    }
    return $items;
}
function andam_ingredient_detail_render_related($id, $data) {
    $items = andam_ingredient_detail_related($id, $data);
    if (!$items) return;
    $title = andam_ingredient_detail_text($data['related_title'] ?? '') ?: 'Nguyên liệu kết hợp';
    $desc = andam_ingredient_detail_text($data['related_description'] ?? '');
    ?>
    <section class="ad-ingredient-section" aria-labelledby="ad-ingredient-related-title">
        <h2 id="ad-ingredient-related-title"><?php echo esc_html($title); ?></h2>
        <?php if ($desc !== '') echo wpautop(esc_html($desc)); ?>
        <ul class="ad-ingredient-related-grid" tabindex="0" aria-label="Danh sách Nguyên liệu kết hợp">
            <?php foreach ($items as $item) : ?>
                <li class="ad-ingredient-related-item">
                    <?php if ($item['url']) : ?>
                        <a class="ad-ingredient-related-tile" href="<?php echo esc_url($item['url']); ?>">
                            <span class="ad-ingredient-related-image"><?php echo andam_ingredient_picture($item['id']); ?></span>
                            <span><?php echo esc_html($item['name']); ?></span>
                        </a>
                    <?php else : ?>
                        <span class="ad-ingredient-related-tile ad-ingredient-related-text"><?php echo esc_html($item['name']); ?></span>
                    <?php endif; ?>
                    <?php if ($item['note'] !== '') : ?><p class="ad-ingredient-related-note"><?php echo nl2br(esc_html($item['note'])); ?></p><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php
}
function andam_ingredient_detail_arrow() {
    if (!function_exists('andam_prep_arrow_icon')) return;
    ?>
    <span class="ad-ingredient-arrow" aria-hidden="true">
        <span class="ad-ingredient-arrow-expand"><?php echo andam_prep_arrow_icon('open'); ?></span>
        <span class="ad-ingredient-arrow-collapse"><?php echo andam_prep_arrow_icon('closed'); ?></span>
    </span>
    <?php
}
function andam_ingredient_detail_render_faq($data) {
    $items = [];
    foreach ((array)($data['faq'] ?? []) as $row) {
        if (!is_array($row)) continue;
        $q=andam_ingredient_detail_text($row['question'] ?? ''); $a=andam_ingredient_detail_text($row['answer'] ?? '');
        if ($q !== '' && $a !== '') $items[] = [$q,$a];
    }
    if (!$items) return;
    ?>
    <section class="ad-ingredient-section ad-ingredient-faq" aria-labelledby="ad-ingredient-faq-title">
        <h2 id="ad-ingredient-faq-title">Câu hỏi thường gặp</h2>
        <?php foreach ($items as $item) : ?>
            <details class="ad-ingredient-accordion">
                <summary><h3 class="ad-ingredient-accordion-heading"><span><?php echo esc_html($item[0]); ?></span><?php andam_ingredient_detail_arrow(); ?></h3></summary>
                <div class="ad-ingredient-accordion-content"><?php echo wpautop(esc_html($item[1])); ?></div>
            </details>
        <?php endforeach; ?>
    </section>
    <?php
}
function andam_ingredient_detail_render_references($data) {
    $items = [];
    foreach ((array)($data['references'] ?? []) as $row) {
        if (!is_array($row)) continue;
        $title=andam_ingredient_detail_text($row['title'] ?? ''); $url=andam_ingredient_detail_text($row['url'] ?? '');
        if (!$title) continue;
        if (function_exists('andam_ingredient_editorial_reference_url')) {
            $url = andam_ingredient_editorial_reference_url($url);
        } elseif (!filter_var($url,FILTER_VALIDATE_URL) || !in_array(strtolower((string)wp_parse_url($url,PHP_URL_SCHEME)),['http','https'],true)) {
            $url = '';
        }
        if (!$url) continue;
        $items[] = ['title'=>$title,'url'=>$url,'source'=>andam_ingredient_detail_text($row['source'] ?? ''),'date'=>andam_ingredient_detail_text($row['access_date'] ?? '')];
    }
    if (!$items) return;
    ?>
    <section class="ad-ingredient-section ad-ingredient-references">
        <details class="ad-ingredient-accordion">
            <summary><h2 class="ad-ingredient-accordion-heading"><span>Tài liệu tham khảo (<?php echo esc_html((string)count($items)); ?>)</span><?php andam_ingredient_detail_arrow(); ?></h2></summary>
            <div class="ad-ingredient-accordion-content"><ol>
                <?php foreach ($items as $item) : ?>
                    <li><?php if ($item['source']) : ?><strong><?php echo esc_html($item['source']); ?></strong> — <?php endif; ?>
                        <a href="<?php echo esc_url($item['url'],['http','https']); ?>" target="_blank" rel="noopener"><?php echo esc_html($item['title']); ?></a>
                        <?php if ($item['date']) : ?><small class="ad-ingredient-reference-date">Ngày kiểm tra: <?php echo esc_html($item['date']); ?></small><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol></div>
        </details>
    </section>
    <?php
}
/** Tận dụng getter Core và validator Affiliate hiện có, không tự thêm quan hệ. */
function andam_ingredient_detail_products($id) {
    if (!function_exists('andam_content_product_get_rows') || !function_exists('andam_affiliate_validate_url')) return [];
    $items = [];
    foreach ((array)andam_content_product_get_rows($id) as $row) {
        $pid = absint($row['product_id'] ?? 0);
        if (isset($items[$pid]) || !andam_ingredient_detail_public_post($pid,'affiliate_product')) continue;
        $url = andam_affiliate_validate_url(trim((string)get_post_meta($pid,'andam_affiliate_url',true)));
        if (is_wp_error($url) || !$url) continue;
        $items[$pid] = ['id'=>$pid,'url'=>$url];
    }
    return array_values($items);
}
function andam_ingredient_detail_render_products($id) {
    if (!function_exists('andam_prep_render_product')) return;
    $items = andam_ingredient_detail_products($id);
    if (!$items) return;
    ?>
    <section class="ad-ingredient-section ad-ingredient-products" aria-labelledby="ad-ingredient-products-title">
        <h2 id="ad-ingredient-products-title">Sản phẩm tham khảo</h2>
        <p class="ad-ingredient-affiliate-disclosure">Một số liên kết dưới đây là liên kết tiếp thị liên kết. Website có thể nhận hoa hồng khi ba mẹ mua hàng qua các liên kết này.</p>
        <div class="ad-ingredient-product-track" role="region" aria-label="Danh sách Sản phẩm tham khảo" tabindex="0">
            <?php foreach ($items as $item) andam_prep_render_product($id,$item); ?>
        </div>
    </section>
    <?php
}
