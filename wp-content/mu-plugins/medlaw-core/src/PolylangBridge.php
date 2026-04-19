<?php

declare(strict_types=1);

namespace MedLaw\Core;

final class PolylangBridge
{
    public static function register(): void
    {
        add_shortcode('medlaw_language_switcher', array(self::class, 'language_switcher_shortcode'));
        add_filter('pll_get_post_types', array(self::class, 'register_post_types_for_polylang'), 10, 2);
        add_filter('pll_get_taxonomies', array(self::class, 'register_taxonomies_for_polylang'), 10, 2);
        add_action('init', array(self::class, 'ensure_polylang_runtime_settings'), 20);
        add_action('init', array(self::class, 'register_language_rewrite_rules'), 30);
        add_action('init', array(self::class, 'register_polylang_strings'), 25);
    }

    public static function register_post_types_for_polylang(array $post_types, bool $is_settings): array
    {
        $custom = array(
            'med_topic' => 'med_topic',
            'med_product' => 'med_product',
            'med_injury' => 'med_injury',
            'med_litigation' => 'med_litigation',
            'med_update' => 'med_update',
            'med_faq' => 'med_faq',
            'med_profile' => 'med_profile',
        );

        return array_merge($post_types, $custom);
    }

    public static function register_taxonomies_for_polylang(array $taxonomies, bool $is_settings): array
    {
        $custom = array(
            'med_topic_area' => 'med_topic_area',
            'med_product_type' => 'med_product_type',
            'med_injury_system' => 'med_injury_system',
            'med_diagnosis_type' => 'med_diagnosis_type',
            'med_litigation_stage' => 'med_litigation_stage',
            'med_jurisdiction' => 'med_jurisdiction',
            'med_update_type' => 'med_update_type',
            'med_faq_group' => 'med_faq_group',
            'med_language_capability' => 'med_language_capability',
        );

        return array_merge($taxonomies, $custom);
    }

    public static function ensure_polylang_runtime_settings(): void
    {
        if (!function_exists('pll_the_languages')) {
            return;
        }

        $options = get_option('polylang');
        if (!is_array($options)) {
            return;
        }

        $post_types = isset($options['post_types']) && is_array($options['post_types']) ? $options['post_types'] : array();
        $taxonomies = isset($options['taxonomies']) && is_array($options['taxonomies']) ? $options['taxonomies'] : array();

        $required_post_types = array(
            'med_topic',
            'med_product',
            'med_injury',
            'med_litigation',
            'med_update',
            'med_faq',
            'med_profile',
        );
        $required_taxonomies = array(
            'med_topic_area',
            'med_product_type',
            'med_injury_system',
            'med_diagnosis_type',
            'med_litigation_stage',
            'med_jurisdiction',
            'med_update_type',
            'med_faq_group',
            'med_language_capability',
        );

        $changed = false;
        foreach ($required_post_types as $post_type) {
            if (!in_array($post_type, $post_types, true)) {
                $post_types[] = $post_type;
                $changed = true;
            }
        }

        foreach ($required_taxonomies as $taxonomy) {
            if (!in_array($taxonomy, $taxonomies, true)) {
                $taxonomies[] = $taxonomy;
                $changed = true;
            }
        }

        if (!$changed) {
            return;
        }

        $options['post_types'] = array_values(array_unique(array_map('sanitize_key', $post_types)));
        $options['taxonomies'] = array_values(array_unique(array_map('sanitize_key', $taxonomies)));

        update_option('polylang', $options, false);
        flush_rewrite_rules(false);
    }

    public static function register_polylang_strings(): void
    {
        if (!function_exists('pll_register_string')) {
            return;
        }

        pll_register_string('medlaw_disclaimer_en', 'This site is for general information and does not provide legal advice.', 'medlaw');
        pll_register_string('medlaw_disclaimer_zh', '本网站仅提供一般信息，不构成法律意见。', 'medlaw');
    }

    public static function register_language_rewrite_rules(): void
    {
        if (!function_exists('pll_the_languages')) {
            return;
        }

        $single_map = array(
            'med_topic' => 'topic',
            'med_product' => 'product',
            'med_injury' => 'injury',
            'med_litigation' => 'litigation',
            'med_update' => 'update',
            'med_faq' => 'faq',
            'med_profile' => 'profile',
        );

        foreach ($single_map as $query_var => $slug) {
            add_rewrite_rule(
                '^zh/' . preg_quote($slug, '/') . '/([^/]+)/?$',
                'index.php?lang=zh&' . $query_var . '=$matches[1]',
                'top'
            );
        }

        $archive_map = array(
            'topic' => 'med_topic',
            'product' => 'med_product',
            'injury' => 'med_injury',
            'litigation' => 'med_litigation',
            'update' => 'med_update',
        );

        foreach ($archive_map as $slug => $post_type) {
            add_rewrite_rule(
                '^zh/' . preg_quote($slug, '/') . '/?$',
                'index.php?lang=zh&post_type=' . $post_type,
                'top'
            );
        }

        self::maybe_flush_language_rewrite_rules();
    }

    private static function maybe_flush_language_rewrite_rules(): void
    {
        $key = 'medlaw_polylang_rewrite_rules_version';
        $installed = (string) get_option($key, '');
        if ($installed === MEDLAW_CORE_VERSION) {
            return;
        }

        flush_rewrite_rules(false);
        update_option($key, MEDLAW_CORE_VERSION, false);
    }

    public static function language_switcher_shortcode(): string
    {
        $links = array();
        $rendered_slugs = array();
        $current = function_exists('pll_current_language') ? sanitize_key((string) pll_current_language('slug')) : '';

        if (function_exists('pll_the_languages')) {
            $raw = pll_the_languages(
                array(
                    'raw' => 1,
                    'hide_if_no_translation' => 0,
                    'hide_current' => 0,
                )
            );

            if (is_array($raw)) {
                foreach ($raw as $lang) {
                    if (!isset($lang['slug'], $lang['url'], $lang['name'])) {
                        continue;
                    }
                    $slug = sanitize_key((string) $lang['slug']);
                    if (!in_array($slug, array('en', 'zh'), true)) {
                        continue;
                    }

                    $is_current = !empty($lang['current_lang']) || $slug === $current;
                    $links[] = sprintf(
                        '<a class="medlaw-lang-link%s" href="%s">%s</a>',
                        $is_current ? ' is-current' : '',
                        esc_url((string) $lang['url']),
                        esc_html(strtoupper($slug))
                    );
                    $rendered_slugs[$slug] = true;
                }
            }
        }

        if (function_exists('pll_languages_list') && function_exists('pll_home_url')) {
            $available = pll_languages_list(array('fields' => 'slug'));
            if (is_array($available)) {
                foreach ($available as $slug) {
                    $slug = sanitize_key((string) $slug);
                    if (!in_array($slug, array('en', 'zh'), true)) {
                        continue;
                    }
                    if (isset($rendered_slugs[$slug])) {
                        continue;
                    }

                    $links[] = sprintf(
                        '<a class="medlaw-lang-link%s" href="%s">%s</a>',
                        $slug === $current ? ' is-current' : '',
                        esc_url((string) pll_home_url($slug)),
                        esc_html(strtoupper($slug))
                    );
                    $rendered_slugs[$slug] = true;
                }
            }
        }

        if ($links === array()) {
            $links[] = '<a class="medlaw-lang-link" href="/en/">EN</a>';
            $links[] = '<a class="medlaw-lang-link" href="/zh/">ZH</a>';
        }

        return '<div class="medlaw-lang-switcher">' . implode('', $links) . '</div>';
    }
}
