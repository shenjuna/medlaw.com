<?php

/**
 * One-time migration utility:
 * Convert published WordPress pages to native Elementor widget trees
 * so text can be edited directly in Elementor (not shortcode-locked).
 *
 * Usage:
 *   wp eval-file /var/www/html/wp-content/mu-plugins/medlaw-core/bin/migrate-elementor-pages.php
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('wp_generate_uuid4')) {
    echo "WordPress bootstrap missing.\n";
    exit(1);
}

/**
 * @return non-empty-string
 */
function medlaw_el_id(): string
{
    return substr(str_replace('-', '', wp_generate_uuid4()), 0, 8);
}

/**
 * Elementor expects custom classes in `_css_classes`, not `css_classes`.
 *
 * @param array<string, mixed> $settings
 * @return array<string, mixed>
 */
function medlaw_el_normalize_settings(array $settings): array
{
    if (isset($settings['css_classes']) && !isset($settings['_css_classes'])) {
        $settings['_css_classes'] = (string) $settings['css_classes'];
    }

    if (isset($settings['css_id']) && !isset($settings['_css_id'])) {
        $settings['_css_id'] = (string) $settings['css_id'];
    }

    return $settings;
}

/**
 * @param array<string, mixed> $settings
 * @param array<int, array<string, mixed>> $elements
 * @return array<string, mixed>
 */
function medlaw_el_widget(string $widget_type, array $settings = array(), array $elements = array()): array
{
    return array(
        'id' => medlaw_el_id(),
        'elType' => 'widget',
        'widgetType' => $widget_type,
        'settings' => medlaw_el_normalize_settings($settings),
        'elements' => $elements,
    );
}

/**
 * @param array<int, array<string, mixed>> $elements
 * @param array<string, mixed> $settings
 * @return array<string, mixed>
 */
function medlaw_el_column(array $elements, int $size = 100, array $settings = array()): array
{
    $settings = array_merge(
        array(
            '_column_size' => $size,
            '_inline_size' => null,
        ),
        $settings
    );
    $settings = medlaw_el_normalize_settings($settings);

    return array(
        'id' => medlaw_el_id(),
        'elType' => 'column',
        'settings' => $settings,
        'elements' => $elements,
    );
}

/**
 * @param array<int, array<string, mixed>> $columns
 * @param array<string, mixed> $settings
 * @return array<string, mixed>
 */
function medlaw_el_section(array $columns, array $settings = array()): array
{
    return array(
        'id' => medlaw_el_id(),
        'elType' => 'section',
        'settings' => medlaw_el_normalize_settings($settings),
        'elements' => $columns,
    );
}

/**
 * Elementor inner section widget wrapper (used inside column widget stacks).
 *
 * @param array<int, array<string, mixed>> $columns
 * @param array<string, mixed> $settings
 * @return array<string, mixed>
 */
function medlaw_el_inner_section(array $columns, array $settings = array()): array
{
    return medlaw_el_widget('inner-section', $settings, $columns);
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function medlaw_el_heading(string $title, string $size = 'xl', string $tag = 'h2', array $extra = array()): array
{
    return medlaw_el_widget(
        'heading',
        array_merge(
            array(
                'title' => $title,
                'size' => $size,
                'header_size' => $tag,
            ),
            $extra
        )
    );
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function medlaw_el_text(string $html, array $extra = array()): array
{
    return medlaw_el_widget(
        'text-editor',
        array_merge(
            array(
                'editor' => $html,
            ),
            $extra
        )
    );
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function medlaw_el_button(string $text, string $url, array $extra = array()): array
{
    return medlaw_el_widget(
        'button',
        array_merge(
            array(
                'text' => $text,
                'size' => 'sm',
                'link' => array(
                    'url' => $url,
                    'is_external' => '',
                    'nofollow' => '',
                ),
            ),
            $extra
        )
    );
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function medlaw_el_image(string $url, int $attachment_id = 0, array $extra = array()): array
{
    return medlaw_el_widget(
        'image',
        array_merge(
            array(
                'image' => array(
                    'url' => $url,
                    'id' => $attachment_id,
                ),
                'image_size' => 'large',
            ),
            $extra
        )
    );
}

/**
 * @return array<string, string>
 */
function medlaw_el_copy(string $lang): array
{
    if ($lang === 'zh') {
        return array(
            'home_kicker' => '医疗法律知识中心',
            'home_title' => '复杂产品伤害案件的医疗法律评估',
            'home_intro' => '提供中英文双语法律信息、诉讼进展和保密个案评估路径。',
            'home_points' => '<ul><li>按主题整理中英文内容，便于快速阅读。</li><li>围绕产品、伤害与诉讼阶段组织更新。</li><li>通过安全表单提交基础事实并进入后续评估。</li></ul>',
            'start_review' => '开始案件评估',
            'explore_topics' => '查看专题',
            'featured_topics' => '重点专题',
            'recent_updates' => '近期更新',
            'need_guidance' => '需要一对一案件评估？',
            'guidance_text' => '通过安全流程提交事实信息，律师可在后台快速审核并跟进。',
            'free_case_review' => '免费案件评估',
            'related_practice_areas' => '相关业务导航',
            'popular_topics' => '热门专题',
            'quick_links' => '快捷链接',
        );
    }

    return array(
        'home_kicker' => 'MEDICAL-LEGAL KNOWLEDGE CENTER',
        'home_title' => 'Medical-Legal&nbsp;Review<br />Product&nbsp;Injury&nbsp;Claims',
        'home_intro' => 'Structured bilingual legal information, litigation updates, and a confidential individualized case review path.',
        'home_points' => '<ul><li>Bilingual content flow for English and Chinese readers.</li><li>Research updates organized by product, injury, and litigation stage.</li><li>Secure intake path for individualized case evaluation.</li></ul>',
        'start_review' => 'Start Case Review',
        'explore_topics' => 'Explore Topics',
        'featured_topics' => 'Featured Topics',
        'recent_updates' => 'Recent Updates',
        'need_guidance' => 'Need Individual Case Guidance?',
        'guidance_text' => 'Share core facts through the secure intake flow and receive a structured review path.',
        'free_case_review' => 'Free Case Review',
        'related_practice_areas' => 'Related Practice Areas',
        'popular_topics' => 'Popular Topics',
        'quick_links' => 'Quick Links',
    );
}

/**
 * @return array<string, array<string, string>>
 */
function medlaw_archive_copy(string $lang): array
{
    if ($lang === 'zh') {
        return array(
            'med_product' => array(
                'title' => '产品',
                'intro' => '查看产品资料、风险信号与关联伤害/诉讼路径。',
                'kicker' => '产品档案',
                'cta' => '查看产品分析',
            ),
            'med_injury' => array(
                'title' => '伤害',
                'intro' => '按伤害类型比较诊断时间、症状模式和关键记录线索。',
                'kicker' => '伤害指南',
                'cta' => '查看伤害背景',
            ),
            'med_litigation' => array(
                'title' => '诉讼',
                'intro' => '按时间追踪诉讼节点、立案窗口与管辖地进展。',
                'kicker' => '诉讼更新',
                'cta' => '查看诉讼更新',
            ),
            'med_topic' => array(
                'title' => '专题',
                'intro' => '浏览医疗法律专题，快速定位关键问题与关联页面。',
                'kicker' => '专题概览',
                'cta' => '查看专题分析',
            ),
            'med_update' => array(
                'title' => '更新',
                'intro' => '按日期查看最新研究、安全与诉讼动态。',
                'kicker' => '研究通报',
                'cta' => '查看更新',
            ),
        );
    }

    return array(
        'med_product' => array(
            'title' => 'Products',
            'intro' => 'Review product-specific records, known risk signals, and linked injury/litigation pathways.',
            'kicker' => 'Product Profile',
            'cta' => 'Read Product Analysis',
        ),
        'med_injury' => array(
            'title' => 'Injuries',
            'intro' => 'Compare diagnosis timelines, symptom patterns, and medical record checkpoints.',
            'kicker' => 'Injury Guide',
            'cta' => 'Read Injury Context',
        ),
        'med_litigation' => array(
            'title' => 'Litigations',
            'intro' => 'Track filing milestones, court developments, and MDL movement in one stream.',
            'kicker' => 'Litigation Update',
            'cta' => 'Read Litigation Update',
        ),
        'med_topic' => array(
            'title' => 'Topics',
            'intro' => 'Browse medical-legal topic hubs with linked evidence and related routes.',
            'kicker' => 'Topic Overview',
            'cta' => 'Read Topic Analysis',
        ),
        'med_update' => array(
            'title' => 'Updates',
            'intro' => 'Read date-first research, safety, and litigation updates.',
            'kicker' => 'Research Bulletin',
            'cta' => 'Read Update',
        ),
    );
}

function medlaw_page_lang(int $page_id): string
{
    if (function_exists('pll_get_post_language')) {
        $lang = pll_get_post_language($page_id, 'slug');
        if (is_string($lang) && $lang !== '') {
            return sanitize_key($lang);
        }
    }

    return 'en';
}

function medlaw_page_key(int $page_id): string
{
    if (function_exists('pll_get_post_translations')) {
        $translations = pll_get_post_translations($page_id);
        if (is_array($translations) && isset($translations['en'])) {
            $en_id = (int) $translations['en'];
            $en_slug = get_post_field('post_name', $en_id);
            if (is_string($en_slug) && $en_slug !== '') {
                return preg_replace('/-\d+$/', '', $en_slug) ?: $en_slug;
            }
        }
    }

    $slug = get_post_field('post_name', $page_id);
    if (!is_string($slug)) {
        return '';
    }

    return preg_replace('/-\d+$/', '', $slug) ?: $slug;
}

function medlaw_route_url_for_lang(string $slug, string $lang): string
{
    if (function_exists('medlaw_localized_url')) {
        return medlaw_localized_url($slug, $lang);
    }

    $normalized = trim($slug, '/');
    if ($lang === 'zh') {
        return $normalized === '' ? home_url('/zh/') : home_url('/zh/' . $normalized . '/');
    }

    return $normalized === '' ? home_url('/') : home_url('/' . $normalized . '/');
}

/**
 * @return array<int, array<string, string>>
 */
function medlaw_fetch_cards(string $post_type, string $lang, int $limit = 6): array
{
    $args = array(
        'post_type' => $post_type,
        'post_status' => 'publish',
        'posts_per_page' => $limit,
        'orderby' => in_array($post_type, array('med_litigation', 'med_update'), true) ? 'date' : 'title',
        'order' => in_array($post_type, array('med_litigation', 'med_update'), true) ? 'DESC' : 'ASC',
    );

    if (function_exists('pll_languages_list')) {
        $args['lang'] = $lang;
    }

    /** @var WP_Post[] $posts */
    $posts = get_posts($args);
    if ($posts === array() && isset($args['lang'])) {
        $args['lang'] = '';
        $posts = get_posts($args);
    }

    $cards = array();
    foreach ($posts as $post) {
        $thumb_id = (int) get_post_thumbnail_id($post->ID);
        $thumb_url = $thumb_id > 0 ? (string) wp_get_attachment_image_url($thumb_id, 'large') : '';
        if ($thumb_url === '') {
            $thumb_url = home_url('/wp-content/home-hero.jpeg');
        }

        $excerpt = trim((string) get_the_excerpt($post));
        if ($excerpt === '') {
            $excerpt = wp_trim_words((string) wp_strip_all_tags((string) $post->post_content), 20);
        }

        $cards[] = array(
            'title' => (string) get_the_title($post),
            'date' => $lang === 'zh'
                ? (string) get_the_date('Y-m-d', $post)
                : (string) get_the_date('F j, Y', $post),
            'excerpt' => $excerpt,
            'url' => (string) get_permalink($post),
            'image_url' => $thumb_url,
            'image_id' => (string) $thumb_id,
        );
    }

    return $cards;
}

/**
 * @param array<int, array<string, string>> $cards
 * @return array<int, array<string, mixed>>
 */
function medlaw_build_card_columns(
    array $cards,
    string $kicker,
    string $cta_label,
    string $card_class = ''
): array
{
    $columns = array();
    foreach ($cards as $card) {
        $image_id = isset($card['image_id']) ? (int) $card['image_id'] : 0;
        $columns[] = medlaw_el_column(
            array(
                medlaw_el_image(
                    $card['image_url'],
                    $image_id,
                    array('css_classes' => 'medlaw-elementor-card-image')
                ),
                medlaw_el_text(
                    '<p>' . esc_html($kicker) . '</p>',
                    array('css_classes' => 'medlaw-elementor-card-kicker')
                ),
                medlaw_el_heading(
                    $card['title'],
                    'medium',
                    'h3',
                    array('css_classes' => 'medlaw-elementor-card-title')
                ),
                medlaw_el_text(
                    '<p>' . esc_html($card['date']) . '</p>',
                    array('css_classes' => 'medlaw-elementor-card-date')
                ),
                medlaw_el_text(
                    '<p>' . esc_html($card['excerpt']) . '</p>',
                    array('css_classes' => 'medlaw-elementor-card-excerpt')
                ),
                medlaw_el_button(
                    $cta_label,
                    $card['url'],
                    array('css_classes' => 'medlaw-btn medlaw-btn-card')
                ),
            ),
            33,
            array('css_classes' => trim('medlaw-elementor-card ' . $card_class))
        );
    }

    return $columns;
}

/**
 * @param array<int, array<string, string>> $cards
 * @return array<string, mixed>
 */
function medlaw_build_cards_section(
    array $cards,
    string $kicker,
    string $cta_label,
    string $section_class = '',
    string $card_class = ''
): array
{
    $columns = medlaw_build_card_columns($cards, $kicker, $cta_label, $card_class);

    return medlaw_el_section(
        $columns,
        array(
            'content_width' => 'boxed',
            'gap' => 'extended',
            'css_classes' => trim('medlaw-elementor-card-grid ' . $section_class),
        )
    );
}

/**
 * Build static HTML card grid for archive left-column layout (Elementor html widget).
 *
 * @param array<int, array<string, string>> $cards
 */
function medlaw_build_archive_cards_html(array $cards, string $kicker, string $cta_label): string
{
    if ($cards === array()) {
        return '<p class="medlaw-archive-empty-note">Content entries are being prepared.</p>';
    }

    $html = '<div class="medlaw-archive-html-grid">';
    foreach ($cards as $card) {
        $url = esc_url((string) ($card['url'] ?? '#'));
        $title = esc_html((string) ($card['title'] ?? ''));
        $date = esc_html((string) ($card['date'] ?? ''));
        $excerpt = esc_html((string) ($card['excerpt'] ?? ''));
        $image_url = esc_url((string) ($card['image_url'] ?? home_url('/wp-content/home-hero.jpeg')));

        $html .= '<article class="medlaw-archive-html-card">';
        $html .= '<a class="medlaw-archive-html-media-link" href="' . $url . '"><img src="' . $image_url . '" alt="" loading="lazy" /></a>';
        $html .= '<p class="medlaw-archive-html-kicker">' . esc_html($kicker) . '</p>';
        $html .= '<h3 class="medlaw-archive-html-title"><a href="' . $url . '">' . $title . '</a></h3>';
        $html .= '<p class="medlaw-archive-html-date">' . $date . '</p>';
        $html .= '<p class="medlaw-archive-html-excerpt">' . $excerpt . '</p>';
        $html .= '<p class="medlaw-archive-html-cta-wrap"><a class="medlaw-archive-html-cta" href="' . $url . '">' . esc_html($cta_label) . '</a></p>';
        $html .= '</article>';
    }
    $html .= '</div>';

    return $html;
}

/**
 * @return array<int, array<string, mixed>>
 */
function medlaw_build_home_data(string $lang): array
{
    $copy = medlaw_el_copy($lang);
    $topic_cards = array_slice(medlaw_fetch_cards('med_topic', $lang, 3), 0, 3);
    $update_cards = array_slice(medlaw_fetch_cards('med_update', $lang, 3), 0, 3);

    $hero = medlaw_el_section(
        array(
            medlaw_el_column(
                array(
                    medlaw_el_text(
                        '<p>' . esc_html($copy['home_kicker']) . '</p>',
                        array('css_classes' => 'medlaw-hero-eyebrow')
                    ),
                    medlaw_el_heading(
                        $copy['home_title'],
                        'xxl',
                        'h1',
                        array('css_classes' => 'medlaw-hero-title')
                    ),
                    medlaw_el_image(
                        home_url('/wp-content/home-hero.jpeg'),
                        0,
                        array('css_classes' => 'medlaw-hero-media')
                    ),
                ),
                65,
                array('css_classes' => 'medlaw-hero-primary')
            ),
            medlaw_el_column(
                array(
                    medlaw_el_text(
                        '<p>' . esc_html($copy['home_intro']) . '</p>' . $copy['home_points'],
                        array('css_classes' => 'medlaw-hero-copy')
                    ),
                ),
                35,
                array('css_classes' => 'medlaw-hero-secondary')
            ),
        ),
        array(
            'content_width' => 'boxed',
            'gap' => 'wide',
            'css_classes' => 'medlaw-elementor-hero medlaw-home-hero medlaw-hero-editorial',
        )
    );

    $topic_heading = medlaw_el_section(
        array(
            medlaw_el_column(
                array(
                    medlaw_el_heading($copy['featured_topics'], 'large', 'h2', array('css_classes' => 'medlaw-home-section-heading')),
                ),
                100
            ),
        ),
        array('content_width' => 'boxed')
    );

    $update_heading = medlaw_el_section(
        array(
            medlaw_el_column(
                array(
                    medlaw_el_heading($copy['recent_updates'], 'large', 'h2', array('css_classes' => 'medlaw-home-section-heading')),
                ),
                100
            ),
        ),
        array('content_width' => 'boxed')
    );

    $cta = medlaw_el_section(
        array(
            medlaw_el_column(
                array(
                    medlaw_el_heading($copy['need_guidance'], 'large', 'h2', array('css_classes' => 'medlaw-home-cta-title')),
                    medlaw_el_text('<p>' . esc_html($copy['guidance_text']) . '</p>', array('css_classes' => 'medlaw-home-cta-copy')),
                ),
                70,
                array('css_classes' => 'medlaw-home-cta-copy-col')
            ),
            medlaw_el_column(
                array(
                    medlaw_el_button(
                        $copy['free_case_review'],
                        medlaw_route_url_for_lang('case-review', $lang),
                        array('css_classes' => 'medlaw-btn medlaw-btn-danger')
                    ),
                ),
                30,
                array('css_classes' => 'medlaw-home-cta-button-col')
            ),
        ),
        array(
            'content_width' => 'boxed',
            'gap' => 'extended',
            'css_classes' => 'medlaw-home-cta-band',
        )
    );

    return array(
        $hero,
        $topic_heading,
        medlaw_build_cards_section(
            $topic_cards,
            $lang === 'zh' ? '专题概览' : 'Topic Overview',
            $lang === 'zh' ? '查看专题分析' : 'Read Topic Analysis',
            'medlaw-home-card-grid medlaw-home-topics-grid',
            'medlaw-home-card'
        ),
        $update_heading,
        medlaw_build_cards_section(
            $update_cards,
            $lang === 'zh' ? '研究通报' : 'Research Bulletin',
            $lang === 'zh' ? '查看更新' : 'Read Update',
            'medlaw-home-card-grid medlaw-home-updates-grid',
            'medlaw-home-card'
        ),
        $cta,
    );
}

/**
 * @return array<int, array<string, mixed>>
 */
function medlaw_build_archive_data(string $post_type, string $lang): array
{
    $copy_map = medlaw_archive_copy($lang);
    $copy = $copy_map[$post_type] ?? $copy_map['med_topic'];
    $shared = medlaw_el_copy($lang);

    $cards = medlaw_fetch_cards($post_type, $lang, 6);
    $row1 = array_slice($cards, 0, 3);
    $row2 = array_slice($cards, 3, 3);

    $nav_items = function_exists('medlaw_main_nav_items') ? medlaw_main_nav_items($lang) : array();
    $nav_html = '';
    foreach ($nav_items as $item) {
        $label = isset($item['label']) ? (string) $item['label'] : '';
        $url = isset($item['url']) ? (string) $item['url'] : '#';
        $nav_html .= '<li><a href="' . esc_url($url) . '">' . esc_html($label) . '</a></li>';
    }

    $topic_cards = medlaw_fetch_cards('med_topic', $lang, 3);
    $topic_html = '';
    foreach ($topic_cards as $topic) {
        $topic_html .= '<li><a href="' . esc_url($topic['url']) . '">' . esc_html($topic['title']) . '</a></li>';
    }

    $search_placeholder = $lang === 'zh' ? '输入关键词' : 'Search by keyword';
    $search_button = $lang === 'zh' ? '搜索' : 'Search';
    $search_label = $lang === 'zh' ? '搜索知识中心' : 'Search knowledge center';
    $cta_heading = $lang === 'zh' ? '需要一对一案件评估？' : 'Need Individual Case Guidance?';
    $cta_copy = $lang === 'zh'
        ? '通过保密流程提交基础信息，系统将引导你完成下一步。'
        : 'Share core facts through the secure intake flow and receive a structured review path.';
    $search_action = esc_url(medlaw_route_url_for_lang('', $lang));
    $cta_url = esc_url(medlaw_route_url_for_lang('case-review', $lang));

    $rail_html = '<aside class="medlaw-rail-stack" aria-label="' . esc_attr($shared['related_practice_areas']) . '">';
    $rail_html .= '<section class="medlaw-rail-panel medlaw-rail-panel-dark">';
    $rail_html .= '<h3 class="medlaw-rail-heading">' . esc_html($shared['related_practice_areas']) . '</h3>';
    $rail_html .= '<ul class="medlaw-rail-link-list">' . $nav_html . '</ul>';
    $rail_html .= '</section>';
    $rail_html .= '<section class="medlaw-rail-panel medlaw-rail-panel-light">';
    $rail_html .= '<h4 class="medlaw-rail-subheading">' . esc_html($shared['popular_topics']) . '</h4>';
    $rail_html .= '<ul class="medlaw-rail-link-list medlaw-rail-link-list-light">' . $topic_html . '</ul>';
    $rail_html .= '</section>';
    $rail_html .= '<section class="medlaw-rail-panel medlaw-rail-panel-search">';
    $rail_html .= '<h4 class="medlaw-rail-subheading">' . esc_html($shared['quick_links']) . '</h4>';
    $rail_html .= '<form class="medlaw-rail-search-form" role="search" method="get" action="' . $search_action . '">';
    $rail_html .= '<label class="screen-reader-text">' . esc_html($search_label) . '</label>';
    $rail_html .= '<input type="search" name="s" value="" placeholder="' . esc_attr($search_placeholder) . '" />';
    $rail_html .= '<button type="submit">' . esc_html($search_button) . '</button>';
    $rail_html .= '</form>';
    $rail_html .= '</section>';
    $rail_html .= '<section class="medlaw-rail-panel medlaw-rail-panel-cta">';
    $rail_html .= '<h4 class="medlaw-rail-subheading">' . esc_html($cta_heading) . '</h4>';
    $rail_html .= '<p>' . esc_html($cta_copy) . '</p>';
    $rail_html .= '<p class="medlaw-rail-cta-wrap"><a class="medlaw-rail-cta" href="' . $cta_url . '">' . esc_html($shared['free_case_review']) . '</a></p>';
    $rail_html .= '</section>';
    $rail_html .= '</aside>';

    $left_stack = array(
        medlaw_el_heading($copy['title'], 'xxl', 'h1', array('css_classes' => 'medlaw-archive-title')),
        medlaw_el_text('<p>' . esc_html($copy['intro']) . '</p>', array('css_classes' => 'medlaw-knowledge-intro')),
        medlaw_el_widget(
            'html',
            array(
                'html' => medlaw_build_archive_cards_html($row1, $copy['kicker'], $copy['cta']),
                'css_classes' => 'medlaw-archive-grid-widget medlaw-archive-grid-row',
            )
        ),
    );

    if ($row2 !== array()) {
        $left_stack[] = medlaw_el_widget(
            'html',
            array(
                'html' => '<div class="medlaw-product-row-divider"><p class="medlaw-product-row-divider-title">' .
                    esc_html($shared['quick_links']) .
                    '</p><p class="medlaw-product-row-divider-copy">' .
                    esc_html($lang === 'zh' ? '继续浏览第二排卡片，可快速对比信息并进入案件评估流程。' : 'Continue through the second row to compare records before opening case review.') .
                    '</p><div class="medlaw-product-row-divider-line"></div></div>',
                'css_classes' => 'medlaw-row-divider-block',
            )
        );

        $left_stack[] = medlaw_el_widget(
            'html',
            array(
                'html' => medlaw_build_archive_cards_html($row2, $copy['kicker'], $copy['cta']),
                'css_classes' => 'medlaw-archive-grid-widget medlaw-archive-grid-row',
            )
        );
    }

    $layout = medlaw_el_section(
        array(
            medlaw_el_column(
                $left_stack,
                70,
                array('css_classes' => 'medlaw-knowledge-main medlaw-archive-main')
            ),
            medlaw_el_column(
                array(
                    medlaw_el_widget('html', array('html' => $rail_html, 'css_classes' => 'medlaw-rail-widget')),
                ),
                30,
                array('css_classes' => 'medlaw-rail')
            ),
        ),
        array(
            'content_width' => 'boxed',
            'gap' => 'extended',
            'css_classes' => 'medlaw-knowledge-page medlaw-archive-layout',
        )
    );

    return array($layout);
}

/**
 * @return array<int, array<string, mixed>>
 */
function medlaw_build_about_data(string $lang): array
{
    if ($lang === 'zh') {
        return array(
            medlaw_el_section(
                array(
                    medlaw_el_column(
                        array(
                            medlaw_el_image(
                                home_url('/wp-content/home-hero.jpeg'),
                                0,
                                array('css_classes' => 'medlaw-about-media')
                            ),
                        ),
                        42,
                        array('css_classes' => 'medlaw-about-media-col')
                    ),
                    medlaw_el_column(
                        array(
                            medlaw_el_text('<p class="medlaw-about-eyebrow">医疗法律知识中心</p>', array('css_classes' => 'medlaw-about-eyebrow-wrap')),
                            medlaw_el_heading('关于 MedLaw', 'xxl', 'h1', array('css_classes' => 'medlaw-about-title')),
                            medlaw_el_text('<p>MedLaw 以医疗法律语境为核心，提供谨慎、可追踪的双语信息发布与案件评估入口，帮助用户快速理解产品、伤害与诉讼路径。</p>', array('css_classes' => 'medlaw-about-intro')),
                            medlaw_el_button('开始案件评估', medlaw_route_url_for_lang('case-review', 'zh'), array('css_classes' => 'medlaw-btn medlaw-btn-danger')),
                        ),
                        58,
                        array('css_classes' => 'medlaw-about-copy-col')
                    ),
                ),
                array(
                    'content_width' => 'boxed',
                    'gap' => 'wide',
                    'css_classes' => 'medlaw-about-hero',
                )
            ),
            medlaw_el_section(
                array(
                    medlaw_el_column(
                        array(
                            medlaw_el_heading('内容原则', 'large', 'h3', array('css_classes' => 'medlaw-about-card-title')),
                            medlaw_el_text('<p>避免保证性承诺、避免夸大时效压力，所有说明保持审慎合规。</p>'),
                        ),
                        33,
                        array('css_classes' => 'medlaw-about-card')
                    ),
                    medlaw_el_column(
                        array(
                            medlaw_el_heading('编辑流程', 'large', 'h3', array('css_classes' => 'medlaw-about-card-title')),
                            medlaw_el_text('<p>通过 WordPress 后台进行所见即所得编辑，并配合 SEO 与发布审阅流程。</p>'),
                        ),
                        33,
                        array('css_classes' => 'medlaw-about-card')
                    ),
                    medlaw_el_column(
                        array(
                            medlaw_el_heading('双语发布', 'large', 'h3', array('css_classes' => 'medlaw-about-card-title')),
                            medlaw_el_text('<p>英文与中文页面采用一致结构，便于律师统一维护与审阅。</p>'),
                        ),
                        33,
                        array('css_classes' => 'medlaw-about-card')
                    ),
                ),
                array(
                    'content_width' => 'boxed',
                    'gap' => 'extended',
                    'css_classes' => 'medlaw-about-cards',
                )
            ),
        );
    }

    return array(
        medlaw_el_section(
            array(
                medlaw_el_column(
                    array(
                        medlaw_el_image(
                            home_url('/wp-content/home-hero.jpeg'),
                            0,
                            array('css_classes' => 'medlaw-about-media')
                        ),
                    ),
                    42,
                    array('css_classes' => 'medlaw-about-media-col')
                ),
                medlaw_el_column(
                    array(
                        medlaw_el_text('<p class="medlaw-about-eyebrow">MEDICAL-LEGAL KNOWLEDGE CENTER</p>', array('css_classes' => 'medlaw-about-eyebrow-wrap')),
                        medlaw_el_heading('About MedLaw', 'xxl', 'h1', array('css_classes' => 'medlaw-about-title')),
                        medlaw_el_text('<p>MedLaw provides structured medical-legal publishing with cautious public-facing language and bilingual route coverage for product, injury, and litigation pages.</p>', array('css_classes' => 'medlaw-about-intro')),
                        medlaw_el_button('Start Case Review', medlaw_route_url_for_lang('case-review', 'en'), array('css_classes' => 'medlaw-btn medlaw-btn-danger')),
                    ),
                    58,
                    array('css_classes' => 'medlaw-about-copy-col')
                ),
            ),
            array(
                'content_width' => 'boxed',
                'gap' => 'wide',
                'css_classes' => 'medlaw-about-hero',
            )
        ),
        medlaw_el_section(
            array(
                medlaw_el_column(
                    array(
                        medlaw_el_heading('Editorial Standard', 'large', 'h3', array('css_classes' => 'medlaw-about-card-title')),
                        medlaw_el_text('<p>Content avoids guarantee claims, urgency pressure, and hidden consent language.</p>'),
                    ),
                    33,
                    array('css_classes' => 'medlaw-about-card')
                ),
                medlaw_el_column(
                    array(
                        medlaw_el_heading('Publishing Workflow', 'large', 'h3', array('css_classes' => 'medlaw-about-card-title')),
                        medlaw_el_text('<p>WYSIWYG editing in WordPress admin with route mapping, review checkpoints, and SEO controls.</p>'),
                    ),
                    33,
                    array('css_classes' => 'medlaw-about-card')
                ),
                medlaw_el_column(
                    array(
                        medlaw_el_heading('Bilingual Publishing', 'large', 'h3', array('css_classes' => 'medlaw-about-card-title')),
                        medlaw_el_text('<p>English and Chinese routes share one editorial structure so legal updates stay aligned.</p>'),
                    ),
                    33,
                    array('css_classes' => 'medlaw-about-card')
                ),
            ),
            array(
                'content_width' => 'boxed',
                'gap' => 'extended',
                'css_classes' => 'medlaw-about-cards',
            )
        ),
    );
}

/**
 * Build the mount node used by the React case-review app without shortcode usage.
 */
function medlaw_case_review_mount_html(string $lang): string
{
    $locale = $lang === 'zh' ? 'zh_CN' : 'en_US';
    $payment_enabled = '0';
    $payment_amount_cents = '4900';
    $payment_currency = 'usd';

    if (class_exists('\MedLaw\Core\CaseReview\Payments')) {
        $payment_enabled = \MedLaw\Core\CaseReview\Payments::checkout_enabled() ? '1' : '0';
        $payment_amount_cents = (string) \MedLaw\Core\CaseReview\Payments::priority_amount_cents();
        $payment_currency = (string) \MedLaw\Core\CaseReview\Payments::currency();
    }

    return sprintf(
        '<div id="%1$s" class="medlaw-case-review-form medlaw-surface" style="padding:24px" data-medlaw-case-review="1" data-api-base="%2$s" data-locale="%3$s" data-priority-payment-enabled="%4$s" data-priority-payment-amount-cents="%5$s" data-priority-payment-currency="%6$s"></div>',
        esc_attr('medlaw-case-review-' . medlaw_el_id()),
        esc_attr('/wp-json/medlaw/v1'),
        esc_attr($locale),
        esc_attr($payment_enabled),
        esc_attr($payment_amount_cents),
        esc_attr(strtolower($payment_currency))
    );
}

/**
 * @return array<int, array<string, mixed>>
 */
function medlaw_build_case_review_data(string $lang): array
{
    if ($lang === 'zh') {
        return array(
            medlaw_el_section(
                array(
                    medlaw_el_column(
                        array(
                            medlaw_el_heading('案件评估', 'xxl', 'h1'),
                            medlaw_el_text('<p>请通过安全多步骤表单提交产品、诊断与时间线信息，用于律师团队评估。</p>'),
                        ),
                        100
                    ),
                ),
                array('content_width' => 'boxed')
            ),
            medlaw_el_section(
                array(
                    medlaw_el_column(
                        array(
                            medlaw_el_widget('html', array('html' => medlaw_case_review_mount_html('zh'))),
                        ),
                        70
                    ),
                    medlaw_el_column(
                        array(
                            medlaw_el_heading('提交说明', 'large', 'h3'),
                            medlaw_el_text('<ul><li>提交后不自动形成律师与当事人关系。</li><li>请勿上传与本案无关的敏感资料。</li><li>律师会在审阅后通过预设联系方式跟进。</li></ul>'),
                            medlaw_el_text('<p class="has-small-font-size">本网站内容仅供一般信息参考，不构成法律意见。提交信息本身不会自动形成律师与当事人关系。</p>'),
                        ),
                        30
                    ),
                ),
                array('content_width' => 'boxed')
            ),
        );
    }

    return array(
        medlaw_el_section(
            array(
                medlaw_el_column(
                    array(
                        medlaw_el_heading('Case Review', 'xxl', 'h1'),
                        medlaw_el_text('<p>Use the secure multi-step form to submit product, diagnosis, and timeline details for individualized review.</p>'),
                    ),
                    100
                ),
            ),
            array('content_width' => 'boxed')
        ),
        medlaw_el_section(
            array(
                medlaw_el_column(
                    array(
                        medlaw_el_widget('html', array('html' => medlaw_case_review_mount_html('en'))),
                    ),
                    70
                ),
                medlaw_el_column(
                    array(
                        medlaw_el_heading('Submission Notes', 'large', 'h3'),
                        medlaw_el_text('<ul><li>Submission alone does not create an attorney-client relationship.</li><li>Avoid unrelated confidential uploads.</li><li>Team follow-up will use your preferred contact method.</li></ul>'),
                        medlaw_el_text('<p class="has-small-font-size">This website is for general informational purposes only and does not constitute legal advice. Submitting information does not create an attorney-client relationship.</p>'),
                    ),
                    30
                ),
            ),
            array('content_width' => 'boxed')
        ),
    );
}

/**
 * @return array<int, array<string, mixed>>
 */
function medlaw_build_legal_data(WP_Post $page): array
{
    $title = (string) get_the_title($page);
    $body = trim((string) $page->post_content);
    if ($body !== '') {
        $body = do_blocks($body);
    }
    if ($body === '') {
        $body = '<p>' . esc_html__('Content is being prepared.', 'medlaw') . '</p>';
    }

    return array(
        medlaw_el_section(
            array(
                medlaw_el_column(
                    array(
                        medlaw_el_heading($title, 'xxl', 'h1'),
                        medlaw_el_text($body),
                    ),
                    100
                ),
            ),
            array('content_width' => 'boxed')
        ),
    );
}

/**
 * @return array<int, array<string, mixed>>
 */
function medlaw_build_page_data(WP_Post $page): array
{
    $lang = medlaw_page_lang((int) $page->ID);
    $key = medlaw_page_key((int) $page->ID);

    $archive_map = array(
        'product' => 'med_product',
        'injury' => 'med_injury',
        'litigation' => 'med_litigation',
        'topic' => 'med_topic',
        'update' => 'med_update',
    );

    if ($key === 'home') {
        return medlaw_build_home_data($lang);
    }

    if (isset($archive_map[$key])) {
        return medlaw_build_archive_data($archive_map[$key], $lang);
    }

    if ($key === 'about') {
        return medlaw_build_about_data($lang);
    }

    if ($key === 'case-review') {
        return medlaw_build_case_review_data($lang);
    }

    return medlaw_build_legal_data($page);
}

/**
 * @param array<int, array<string, mixed>> $data
 */
function medlaw_apply_elementor_data(int $page_id, array $data): void
{
    $json = wp_json_encode($data);
    if (!is_string($json) || $json === '') {
        return;
    }

    update_post_meta($page_id, '_elementor_edit_mode', 'builder');
    update_post_meta($page_id, '_elementor_template_type', 'wp-page');
    update_post_meta($page_id, '_elementor_version', defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : '4.0.2');
    update_post_meta($page_id, '_elementor_page_settings', array());
    update_post_meta($page_id, '_elementor_data', wp_slash($json));
    delete_post_meta($page_id, '_elementor_element_cache');
    delete_post_meta($page_id, '_elementor_css');
    delete_post_meta($page_id, '_elementor_page_assets');

    // Remove legacy shortcode seed content so editors do not fall back to shortcode view.
    wp_update_post(
        array(
            'ID' => $page_id,
            'post_content' => '',
        )
    );
}

$pages = get_posts(
    array(
        'post_type' => 'page',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'ID',
        'order' => 'ASC',
        'fields' => 'all',
        // Polylang compatibility: fetch all languages in one pass.
        'lang' => '',
    )
);

$updated = 0;
foreach ($pages as $raw_page) {
    $page_post = $raw_page instanceof WP_Post ? $raw_page : get_post((int) $raw_page);
    if (!($page_post instanceof WP_Post) || $page_post->post_type !== 'page') {
        continue;
    }

    $data = medlaw_build_page_data($page_post);
    medlaw_apply_elementor_data((int) $page_post->ID, $data);
    $updated++;

    $lang = medlaw_page_lang((int) $page_post->ID);
    $key = medlaw_page_key((int) $page_post->ID);
    echo sprintf(
        "updated page_id=%d lang=%s key=%s title=%s\n",
        (int) $page_post->ID,
        $lang,
        $key,
        (string) get_the_title($page_post)
    );
}

flush_rewrite_rules();
echo "done updated={$updated}\n";
