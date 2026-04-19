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

    if (function_exists('pll_home_url')) {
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
