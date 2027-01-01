# ANDAM Theme — hướng dẫn phát triển

Nguồn chuẩn: mã hiện hành; kiểm tra plugin Core cùng phiên bản khi thay đổi nghiệp vụ. Không tự refactor module ổn định.

- Classic theme: `functions.php` require các module `includes/`; template ở root. CSS `assets/css/`, JS `assets/js/`. Nạp tài nguyên theo trang, `filemtime` theo mẫu hiện tại. Sửa CSS nguồn thay vì thêm CSS vá.
- Nguyên liệu: `archive-ingredient.php`, `single-ingredient.php`, `includes/ingredient-pages.php`, `assets/css/ingredient-pages.css`, `assets/js/ingredient-pages.js`. `andam_ingredient_picture()` ưu tiên icon; Description dùng excerpt, content dùng WP editor. `andam_ingredient_knowledge_links()` đọc content_relations; `andam_ingredient_recipes_query()` đọc recipe_ingredients, phân trang 6; không tạo lại quan hệ này.
- Tái sử dụng `andam_recipe_archive_render_card()`; xem module archive tương ứng cho thẻ Thực đơn/Kiến thức/Cá nhân. `andam_polish_icon()` / `andam_action_icon()` cho icon chung; xem `andam_detail_product_button()` và `andam_prep_render_product()` trước khi hiển thị Affiliate. Không tạo bộ icon riêng nếu đã có.
- Backend editorial getter: `andam_ingredient_editorial_get()` (Core). Kiểm tra function_exists trước khi gọi để tương thích phiên bản cũ; render PHP phía server, ẩn section rỗng. Related chỉ link post ingredient publish không password, permalink động; fallback text. FAQ HTML sẵn, accordion accessible; References link HTTP(S), target blank rel noopener. Affiliate sponsored noopener và công bố tiếp thị. Không thêm FAQ schema riêng hoặc Content Analysis API.
- Mobile-first, một H1, H2/H3 theo cấp; không thay đổi session filter khi nút chỉ điều hướng. Content Design System và Block Patterns thực hiện ở 06.1D/E, chưa thêm trong 06.1B. Giữ cache cá nhân/Bookmark an toàn.
- Các CSS cũ `recipe-action-fix.css`, `personal-polish.css` còn được functions.php enqueue có điều kiện; rà từng rule và phụ thuộc trước khi hợp nhất, không xóa trong đợt feature này. SEO modules `seo-technical.php`, `seo-content.php` cần phối hợp Rank Math để tránh trùng output; không thay chính sách index tự động.
- Local → test → commit → push → deploy; không sửa trực tiếp production. Lint không thay integration test; kiểm tra mobile/desktop, regression và CDN purge sau rollout.

## 06.1C — Nguyên liệu chi tiết
- `andam_ingredient_detail_editorial()` là adapter chỉ đọc getter Core; không lưu dữ liệu ở Theme. Hero ưu tiên thumbnail, fallback icon. Giữ vị trí Knowledge sau Quick Facts, trước Content. Các liên kết Related Ingredients lấy permalink hiện hành từ ID và chỉ dùng tên dự phòng nếu không công khai.
- FAQ và References dùng HTML details/summary, tất cả mặc định đóng, không gọi AJAX. Icon mở/đóng dùng `andam_prep_arrow_icon()`; bốn icon Quick Facts dùng `andam_polish_icon('ingredient_fact_' . $key)` với SVG fallback.
- Affiliate dùng `andam_content_product_get_rows()` và `andam_affiliate_validate_url()` của Core; chỉ sản phẩm publish không password, thứ tự Admin. `andam_prep_render_product($source_id, $product = null)` hỗ trợ render sản phẩm đã kiểm tra, lời gọi một tham số giữ nguyên; CSS chuẩn lấy từ preparation-page.css. Không chỉnh nghiệp vụ trang Chuẩn bị.
- Giữ renderer Công thức và phân trang 6; nút khám phá không ghi session filter. Không xuất section rỗng. Content Design System/Patterns vẫn dành cho 06.1D/E.

## 06.1C.1 — Tinh chỉnh Nguyên liệu
- Line-height chuẩn đã chốt: 1.25; paragraph trong Content Nguyên liệu margin-bottom 5px. Áp dụng trong CSS nguồn module, giữ các thẻ Công thức dùng chung; mang quy chuẩn này vào Content Design System 06.1D. Related Ingredients và Sản phẩm tham khảo cuộn ngang khi nhiều item, giữ permalink động và renderer Affiliate dùng chung; không thay đổi Trang Chuẩn bị. FAQ và References chỉ hiện khi có dữ liệu hợp lệ đã lưu.

## 06.1D — Content Design System
- Nguồn CSS duy nhất cho vùng WordPress Content của Nguyên liệu (`.ad-ingredient-detail-content`), Kiến thức (`.ad-knowledge-detail-body`), Công thức (`.ad-detail-richtext`): `assets/css/content-design.css`, enqueue có điều kiện trong `andam_theme_enqueue()` (filemtime). Không thêm rule typography trùng vào CSS module. Scope không bao gồm Description, Quick Facts, FAQ, card, metadata hoặc carousel.
- Nunito 16px Mobile/17px Desktop, line-height 1.25, paragraph margin-bottom 5px, H2 22px/H3 18px, caption 13px, link #59602c. Đây là quy chuẩn vùng nội dung dài, không phải reset toàn website.
- Native Gutenberg blocks: Media & Text + class `ad-content-media` giữ 30:70 ảnh/text (hỗ trợ ảnh phải); <=340px chuyển ảnh trên, text dưới. Image + `ad-content-full` rộng vùng nội dung, Group + `ad-content-note`, Table + `ad-content-table-wide` nếu cần cuộn ngang. Không thay đổi markup dữ liệu đã lưu, không ép mọi Media & Text thành 30:70. 06.1E sẽ đăng ký Patterns và kiểm tra preview Editor. Không dùng custom HTML nếu block chuẩn đáp ứng được.
- Trong Công thức, tiêu đề section H2 gốc dùng selector con trực tiếp, để H2 bên trong Content nhận CSS chung; không thay đổi các nghiệp vụ đã test. Kiểm tra Mobile/PC và nút/section ngoài Content sau cập nhật.


## 06.1E — ANDAM Block Patterns
- Theme module `includes/content-patterns.php` registers six native, unsynced insertion patterns on `init`, category `andam-content`, restricted to ingredient/knowledge/recipe. No custom blocks, automatic insertion, post migration, or extra JS.
- Media & Text uses class `ad-content-media`, 30% native width, no native mobile stacking (ACDS handles <=340px); image `ad-content-full`, note `ad-content-note`, table `ad-content-table-wide`. Images start empty, editor chooses Media Library or upload; replace all example text before publishing.
- `block_editor_settings_all` reuses `content-design.css` with scope replaced by editor content/preview roots for the three CPTs; no standalone editor stylesheet or loading external fonts specifically for preview. Frontend remains authoritative; verify Gutenberg block validation, iframe/non-iframe preview and Rank Math coexistence in Local.
- Patched files must be based on latest committed source; keep pattern names stable. Existing inserted patterns are independent native blocks; changes to pattern template affect only future insertions; CSS changes affect existing content that retains class.

## 06.1E.1 — Editor alignment and ingredient refinements
- Editor-only alignment for root ANDAM patterns stays in `includes/content-patterns.php` as the existing settings.styles integration. Match normal editor content width (global content-size or 840px classic fallback), center blocks; no frontend geometry changes. New Media & Text patterns no longer set alignwide; existing posts are not migrated, editor selector also covers existing alignwide patterns.
- References accordion uses dashed 1px #cdcdcd border; FAQ retains old style. Ingredient-only affiliate carousel uses minimum 176px cards, 3-line title clamp and single-line CTA. Long disclosure replaced by compact visible commission disclosure alongside heading; sponsored link attributes and shared renderer unchanged.

## 06.1F — Editor native pattern containment
- Scope editor geometry to the three editorial CPT canvases in `includes/content-patterns.php`; root native and ANDAM blocks share the normal content width (global content-size or 840px classic fallback). Wide/full root blocks are constrained in the editor intentionally; nested wide/full blocks stay within their parent. Saved alignment attributes, frontend stylesheet, and pattern registration are unchanged. Do not hide editor overflow globally, or override inserter previews. Verify real Gutenberg before deploy.
- Production rollout is code-only: clean repositories, backup live DB outside webroot, record both commit hashes, fast-forward Core then Theme, verify, purge cache/CDN. Never import Local DB or uploads into Production; keep index/noindex unchanged.

## 06.2 — Pre-index polish (23/11/2026)
- Front-page heading and preparation label copy are editorial, not new data. Home knowledge list is text-only (no featured images); archive/detail knowledge cards remain unchanged.
- Mobile homepage typography: H1 23px, section H2 21px; preparation title line-height 1.4. Header slogan 1.15; logo width 48px. Use responsive rules rather than assuming every screen shares one width.
- Recipe archive ingredient dropdowns list only terms of ingredient_group; published ungrouped ingredients remain valid content but receive no synthetic “Chưa phân nhóm” dropdown.
- Recipe detail equipment cards display linked published Affiliate product's own title when a valid product exists; fallback equipment title if no valid Affiliate product is assigned. Destination remains equipment detail; CTA uses existing Affiliate URL.
- `includes/seo-technical.php`: noindex ONLY equipment and meal_plan CPT archive routes, not CPT singles. Maintain compatible `wp_robots` and Rank Math robots hooks; verify actual page source and sitemap behavior before lifting global noindex.
- Footer publishes links to existing WordPress Pages `gioi-thieu` and `mien-tru-trach-nhiem` only when published; do not create duplicate CPT records. Code deploy only, no database overwrite.

## 06.4 — Chuẩn hóa Trang Chuẩn bị / Dụng cụ / Danh sách Kiến thức
- Accordion Trang Chuẩn bị chỉ hiển thị Excerpt biên tập thủ công (`post_excerpt`), nối dấu `…` và liên kết “Xem chi tiết” bằng permalink hiện tại; không render toàn bộ `post_content`. Không ảnh hưởng danh sách Kiến thức và sản phẩm Affiliate gắn bên dưới.
- `equipment` dùng template `singular.php` cùng lớp `.ad-detail-richtext` và enqueue `content-design.css` để thống nhất nhịp H2/H3, p, line-height 1.25, margin p 5px. Giữ template chung cho các CPT khác.
- `.ad-knowledge-list` ở archive và taxonomy một cột trên mọi breakpoint; giữ card và logic AJAX/pagination hiện hành.

## 06.5 — Age Filter Groups (27/11/2026)
- `includes/age-filter-groups.php` is the single source of truth for visible age groups. Stable URL/Session keys `age-6`, `age-7`, `age-8`, `age-9`, `age-10-11`; labels are display-only. Group members are resolved from `age_month` term slugs, never hard-coded term IDs, because Local and Production IDs may differ.
- `age-10-11` maps to existing `10-thang` OR `11-thang`. Do not rename/remove terms, infer suitability, auto-tag recipe/meal_plan, change their single-page age labels, or create a new taxonomy. UI has five choices; all current age data stays granular.
- Common mapping is used by Home quick filter, Recipe archive (initial GET, AJAX, selected chips, pagination), Home session summary, Home meal tiles, Meal-plan archive, and Recipe-detail session suggestions. The sessionStorage key remains `andam_recipe_filters_v1`; numeric term IDs from old browser sessions/links are accepted and normalized to the new group key. Unknown nonempty age values return no results instead of silently showing all.
- If one mapped term is missing, suppress that group; never show partial 10–11 queries. Confirm slugs on Production before deploy: `6-thang`, `7-thang`, `8-thang`, `9-thang`, `10-thang`, `11-thang`.
- Future 12–17 or 18–23 groups should be added by extending the configuration *after* deciding the data granularity. Avoid overlapping labels and altering the existing taxonomy as a side effect of UI changes.


## 06.6 — Quy chuẩn trước Index (2026-11-30)
- Vùng nội dung tối đa 768px; header/footer có background full viewport nhưng nội dung theo `.ad-container`.
- Điều hướng nhanh ẩn mục Thực đơn tạm thời; không thay đổi CPT, archive hay URL Thực đơn.
- Banner ba mẹ mới sử dụng option `andam_home_intro_knowledge`, mặc định `0` = không hiển thị. Admin chọn trong Appearance > Kiến thức nổi bật (cùng trang với bài nổi bật hiện tại, nhưng hai lựa chọn độc lập). Chỉ cho phép `knowledge` publish.
- Trang chủ mục Chuẩn bị phải tái sử dụng `andam_prep_checklist($tab)` và `andam_prep_entity_icon($id)`, cùng nguồn checklist và equipment_group của trang Chuẩn bị. Tối đa 3 mục/tab; liên kết thêm dùng `andam_prep_page_url()`.
- Danh sách Kiến thức Trang chủ không trùng bài đã chọn trong banner; các tiêu chí lấy bài còn lại giữ như cũ.
- Nút Play dùng SVG đơn sắc, không dùng ký tự `▶` vì iOS có thể biến thành emoji màu.
- Text biên tập trong bảng không cắt đôi một từ bằng overflow-wrap:anywhere; bảng cuộn ngang nếu cần.

## 06.8 — Typography and WordPress table wrapping (2026-12-01)
- `assets/css/content-design.css` is the single editorial typography source for `.ad-knowledge-detail-body`, `.ad-ingredient-detail-content`, and `.ad-detail-richtext` (also used by equipment singular). Nunito 18px/1.5, paragraph margin-bottom 15px, H2 21px/1.45, H3 20px/1.3; keep these scoped away from the structured Admin-generated cards, FAQ and metadata.
- WordPress native `.wp-block-table table` MUST NOT use `min-width:max-content`: tables should fit available width and wrap at spaces. Cells use `word-break:normal`, `overflow-wrap:normal`, `hyphens:none` so a word like `Protein` is not cut in half. Users opt into intentional horizontal scroll only via the `ad-content-table-wide` pattern/class (`min-width:560px`). WordPress Editor uses the shared stylesheet mapping, so keep these in the source file.
- Knowledge headings/excerpt/related-header geometry live in `knowledge-detail.css`; recipe title, metadata, equipment card and related text live in `recipe-detail.css`; recipe archive card font sizes in `recipe-archive.css`. Generic page H1/footer in `style.css`, ingredient archive tile and H1 in `ingredient-pages.css`, homepage introduction border in `home-layout.css`.
- 06.8 typographic changes do not require PHP, Core, migrations or post-content rewrites. Test 320/375/390px and Desktop with genuine long article tables, WordPress blocks, equipment articles, cards, affiliate CTA and sidebar layouts before deploying. If one unbreakable token is wider than the entire table, a local scroll can still be necessary; do not reintroduce breaking inside ordinary words.

## 06.8.1 — Các quy tắc trình bày mới
- Bảng Gutenberg mặc định ngắt dòng ở khoảng trắng, không ngắt từ đơn trong ô có `has-fixed-layout`; chỉ Pattern bảng rộng mới cuộn ngang theo thiết kế.
- WordPress Accordion có đường kẻ phân cách dưới mỗi khối.
- Các khối điều hướng **Bài viết liên quan / Công thức liên quan / Gợi ý công thức** dùng phần tử văn bản có class riêng, không tạo thêm H2/H3; renderer card chung chỉ bỏ heading ở context liên quan.
- Tiêu đề gợi ý bài Kiến thức tại Trang chủ cũng là liên kết đến bài đã chọn.
- Không tự sinh H2 Hướng dẫn cách làm trong Công thức; biên tập viên thêm H2 trong post_content.

## 06.9 — Popup Nguyên liệu dùng chung
- Các vị trí mở popup +N từ Trang chủ, Công thức archive, gợi ý Công thức trên trang chi tiết và trang Cá nhân sử dụng cùng component `includes/ingredient-popover.php`, `assets/js/ingredient-popover.js`, `assets/css/ingredient-popover.css`. Script chung bắt sự kiện click ở capture phase để không chạy trùng handler cũ; về sau nếu refactor các handler cũ thì chỉ xóa khi đã kiểm thử toàn tuyến.
- Markup thẻ Công thức trong `includes/recipe-archive.php` và Home trong `includes/home-recipes.php` gắn `data-ad-ingredient-id` ở nhãn thuộc template ẩn; không thay đổi dữ liệu quan hệ recipe_ingredients.
- Chỉ tải Excerpt và SEO Title qua AJAX **khi** chọn một Nguyên liệu trong popup. Endpoint chỉ trả dữ liệu ingredient publish, không có password, permalink gốc do WordPress tạo. Rank Math meta title dùng làm anchor khi là chuỗi tĩnh, fallback tên gốc; không ghi hoặc thay đổi SEO metadata.
- Popup tự giới hạn kích thước trong viewport, có danh sách nhãn → xem nhanh → quay lại, không mở tab mới. Navigation History: sessionStorage per-tab chỉ ghi khi click “Chi tiết”; khi back, tìm trigger bằng recipe ID và khôi phục popup và trang xem nhanh khi kết quả AJAX đã có. Đóng popup xóa state đã lưu.
- Không chỉnh sửa database, Core hay các bộ lọc. Kiểm thử riêng 320px / 375px / 390px / Desktop, Ajax, popup AJAX sau khi lọc, Quay lại qua History, browser bfcache, scroll và popup đa dạng nguyên liệu.

## 06.12 — ANDAM Table of Contents
- Shared shell in header.php inside main .ad-container; module includes/table-of-contents.php is enabled only for readable recipe, knowledge, ingredient and equipment singles. CSS/JS enqueue via filemtime; no Core, database, post migration or Rank Math modification.
- JS scans allowlisted H2/H3 in the actual rendered article (including PHP-generated editorial sections), not cards, affiliate products, navigation or hidden content. Add data-ad-toc-exclude or .ad-toc-exclude to opt out individual headings/sections. Preserve existing unambiguous anchors and generate deterministic IDs with ad-toc- prefix and numeric suffix when needed. If fewer than two headings, keep shell hidden.
- Native anchor navigation, 44px minimum sticky toggle, 768px site column, overlay dropdown, scroll-margin offset including WordPress toolbar when fixed, close on select/outside/Escape; no scroll listener, no changes to header/footer or session filters. TOC is client-rendered; no JS means no TOC, and Rank Math may not recognize its editor check. Verify Local on all four CPTs, 320/375/390px and desktop, plus admin toolbar, long headings, duplicate anchors, direct links, reduced motion, popup/video and CDN cache.

## 06.13B — Knowledge metadata UI
- Shared renderer `andam_knowledge_render_metadata($id, $groups)` in includes/knowledge-detail.php emits independent topic, tag and age rows. Single and card place topic before excerpt, tags/age after; omit empty groups. Use real term links for topic/tag, plain age labels (no combined-term archive link). All assigned values are shown; no combined limit or inferred age.
- Age labels are chronological and reuse andam_age_display_labels; merge 10 and 11 only when both terms are assigned, never create 12-thang or modify Session/URL filters.
- Scoped knowledge-metadata.css enqueued via filemtime on knowledge detail/archive/topic, meal_plan detail and personal bookmarks. Existing meal fallback uses the compatibility wrapper; no new headings, TOC changes, queries for related content, archive/SEO or DB changes. Future tag archive/recipe-related UI should enqueue this stylesheet when using the shared card.

## 06.13C — Editorial related content
- `includes/related-content.php` centralizes recommendations on published recipe and knowledge singles. Shared native post_tag is the cross-CPT link; knowledge_topic is only a same-CPT signal. Knowledge -> knowledge: tag + topic, then tag, then topic, max 5, never fill with unrelated latest posts. Explicit source ages admit intersection or general knowledge (no assigned age); general source admits all ages.
- Knowledge -> recipe: shared tag, actual age_month intersection when specified; general knowledge allows any recipe with assigned age, max 4. Recipe -> knowledge: shared tag, overlapping age first, then age-independent knowledge, max 3; if recipe has no age, only general knowledge. A source without tags has no cross-CPT recommendations. Do not treat 10-thang and 11-thang as interchangeable; the 10–11 grouping remains display/filter-only.
- Only public published non-password-protected targets, no self or duplicate IDs, exclude knowledge already manually linked on ingredient rows. On taxonomy errors fail closed. Stable date/ID ordering within each tier, bounded queries, no database migrations or Session input. Preserve existing recipe suggestions, AJAX, saved content and manual relations.
- Reuse existing card renderers without semantic headings, load counterpart card CSS and ingredient popover on knowledge singles, omit empty sections. 06.13D owns tag archives and SEO; do not change them here.

## 06.13D — Shared native Tag archive & SEO review
- `tag.php` + `includes/tag-archive.php` own native `post_tag` HTML archives, not knowledge_topic, other taxonomy archives, RSS, or CPT archives. Preserve get_term_link, native taxonomy constraints and main-query pagination. Public published recipe/knowledge only, exclude password-protected posts, order date/ID descending, 12 results per page.
- `ad_tag_type` is a whitelisted URL-only selector (knowledge / recipe); default knowledge if a public matching article exists, otherwise recipe. Tabs are standard anchors starting on page one; pagination retains the selected type. Unsupported values cannot select other CPTs. Empty state is explicit and the other tab remains available. No Session Filter, AJAX list filtering or post/term changes.
- Existing cards, real term metadata, and ingredient popover are reused; only active card assets load. The recipe tab has no filter controls or selected ingredient state. Keep 768px site container and mobile touch targets. Do not modify taxonomy-knowledge_topic.php or its existing pagination.
- SEO is configured manually in Rank Math, not via new hooks or metadata/canonical/sitemap code: Tag archives Noindex, Follow and Sitemap OFF initially; verify both tabs and paginated URLs. Preserve existing knowledge_topic settings and prior SEO code, do not alter database v1.0. Reassess indexing when tag content is sufficiently mature.
