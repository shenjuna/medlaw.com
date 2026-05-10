<?php
/**
 * MedLaw theme setup.
 *
 * @package MedLaw
 */

if (!defined('ABSPATH')) {
    exit;
}

function medlaw_theme_setup(): void
{
    add_theme_support('wp-block-styles');
    add_theme_support('editor-styles');
    add_editor_style('assets/css/editor.css');

    register_block_pattern_category(
        'medlaw',
        array('label' => __('MedLaw', 'medlaw'))
    );
}
add_action('after_setup_theme', 'medlaw_theme_setup');

function medlaw_enqueue_assets(): void
{
    $theme = wp_get_theme();
    $version = $theme ? $theme->get('Version') : '0.1.0';
    $home_host = wp_parse_url(home_url('/'), PHP_URL_HOST);
    $is_local_host = in_array($home_host, array('localhost', '127.0.0.1'), true);
    $style_dependencies = array();

    if (!$is_local_host) {
        $font_query = 'family=Source+Serif+4:opsz,wght@8..60,500;8..60,600;8..60,700&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap';
        $font_url = 'https://fonts.googleapis.com/css2?' . $font_query;
        wp_enqueue_style(
            'medlaw-fonts',
            $font_url,
            array(),
            null
        );
        $style_dependencies[] = 'medlaw-fonts';
    }

    wp_enqueue_style(
        'medlaw-tokens',
        get_template_directory_uri() . '/assets/css/tokens.css',
        $style_dependencies,
        $version
    );

    wp_enqueue_style(
        'medlaw-components',
        get_template_directory_uri() . '/assets/css/components.css',
        array('medlaw-tokens'),
        $version
    );

    wp_enqueue_script(
        'medlaw-case-review',
        get_template_directory_uri() . '/assets/js/case-review.js',
        array('wp-element'),
        $version,
        true
    );

    wp_enqueue_script(
        'medlaw-api-bindings',
        get_template_directory_uri() . '/assets/js/api-bindings.js',
        array(),
        $version,
        true
    );

    wp_enqueue_script(
        'medlaw-archive-sidebar-sync',
        get_template_directory_uri() . '/assets/js/archive-sidebar-sync.js',
        array(),
        $version,
        true
    );
}
add_action('wp_enqueue_scripts', 'medlaw_enqueue_assets');

function medlaw_language_attributes(string $output, string $doctype): string
{
    if (!function_exists('pll_current_language')) {
        return $output;
    }

    $slug = sanitize_key((string) pll_current_language('slug'));
    if ($slug === 'zh') {
        $lang = 'zh-CN';
    } elseif ($slug === 'en') {
        $lang = 'en-US';
    } else {
        return $output;
    }

    $dir = is_rtl() ? 'rtl' : 'ltr';
    return sprintf('lang="%s" dir="%s"', esc_attr($lang), esc_attr($dir));
}
add_filter('language_attributes', 'medlaw_language_attributes', 20, 2);

function medlaw_output_hreflang_links(): void
{
    if (is_admin()) {
        return;
    }

    // Polylang already renders language alternates and WordPress core emits canonicals.
    // Avoid duplicate or conflicting head metadata when the multilingual stack is active.
    if (function_exists('pll_the_languages')) {
        return;
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
    $path = wp_parse_url($request_uri, PHP_URL_PATH);
    $path = is_string($path) ? $path : '/';

    $en_path = $path;
    $zh_path = $path;

    if (str_starts_with($path, '/zh/')) {
        $en_path = '/' . ltrim(substr($path, 4), '/');
        $zh_path = $path;
    } elseif (str_starts_with($path, '/en/')) {
        $en_path = $path;
        $zh_path = '/zh/' . ltrim(substr($path, 4), '/');
    } else {
        $en_path = $path;
        $zh_path = '/zh/' . ltrim($path, '/');
    }

    $en_url = home_url($en_path);
    $zh_url = home_url($zh_path);

    echo '<link rel="alternate" hreflang="en" href="' . esc_url($en_url) . "\" />\n";
    echo '<link rel="alternate" hreflang="zh" href="' . esc_url($zh_url) . "\" />\n";
    echo '<link rel="alternate" hreflang="x-default" href="' . esc_url($en_url) . "\" />\n";
}
add_action('wp_head', 'medlaw_output_hreflang_links', 5);

function medlaw_output_site_icons(): void
{
    if (function_exists('has_site_icon') && has_site_icon()) {
        return;
    }

    $base = trailingslashit(get_template_directory_uri()) . 'assets/brand/';
    $icon_svg = $base . 'medlaw-icon.svg';
    $favicon_32 = $base . 'favicon-32x32.png';
    $apple_touch = $base . 'apple-touch-icon.png';
    $icon_512 = $base . 'medlaw-icon-512.png';

    echo '<link rel="icon" type="image/svg+xml" href="' . esc_url($icon_svg) . "\" />\n";
    echo '<link rel="icon" type="image/png" sizes="32x32" href="' . esc_url($favicon_32) . "\" />\n";
    echo '<link rel="apple-touch-icon" sizes="180x180" href="' . esc_url($apple_touch) . "\" />\n";
    echo '<link rel="icon" type="image/png" sizes="512x512" href="' . esc_url($icon_512) . "\" />\n";
}
add_action('wp_head', 'medlaw_output_site_icons', 2);
add_action('login_head', 'medlaw_output_site_icons', 2);

function medlaw_current_language_slug(): string
{
    if (function_exists('pll_current_language')) {
        $slug = sanitize_key((string) pll_current_language('slug'));
        if ($slug !== '') {
            return $slug;
        }
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
    $path = wp_parse_url($request_uri, PHP_URL_PATH);
    if (is_string($path) && ($path === '/zh' || str_starts_with($path, '/zh/'))) {
        return 'zh';
    }

    $locale = function_exists('determine_locale') ? (string) determine_locale() : (string) get_locale();
    if (str_starts_with(strtolower($locale), 'zh')) {
        return 'zh';
    }

    return 'en';
}

function medlaw_footer_disclaimer_content(?string $slug = null): array
{
    $language = $slug ? sanitize_key($slug) : medlaw_current_language_slug();

    if ($language === 'zh') {
        return array(
            'heading' => '重要法律声明',
            'body' => '本网站内容仅供一般信息参考，不构成法律意见。提交信息本身不会自动形成律师与当事人关系。',
        );
    }

    return array(
        'heading' => 'Important Legal Notice',
        'body' => 'This website is for general informational purposes only and does not constitute legal advice. Submitting information does not create an attorney-client relationship.',
    );
}

function medlaw_footer_disclaimer_block_shortcode(array $atts = array()): string
{
    $atts = shortcode_atts(
        array(
            'context' => 'footer',
        ),
        $atts,
        'medlaw_footer_disclaimer_block'
    );

    $context = sanitize_key((string) $atts['context']);
    $content = medlaw_footer_disclaimer_content();
    if ($context === 'inline') {
        return sprintf(
            '<p class="has-small-font-size">%s</p>',
            esc_html($content['body'])
        );
    }

    return sprintf(
        '<h4 id="medlaw-footer-disclaimer-heading">%s</h4><p>%s</p>',
        esc_html($content['heading']),
        esc_html($content['body'])
    );
}
add_shortcode('medlaw_footer_disclaimer_block', 'medlaw_footer_disclaimer_block_shortcode');

function medlaw_localized_url(string $path = '', ?string $slug = null): string
{
    $language = $slug ? sanitize_key($slug) : medlaw_current_language_slug();
    $normalized = ltrim($path, '/');
    $normalized = untrailingslashit($normalized);

    if (function_exists('pll_home_url')) {
        if ($normalized !== '' && function_exists('pll_get_post')) {
            $page = get_page_by_path($normalized, OBJECT, 'page');
            if ($page instanceof WP_Post) {
                $translated_id = (int) pll_get_post((int) $page->ID, $language);
                if ($translated_id > 0) {
                    $translated_url = get_permalink($translated_id);
                    if (is_string($translated_url) && $translated_url !== '') {
                        return $translated_url;
                    }
                }
            }
        }

        $base = pll_home_url($language);
        if (is_string($base) && $base !== '') {
            $base = trailingslashit($base);
            return $normalized === '' ? $base : $base . $normalized;
        }
    }

    if ($language === 'zh') {
        return $normalized === '' ? trailingslashit(home_url('/zh/')) : home_url('/zh/' . $normalized);
    }

    return $normalized === '' ? trailingslashit(home_url('/')) : home_url('/' . $normalized);
}

/**
 * @return array<int, array{label:string,url:string}>
 */
function medlaw_main_nav_items(?string $slug = null): array
{
    $language = $slug ? sanitize_key($slug) : medlaw_current_language_slug();
    $labels = $language === 'zh'
        ? array(
            'home' => '首页',
            'product' => '产品',
            'injury' => '伤害',
            'litigation' => '诉讼',
            'topic' => '专题',
            'update' => '更新',
            'about' => '关于',
        )
        : array(
            'home' => 'Home',
            'product' => 'Products',
            'injury' => 'Injuries',
            'litigation' => 'Litigations',
            'topic' => 'Topics',
            'update' => 'Updates',
            'about' => 'About',
        );

    return array(
        array('label' => $labels['home'], 'url' => medlaw_localized_url('', $language)),
        array('label' => $labels['product'], 'url' => medlaw_localized_url('product', $language)),
        array('label' => $labels['injury'], 'url' => medlaw_localized_url('injury', $language)),
        array('label' => $labels['litigation'], 'url' => medlaw_localized_url('litigation', $language)),
        array('label' => $labels['topic'], 'url' => medlaw_localized_url('topic', $language)),
        array('label' => $labels['update'], 'url' => medlaw_localized_url('update', $language)),
        array('label' => $labels['about'], 'url' => medlaw_localized_url('about', $language)),
    );
}

function medlaw_main_nav_shortcode(): string
{
    $items = medlaw_main_nav_items();

    $request_uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
    $request_path = wp_parse_url($request_uri, PHP_URL_PATH);
    $request_path = is_string($request_path) ? untrailingslashit($request_path) : '';
    if ($request_path === '') {
        $request_path = '/';
    }

    $html = '<nav class="items-justified-center no-wrap medlaw-main-nav wp-block-navigation is-content-justification-center is-nowrap is-layout-flex" aria-label="Primary">';
    $html .= '<ul class="wp-block-navigation__container items-justified-center no-wrap medlaw-main-nav wp-block-navigation">';

    foreach ($items as $item) {
        $item_path = wp_parse_url($item['url'], PHP_URL_PATH);
        $item_path = is_string($item_path) ? untrailingslashit($item_path) : '';
        if ($item_path === '') {
            $item_path = '/';
        }

        $is_current = $item_path === $request_path;
        $item_classes = 'wp-block-navigation-item wp-block-navigation-link';
        if ($is_current) {
            $item_classes .= ' current-menu-item';
        }

        $aria_current = $is_current ? ' aria-current="page"' : '';

        $html .= '<li class="' . esc_attr($item_classes) . '">';
        $html .= '<a class="wp-block-navigation-item__content" href="' . esc_url($item['url']) . '"' . $aria_current . '><span class="wp-block-navigation-item__label">' . esc_html($item['label']) . '</span></a>';
        $html .= '</li>';
    }

    $html .= '</ul>';
    $html .= '</nav>';

    return $html;
}
add_shortcode('medlaw_main_nav', 'medlaw_main_nav_shortcode');

function medlaw_knowledge_sidebar_copy(string $language): array
{
    if ($language === 'zh') {
        return array(
            'nav_heading' => '相关业务导航',
            'topic_heading' => '热门专题',
            'search_heading' => '快速检索',
            'search_label' => '检索知识中心',
            'search_placeholder' => '输入关键词',
            'search_button' => '搜索',
            'cta_heading' => '需要一对一案件评估？',
            'cta_text' => '通过保密流程提交基础信息，系统将引导你完成下一步。',
            'cta_button' => '免费案件评估',
            'snapshot_heading' => '页面要点',
            'snapshot_loading' => '正在载入要点信息。',
            'related_heading' => '相关文章',
            'related_loading' => '正在载入相关文章。',
            'nav_links' => array(
                array('path' => '', 'label' => '首页'),
                array('path' => 'product/', 'label' => '产品索赔'),
                array('path' => 'injury/', 'label' => '伤害信息库'),
                array('path' => 'litigation/', 'label' => '诉讼进展'),
                array('path' => 'topic/', 'label' => '专题中心'),
                array('path' => 'update/', 'label' => '研究更新'),
            ),
        );
    }

    return array(
        'nav_heading' => 'Related Practice Areas',
        'topic_heading' => 'Popular Topics',
        'search_heading' => 'Quick Search',
        'search_label' => 'Search knowledge center',
        'search_placeholder' => 'Search by keyword',
        'search_button' => 'Search',
        'cta_heading' => 'Need Individual Case Guidance?',
        'cta_text' => 'Share core facts through the secure intake flow and receive a structured review path.',
        'cta_button' => 'Free Case Review',
        'snapshot_heading' => 'Case Snapshot',
        'snapshot_loading' => 'Loading case facts.',
        'related_heading' => 'Related Analysis',
        'related_loading' => 'Loading related analysis.',
        'nav_links' => array(
            array('path' => '', 'label' => 'Home'),
            array('path' => 'product/', 'label' => 'Product Claims'),
            array('path' => 'injury/', 'label' => 'Injury Knowledge Base'),
            array('path' => 'litigation/', 'label' => 'Lawsuit Tracker'),
            array('path' => 'topic/', 'label' => 'Knowledge Center'),
            array('path' => 'update/', 'label' => 'Research Updates'),
        ),
    );
}

function medlaw_knowledge_sidebar_shortcode(array $atts = array()): string
{
    $atts = shortcode_atts(
        array(
            'context' => 'archive',
        ),
        $atts,
        'medlaw_knowledge_sidebar'
    );

    $context = sanitize_key((string) $atts['context']);
    $language = medlaw_current_language_slug();
    $copy = medlaw_knowledge_sidebar_copy($language);

    $nav_items = '';
    foreach ($copy['nav_links'] as $link) {
        $nav_items .= sprintf(
            '<li><a href="%s">%s</a></li>',
            esc_url(medlaw_localized_url((string) $link['path'], $language)),
            esc_html((string) $link['label'])
        );
    }

    $topic_args = array(
        'post_type' => 'med_topic',
        'post_status' => 'publish',
        'posts_per_page' => 8,
        'orderby' => 'date',
        'order' => 'DESC',
        'ignore_sticky_posts' => true,
    );

    if (function_exists('pll_current_language')) {
        $topic_args['lang'] = $language;
    }

    $topic_items = '';
    $topic_query = new WP_Query($topic_args);
    if ($topic_query->have_posts()) {
        while ($topic_query->have_posts()) {
            $topic_query->the_post();
            $topic_items .= sprintf(
                '<li><a href="%s">%s</a></li>',
                esc_url((string) get_permalink()),
                esc_html((string) get_the_title())
            );
        }
    }
    wp_reset_postdata();

    if ($topic_items === '') {
        $topic_items = $nav_items;
    }

    $search_id = 'medlaw-rail-search-' . wp_rand(1000, 9999);
    $search_action = medlaw_localized_url('', $language);

    $html = '<aside class="medlaw-rail-stack" aria-label="' . esc_attr((string) $copy['nav_heading']) . '">';
    $html .= '<section class="medlaw-rail-panel medlaw-rail-panel-dark">';
    $html .= '<h3 class="medlaw-rail-heading">' . esc_html((string) $copy['nav_heading']) . '</h3>';
    $html .= '<ul class="medlaw-rail-link-list">' . $nav_items . '</ul>';
    $html .= '</section>';

    $html .= '<section class="medlaw-rail-panel medlaw-rail-panel-light">';
    $html .= '<h4 class="medlaw-rail-subheading">' . esc_html((string) $copy['topic_heading']) . '</h4>';
    $html .= '<ul class="medlaw-rail-link-list medlaw-rail-link-list-light">' . $topic_items . '</ul>';
    $html .= '</section>';

    if ($context === 'single') {
        $html .= '<section class="medlaw-rail-panel medlaw-rail-panel-data">';
        $html .= '<h4 class="medlaw-rail-subheading">' . esc_html((string) $copy['snapshot_heading']) . '</h4>';
        $html .= '<ul data-medlaw-api-keyfacts="1"><li>' . esc_html((string) $copy['snapshot_loading']) . '</li></ul>';
        $html .= '</section>';

        $html .= '<section class="medlaw-rail-panel medlaw-rail-panel-data">';
        $html .= '<h4 class="medlaw-rail-subheading">' . esc_html((string) $copy['related_heading']) . '</h4>';
        $html .= '<div data-medlaw-api-related="1">' . esc_html((string) $copy['related_loading']) . '</div>';
        $html .= '</section>';
    }

    $html .= '<section class="medlaw-rail-panel medlaw-rail-panel-search">';
    $html .= '<h4 class="medlaw-rail-subheading">' . esc_html((string) $copy['search_heading']) . '</h4>';
    $html .= '<form class="medlaw-rail-search-form" role="search" method="get" action="' . esc_url($search_action) . '">';
    $html .= '<label class="screen-reader-text" for="' . esc_attr($search_id) . '">' . esc_html((string) $copy['search_label']) . '</label>';
    $html .= '<input id="' . esc_attr($search_id) . '" type="search" name="s" value="" placeholder="' . esc_attr((string) $copy['search_placeholder']) . '" />';
    $html .= '<button type="submit">' . esc_html((string) $copy['search_button']) . '</button>';
    $html .= '</form>';
    $html .= '</section>';

    $html .= '<section class="medlaw-rail-panel medlaw-rail-panel-cta">';
    $html .= '<h4 class="medlaw-rail-subheading">' . esc_html((string) $copy['cta_heading']) . '</h4>';
    $html .= '<p>' . esc_html((string) $copy['cta_text']) . '</p>';
    $html .= '<p class="medlaw-rail-cta-wrap"><a class="medlaw-rail-cta" href="' . esc_url(medlaw_localized_url('case-review/', $language)) . '">' . esc_html((string) $copy['cta_button']) . '</a></p>';
    $html .= '</section>';
    $html .= '</aside>';

    return $html;
}
add_shortcode('medlaw_knowledge_sidebar', 'medlaw_knowledge_sidebar_shortcode');

/**
 * @return array<string, string>
 */
function medlaw_elementor_archive_copy(string $post_type): array
{
    $language = medlaw_current_language_slug();

    $english = array(
        'med_product' => array(
            'title' => 'Products',
            'intro' => 'Review product-specific records, known risk signals, and linked injury/litigation pathways in one structured index.',
            'kicker' => 'Product Profile',
            'cta' => 'Read product analysis',
            'slot_a' => 'Key risks summary',
            'slot_b' => 'Linked injuries',
            'divider_title' => 'Cross-Product Intake Notes',
            'divider_copy' => 'Compare product profiles side by side before opening a confidential case review.',
        ),
        'med_injury' => array(
            'title' => 'Injuries',
            'intro' => 'Use the injury index to compare diagnosis timing, symptom patterns, and linked product or litigation developments.',
            'kicker' => 'Injury Guide',
            'cta' => 'Read injury context',
            'slot_a' => 'Symptoms timeline',
            'slot_b' => 'Record checklist',
            'divider_title' => 'Case-Pattern Intake Notes',
            'divider_copy' => 'Compare symptom and record patterns before requesting confidential case review.',
        ),
        'med_litigation' => array(
            'title' => 'Litigations',
            'intro' => 'Track litigation milestones, filing windows, and jurisdiction-specific developments in a chronological stream.',
            'kicker' => 'Litigation Update',
            'cta' => 'Read litigation update',
            'slot_a' => 'Stage status',
            'slot_b' => 'Court or MDL notes',
            'divider_title' => 'Jurisdiction Comparison Notes',
            'divider_copy' => 'Compare procedural movement across entries before deciding whether to begin case review.',
        ),
        'med_topic' => array(
            'title' => 'Topics',
            'intro' => 'Browse medical-legal topic hubs with structured context, linked evidence, and downstream case-review pathways.',
            'kicker' => 'Topic Overview',
            'cta' => 'Read topic analysis',
            'slot_a' => 'Related products',
            'slot_b' => 'Related injuries',
            'divider_title' => 'Related Exploration Notes',
            'divider_copy' => 'Compare topic pages and route to product, injury, and litigation details faster.',
        ),
        'med_update' => array(
            'title' => 'Updates',
            'intro' => 'Read the latest research, safety, and litigation developments in one date-first update stream.',
            'kicker' => 'Research Bulletin',
            'cta' => 'Read update',
            'slot_a' => 'Source references',
            'slot_b' => 'Action summary',
            'divider_title' => 'Update Monitoring Notes',
            'divider_copy' => 'Review updates by date and then move to related topic, injury, or litigation pages.',
        ),
    );

    $chinese = array(
        'med_product' => array(
            'title' => '产品',
            'intro' => '在统一索引中查看产品资料、风险信号以及与伤害/诉讼路径的关联信息。',
            'kicker' => '产品档案',
            'cta' => '查看产品分析',
            'slot_a' => '关键风险摘要',
            'slot_b' => '关联伤害',
            'divider_title' => '跨产品比对要点',
            'divider_copy' => '并排比较产品档案后，再决定是否发起保密案件评估。',
        ),
        'med_injury' => array(
            'title' => '伤害',
            'intro' => '按伤害索引比较诊断时间、症状模式以及关联产品或诉讼进展。',
            'kicker' => '伤害指南',
            'cta' => '查看伤害背景',
            'slot_a' => '症状时间线',
            'slot_b' => '资料清单',
            'divider_title' => '案件模式比对',
            'divider_copy' => '比较症状与病历模式后，再决定是否进入保密评估流程。',
        ),
        'med_litigation' => array(
            'title' => '诉讼',
            'intro' => '按时间追踪诉讼节点、立案窗口和不同司法辖区的进展。',
            'kicker' => '诉讼更新',
            'cta' => '查看诉讼更新',
            'slot_a' => '阶段状态',
            'slot_b' => '法院或MDL备注',
            'divider_title' => '辖区比较要点',
            'divider_copy' => '比较不同条目中的程序进展后，再决定是否发起案件评估。',
        ),
        'med_topic' => array(
            'title' => '专题',
            'intro' => '浏览医疗法律专题，快速获取结构化背景、证据线索与后续路径。',
            'kicker' => '专题概览',
            'cta' => '查看专题分析',
            'slot_a' => '关联产品',
            'slot_b' => '关联伤害',
            'divider_title' => '延伸阅读要点',
            'divider_copy' => '通过第二排内容快速衔接到产品、伤害与诉讼页。',
        ),
        'med_update' => array(
            'title' => '更新',
            'intro' => '按日期查看最新研究、安全和诉讼动态，便于快速检索。',
            'kicker' => '研究通报',
            'cta' => '查看更新',
            'slot_a' => '来源参考',
            'slot_b' => '行动摘要',
            'divider_title' => '更新监测要点',
            'divider_copy' => '按日期浏览后，再跳转到相关专题、伤害或诉讼页面。',
        ),
    );

    $map = $language === 'zh' ? $chinese : $english;

    return $map[$post_type] ?? $map['med_topic'];
}

/**
 * @param WP_Post[] $posts
 */
function medlaw_render_elementor_archive_cards(array $posts, array $copy): string
{
    if ($posts === array()) {
        return '<p>Entries are being prepared. Please check back shortly.</p>';
    }

    $output = '<div class="medlaw-knowledge-list medlaw-knowledge-card-grid medlaw-knowledge-card-grid-three medlaw-product-card-grid">';

    foreach ($posts as $post) {
        $permalink = get_permalink($post);
        $date = get_the_date('F j, Y', $post);
        $title = get_the_title($post);
        $excerpt = get_the_excerpt($post);
        if ($excerpt === '') {
            $excerpt = wp_trim_words((string) wp_strip_all_tags((string) $post->post_content), 18);
        }
        $thumb = get_the_post_thumbnail(
            $post->ID,
            'large',
            array(
                'class' => 'medlaw-knowledge-card-image',
                'loading' => 'lazy',
            )
        );

        if ($thumb === '') {
            $thumb = '<div class="medlaw-knowledge-card-image medlaw-knowledge-card-image-placeholder" aria-hidden="true"></div>';
        }

        $output .= '<article class="medlaw-knowledge-card">';
        $output .= '<div class="medlaw-knowledge-card-media">' . $thumb . '</div>';
        $output .= '<div class="medlaw-knowledge-card-content">';
        $output .= '<p class="medlaw-knowledge-card-kicker">' . esc_html((string) $copy['kicker']) . '</p>';
        $output .= '<h3 class="wp-block-post-title"><a href="' . esc_url((string) $permalink) . '">' . esc_html((string) $title) . '</a></h3>';
        $output .= '<p class="medlaw-knowledge-card-date">' . esc_html((string) $date) . '</p>';
        $output .= '<div class="wp-block-post-excerpt">';
        $output .= '<p class="wp-block-post-excerpt__excerpt">' . esc_html((string) $excerpt) . '</p>';
        $output .= '<a class="wp-block-post-excerpt__more-link" href="' . esc_url((string) $permalink) . '">' . esc_html((string) $copy['cta']) . '</a>';
        $output .= '</div>';
        $output .= '<div class="medlaw-knowledge-card-slot-grid">';
        $output .= '<p class="medlaw-knowledge-card-slot">' . esc_html((string) $copy['slot_a']) . '</p>';
        $output .= '<p class="medlaw-knowledge-card-slot">' . esc_html((string) $copy['slot_b']) . '</p>';
        $output .= '</div>';
        $output .= '</div>';
        $output .= '</article>';
    }

    $output .= '</div>';
    return $output;
}

/**
 * Shortcode for Elementor pages:
 * [medlaw_elementor_archive_section post_type="med_product" context="archive"]
 */
function medlaw_elementor_archive_section_shortcode(array $atts = array()): string
{
    $atts = shortcode_atts(
        array(
            'post_type' => 'med_product',
            'context' => 'archive',
            'title' => '',
            'intro' => '',
            'with_sidebar' => 'yes',
        ),
        $atts,
        'medlaw_elementor_archive_section'
    );

    $post_type = sanitize_key((string) $atts['post_type']);
    $supported = array('med_product', 'med_injury', 'med_litigation', 'med_topic', 'med_update');
    if (!in_array($post_type, $supported, true)) {
        return '';
    }

    $copy = medlaw_elementor_archive_copy($post_type);
    $title = trim((string) $atts['title']) !== '' ? (string) $atts['title'] : (string) $copy['title'];
    $intro = trim((string) $atts['intro']) !== '' ? (string) $atts['intro'] : (string) $copy['intro'];
    $with_sidebar = strtolower((string) $atts['with_sidebar']) !== 'no';

    $query_args = array(
        'post_type' => $post_type,
        'post_status' => 'publish',
        'posts_per_page' => 6,
        'orderby' => $post_type === 'med_litigation' || $post_type === 'med_update' ? 'date' : 'title',
        'order' => $post_type === 'med_litigation' || $post_type === 'med_update' ? 'DESC' : 'ASC',
    );
    if (function_exists('pll_current_language')) {
        $query_args['lang'] = medlaw_current_language_slug();
    }

    $posts = get_posts($query_args);
    if ($posts === array() && isset($query_args['lang'])) {
        $query_args['lang'] = '';
        $posts = get_posts($query_args);
    }
    $first_row = array_slice($posts, 0, 3);
    $second_row = array_slice($posts, 3, 3);

    $context = sanitize_key((string) $atts['context']);

    $output = '<section class="medlaw-elementor-archive medlaw-knowledge-page">';
    $output .= '<div class="wp-block-columns are-vertically-aligned-top medlaw-knowledge-layout">';
    $output .= '<div class="wp-block-column is-vertically-aligned-top medlaw-knowledge-main" style="flex-basis:' . ($with_sidebar ? '68%' : '100%') . '">';
    $output .= '<h1 class="wp-block-heading has-h-1-font-size">' . esc_html($title) . '</h1>';
    $output .= '<p class="medlaw-knowledge-intro">' . esc_html($intro) . '</p>';
    $output .= medlaw_render_elementor_archive_cards($first_row, $copy);

    if ($second_row !== array()) {
        $output .= '<div class="medlaw-product-row-divider">';
        $output .= '<p class="medlaw-product-row-divider-title">' . esc_html((string) $copy['divider_title']) . '</p>';
        $output .= '<p class="medlaw-product-row-divider-copy">' . esc_html((string) $copy['divider_copy']) . '</p>';
        $output .= '<div class="medlaw-product-row-divider-line"></div>';
        $output .= '</div>';
        $output .= medlaw_render_elementor_archive_cards($second_row, $copy);
    }

    $output .= '</div>';

    if ($with_sidebar) {
        $output .= '<div class="wp-block-column is-vertically-aligned-top medlaw-rail" style="flex-basis:32%">';
        $output .= do_shortcode('[medlaw_knowledge_sidebar context="' . esc_attr($context) . '"]');
        $output .= '</div>';
    }

    $output .= '</div>';
    $output .= '</section>';

    return $output;
}
add_shortcode('medlaw_elementor_archive_section', 'medlaw_elementor_archive_section_shortcode');

function medlaw_case_review_seed_shortcode(array $atts = array()): string
{
    $atts = shortcode_atts(
        array(
            'title' => 'Case Review',
            'intro' => 'Use the secure multi-step form to submit product, diagnosis, and timeline details for individualized case review.',
        ),
        $atts,
        'medlaw_case_review_seed'
    );

    $output = '<section class="medlaw-knowledge-page">';
    $output .= '<div class="wp-block-columns are-vertically-aligned-top medlaw-knowledge-layout">';
    $output .= '<div class="wp-block-column is-vertically-aligned-top medlaw-knowledge-main" style="flex-basis:68%">';
    $output .= '<h1 class="wp-block-heading has-h-1-font-size">' . esc_html((string) $atts['title']) . '</h1>';
    $output .= '<p class="medlaw-knowledge-intro">' . esc_html((string) $atts['intro']) . '</p>';
    $output .= do_blocks('<!-- wp:medlaw/case-review-form /--><!-- wp:pattern {"slug":"medlaw/footer-disclaimer-bilingual"} /-->');
    $output .= '</div>';
    $output .= '<div class="wp-block-column is-vertically-aligned-top medlaw-rail" style="flex-basis:32%">';
    $output .= do_shortcode('[medlaw_knowledge_sidebar context="case-review"]');
    $output .= '</div>';
    $output .= '</div>';
    $output .= '</section>';

    return $output;
}
add_shortcode('medlaw_case_review_seed', 'medlaw_case_review_seed_shortcode');

function medlaw_case_review_form_only_shortcode(): string
{
    return do_blocks('<!-- wp:medlaw/case-review-form /-->');
}
add_shortcode('medlaw_case_review_form_only', 'medlaw_case_review_form_only_shortcode');

function medlaw_home_seed_shortcode(): string
{
    return do_blocks(
        '<!-- wp:pattern {"slug":"medlaw/hero-editorial"} /-->' .
        '<!-- wp:pattern {"slug":"medlaw/intro-mission"} /-->' .
        '<!-- wp:pattern {"slug":"medlaw/topic-grid-three-up"} /-->' .
        '<!-- wp:pattern {"slug":"medlaw/update-rail"} /-->' .
        '<!-- wp:pattern {"slug":"medlaw/authority-grid-four-up"} /-->' .
        '<!-- wp:pattern {"slug":"medlaw/case-review-teaser"} /-->'
    );
}
add_shortcode('medlaw_home_seed', 'medlaw_home_seed_shortcode');
