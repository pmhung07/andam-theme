<?php
/**
 * ĂN DẶM — Bài 05.2B: metadata và JSON-LD.
 * Không tạo canonical, sitemap, robots; những phần đó do WordPress/05.2A quản lý.
 * Tránh trùng output bằng chế độ lựa chọn và kiểm tra plugin SEO phổ biến.
 */
defined('ABSPATH') || exit;

/** Đổi sang 0 tại Công cụ > SEO nội dung khi giao SEO cho plugin. */
function andam_meta_is_enabled() {
    if (get_option('andam_meta_owner', 'theme') !== 'theme') {
        return false;
    }
    return !andam_meta_detect_seo_plugin();
}

function andam_meta_detect_seo_plugin() {
    return defined('WPSEO_VERSION')
        || defined('RANK_MATH_VERSION')
        || defined('AIOSEO_VERSION')
        || defined('SEOPRESS_VERSION')
        || defined('SLIM_SEO_VER')
        || class_exists('WPSEO_Frontend', false)
        || class_exists('RankMath', false);
}

/** Không thêm nội dung SEO ở các URL lọc mà 05.2A đặt noindex. */
function andam_meta_is_public_context() {
    if (is_admin() || wp_doing_ajax() || is_feed() || is_404() || is_search()
        || is_page('ca-nhan') || is_preview()) {
        return false;
    }
    if (function_exists('andam_seo_has_filter_query') && andam_seo_has_filter_query()) {
        return false;
    }
    if (!function_exists('andam_seo_has_filter_query')) {
        foreach (['ad_age', 'ad_meal', 'ad_texture', 'ad_ingredients', 'ad_search', 'ad_topic', 'ad_day', 'ad_prep'] as $param) {
            if (isset($_GET[$param])) return false;
        }
    }
    return is_front_page() || is_home()
        || is_singular(['recipe', 'knowledge', 'ingredient', 'meal_plan'])
        || is_post_type_archive(['recipe', 'knowledge', 'ingredient', 'meal_plan'])
        || is_tax('knowledge_topic')
        || is_page('dung-cu-va-nguyen-lieu-can-thiet');
}

function andam_meta_summary($post_id = 0) {
    if ($post_id) {
        $post = get_post($post_id);
        if (!$post || $post->post_status !== 'publish') return '';
        $source = $post->post_excerpt !== '' ? $post->post_excerpt : $post->post_content;
    } else {
        $source = get_bloginfo('description');
    }
    $source = strip_shortcodes((string) $source);
    $source = html_entity_decode(wp_strip_all_tags($source, true), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $source = trim(preg_replace('/\s+/u', ' ', $source));
    return wp_html_excerpt($source, 155, '…');
}

function andam_meta_context_title() {
    if (is_singular() || is_page()) return get_the_title(get_queried_object_id());
    if (is_tax()) return single_term_title('', false);
    if (is_post_type_archive()) return post_type_archive_title('', false);
    return get_bloginfo('name');
}

function andam_meta_context_description() {
    if (is_singular() || is_page()) return andam_meta_summary(get_queried_object_id());
    if (is_tax()) {
        $term = get_queried_object();
        return $term && isset($term->description)
            ? wp_html_excerpt(trim(wp_strip_all_tags($term->description)), 155, '…')
            : '';
    }
    if (is_post_type_archive()) {
        $obj = get_queried_object();
        if ($obj && !empty($obj->description)) return wp_html_excerpt(wp_strip_all_tags($obj->description), 155, '…');
    }
    return andam_meta_summary();
}

function andam_meta_image($post_id) {
    if (!$post_id || !has_post_thumbnail($post_id)) return '';
    $src = wp_get_attachment_image_url(get_post_thumbnail_id($post_id), 'full');
    return $src && in_array(wp_parse_url($src, PHP_URL_SCHEME), ['http', 'https'], true) ? $src : '';
}

function andam_meta_breadcrumb_items() {
    $items = [['name' => 'Trang chủ', 'url' => home_url('/')]];
    if (is_front_page()) return $items;

    $type = '';
    $label = '';
    if (is_singular()) {
        $type = get_post_type();
        $names = ['recipe' => 'Công thức', 'knowledge' => 'Kiến thức',
            'meal_plan' => 'Thực đơn', 'ingredient' => 'Nguyên liệu'];
        $label = $names[$type] ?? '';
        if ($label) {
            $archive = get_post_type_archive_link($type);
            if ($archive) $items[] = ['name' => $label, 'url' => $archive];
        }
        $items[] = ['name' => get_the_title(get_queried_object_id()), 'url' => get_permalink(get_queried_object_id())];
    } elseif (is_tax('knowledge_topic')) {
        $archive = get_post_type_archive_link('knowledge');
        if ($archive) $items[] = ['name' => 'Kiến thức', 'url' => $archive];
        $term = get_queried_object();
        $url = $term ? get_term_link($term) : '';
        if ($term && !is_wp_error($url)) $items[] = ['name' => $term->name, 'url' => $url];
    } elseif (is_post_type_archive()) {
        $items[] = ['name' => post_type_archive_title('', false), 'url' => get_post_type_archive_link(get_query_var('post_type'))];
    } elseif (is_page('dung-cu-va-nguyen-lieu-can-thiet')) {
        $id = get_queried_object_id();
        $items[] = ['name' => get_the_title($id), 'url' => get_permalink($id)];
    }
    return array_values(array_filter($items, static function($item) {
        return !empty($item['name']) && !empty($item['url']);
    }));
}

function andam_meta_breadcrumb_schema() {
    $items = andam_meta_breadcrumb_items();
    if (count($items) < 2) return null;
    $list = [];
    foreach ($items as $i => $item) {
        $list[] = ['@type' => 'ListItem', 'position' => $i + 1,
            'name' => $item['name'], 'item' => $item['url']];
    }
    return ['@type' => 'BreadcrumbList', '@id' => end($items)['url'] . '#breadcrumb', 'itemListElement' => $list];
}

/** Sử dụng dữ liệu thực tế đã hiển thị trên chi tiết Công thức, không đoán đơn vị. */
function andam_meta_recipe_ingredients($id) {
    if (!function_exists('andam_detail_ingredients_complete')) return [];
    $rows = andam_detail_ingredients_complete($id);
    if (!is_array($rows)) return [];
    $out = [];
    foreach ($rows as $row) {
        $name = trim((string) ($row->post_title ?? ''));
        if ($name === '') continue;
        $qty = trim((string) ($row->andam_quantity ?? ''));
        $out[] = $qty === '' ? $name : $qty . ' ' . $name;
    }
    return array_values(array_unique($out));
}

/** Chỉ nhận các bước ghi rõ Bước 1:, Bước 2:... trong post_content. */
function andam_meta_recipe_steps($id) {
    $post = get_post($id);
    if (!$post) return [];
    $content = (string) $post->post_content;
    $content = preg_replace('/<\/(?:p|li|div|h[1-6])\s*>/iu', "\n", $content);
    $plain = html_entity_decode(wp_strip_all_tags(strip_shortcodes($content)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $parts = preg_split('/(?=Bước\s*\d+\s*[:.\-])/iu', $plain);
    if (!is_array($parts)) return [];
    $out = [];
    foreach ($parts as $part) {
        $part = trim(preg_replace('/\s+/u', ' ', $part));
        if (!preg_match('/^Bước\s*\d+\s*[:.\-]\s*(.+)$/iu', $part, $m)) continue;
        $step = trim($m[1]);
        if ($step !== '') $out[] = ['@type' => 'HowToStep', 'text' => $step];
    }
    return $out;
}

function andam_meta_recipe_categories($id) {
    $candidate = ['meal_type', 'recipe_meal_type'];
    foreach ($candidate as $taxonomy) {
        if (!taxonomy_exists($taxonomy) || !is_object_in_taxonomy('recipe', $taxonomy)) continue;
        $terms = get_the_terms($id, $taxonomy);
        if (is_array($terms) && !is_wp_error($terms)) return implode(', ', wp_list_pluck($terms, 'name'));
    }
    return '';
}

/** Có ảnh + nguyên liệu + bước làm thì mới xuất Recipe JSON-LD. */
function andam_meta_recipe_schema($id) {
    $img = andam_meta_image($id);
    $ingredients = andam_meta_recipe_ingredients($id);
    $steps = andam_meta_recipe_steps($id);
    if (!$img || !$ingredients || !$steps) return null;
    $post = get_post($id);
    $schema = [
        '@type' => 'Recipe', '@id' => get_permalink($id) . '#recipe',
        'mainEntityOfPage' => get_permalink($id),
        'name' => get_the_title($id), 'image' => [$img],
        'recipeIngredient' => $ingredients,
        'recipeInstructions' => $steps,
        'datePublished' => get_the_date(DATE_W3C, $id),
        'dateModified' => get_the_modified_date(DATE_W3C, $id),
    ];
    $desc = andam_meta_summary($id);
    if ($desc) $schema['description'] = $desc;
    $meal = andam_meta_recipe_categories($id);
    if ($meal) $schema['recipeCategory'] = $meal;
    $author = $post ? get_the_author_meta('display_name', $post->post_author) : '';
    if ($author) $schema['author'] = ['@type' => 'Person', 'name' => $author];
    return $schema;
}

function andam_meta_article_schema($id) {
    $post = get_post($id);
    if (!$post) return null;
    $schema = [
        '@type' => 'Article', '@id' => get_permalink($id) . '#article',
        'mainEntityOfPage' => get_permalink($id),
        'headline' => get_the_title($id),
        'datePublished' => get_the_date(DATE_W3C, $id),
        'dateModified' => get_the_modified_date(DATE_W3C, $id),
    ];
    $desc = andam_meta_summary($id);
    if ($desc) $schema['description'] = $desc;
    $img = andam_meta_image($id);
    if ($img) $schema['image'] = [$img];
    $author = get_the_author_meta('display_name', $post->post_author);
    if ($author) $schema['author'] = ['@type' => 'Person', 'name' => $author];
    return $schema;
}

function andam_meta_wp_head() {
    if (!andam_meta_is_enabled() || !andam_meta_is_public_context()) return;
    $id = get_queried_object_id();
    $title = andam_meta_context_title();
    $description = andam_meta_context_description();
    $permalink = (is_singular() || is_page()) ? get_permalink($id) : '';
    $image = is_singular() ? andam_meta_image($id) : '';
    if ($description) echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
    if ($title) echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
    if ($description) echo '<meta property="og:description" content="' . esc_attr($description) . '">' . "\n";
    echo '<meta property="og:type" content="' . (is_singular() ? 'article' : 'website') . '">' . "\n";
    if ($permalink) echo '<meta property="og:url" content="' . esc_url($permalink) . '">' . "\n";
    if ($image) echo '<meta property="og:image" content="' . esc_url($image) . '">' . "\n";

    $graph = [];
    $breadcrumb = andam_meta_breadcrumb_schema();
    if ($breadcrumb) $graph[] = $breadcrumb;
    if (is_singular('recipe')) {
        $recipe = andam_meta_recipe_schema($id);
        if ($recipe) $graph[] = $recipe;
    } elseif (is_singular(['knowledge', 'ingredient'])) {
        $article = andam_meta_article_schema($id);
        if ($article) $graph[] = $article;
    }
    if ($graph) {
        echo '<script type="application/ld+json">' .
            wp_json_encode(['@context' => 'https://schema.org', '@graph' => $graph],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) .
            '</script>' . "\n";
    }
}
add_action('wp_head', 'andam_meta_wp_head', 7);

function andam_meta_admin_menu() {
    add_management_page('SEO nội dung ĂN DẶM', 'SEO nội dung ĂN DẶM',
        'manage_options', 'andam-metadata-schema', 'andam_meta_admin_page');
}
add_action('admin_menu', 'andam_meta_admin_menu');

function andam_meta_admin_page() {
    if (!current_user_can('manage_options')) wp_die('Không đủ quyền.');
    $owner = get_option('andam_meta_owner', 'theme');
    $plugin = andam_meta_detect_seo_plugin();
    ?>
    <div class="wrap">
        <h1>SEO nội dung ĂN DẶM — Bài 05.2B</h1>
        <p>Module này thêm description, Open Graph, Breadcrumb JSON-LD, Article và Recipe (khi đủ dữ liệu).</p>
        <p><strong>Không xuất:</strong> canonical, robots, sitemap, video schema, rating giả hoặc thời gian chế biến suy đoán.</p>
        <?php if ($plugin): ?>
            <div class="notice notice-warning"><p>Đã phát hiện plugin SEO phổ biến: đầu ra SEO của theme được tự động tạm ngừng để hạn chế trùng lặp.</p></div>
        <?php endif; ?>
        <?php if (isset($_GET['updated']) && $_GET['updated'] === '1'): ?>
            <div class="notice notice-success"><p>Đã lưu chế độ SEO.</p></div>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="andam_save_meta_owner">
            <?php wp_nonce_field('andam_save_meta_owner'); ?>
            <fieldset>
                <legend><strong>Đơn vị quản lý metadata và schema</strong></legend>
                <p><label><input type="radio" name="meta_owner" value="theme" <?php checked($owner, 'theme'); ?>> Theme ĂN DẶM (chỉ khi chưa dùng plugin SEO)</label></p>
                <p><label><input type="radio" name="meta_owner" value="plugin" <?php checked($owner, 'plugin'); ?>> Plugin SEO khác (tắt output của module này)</label></p>
            </fieldset>
            <?php submit_button('Lưu lựa chọn'); ?>
        </form>
        <p><strong>Trạng thái xuất:</strong> <?php echo andam_meta_is_enabled() ? 'Đang bật' : 'Đang tắt'; ?></p>
        <p>Trên từng Công thức, Recipe Schema chỉ được xuất nếu có ảnh đại diện, nguyên liệu từ bảng nghiệp vụ và các bước bắt đầu bằng “Bước 1:”, “Bước 2:”… trong nội dung.</p>
        <p>Nếu chưa phát hiện plugin SEO nhưng trang đã có schema/description do code khác sinh ra, hãy chọn chế độ Plugin SEO để tránh trùng.</p>
    </div>
    <?php
}

function andam_meta_save_owner() {
    if (!current_user_can('manage_options')) wp_die('Không đủ quyền.');
    check_admin_referer('andam_save_meta_owner');
    $owner = isset($_POST['meta_owner']) && is_string($_POST['meta_owner'])
        ? sanitize_key(wp_unslash($_POST['meta_owner'])) : '';
    if (!in_array($owner, ['theme', 'plugin'], true)) wp_die('Dữ liệu không hợp lệ.');
    update_option('andam_meta_owner', $owner, false);
    wp_safe_redirect(add_query_arg(['page' => 'andam-metadata-schema', 'updated' => '1'], admin_url('tools.php')));
    exit;
}
add_action('admin_post_andam_save_meta_owner', 'andam_meta_save_owner');
