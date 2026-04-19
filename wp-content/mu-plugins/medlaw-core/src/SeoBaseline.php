<?php

declare(strict_types=1);

namespace MedLaw\Core;

final class SeoBaseline
{
    /**
     * @var array<string, array{title: string, description: string}>
     */
    private const ARCHIVE_COPY = array(
        'med_product' => array(
            'title' => 'Products | MedLaw',
            'description' => 'Review product-specific records, risk signals, and linked injury or litigation pathways in a structured legal information index.',
        ),
        'med_injury' => array(
            'title' => 'Injuries | MedLaw',
            'description' => 'Compare symptom patterns, diagnosis context, and related product or litigation pathways for medical-legal review.',
        ),
        'med_litigation' => array(
            'title' => 'Litigations | MedLaw',
            'description' => 'Track litigation milestones, filing windows, and jurisdiction updates in a date-first legal information stream.',
        ),
        'med_topic' => array(
            'title' => 'Topics | MedLaw',
            'description' => 'Browse topic explainers with linked products, injuries, and litigation references for structured case-review preparation.',
        ),
        'med_update' => array(
            'title' => 'Updates | MedLaw',
            'description' => 'Read recent research, safety, and litigation updates with compliance-safe summaries for public legal information.',
        ),
    );

    public static function register(): void
    {
        add_action('save_post', array(self::class, 'ensure_post_defaults'), 20, 3);
        add_filter('wpseo_title', array(self::class, 'filter_wpseo_title'));
        add_filter('wpseo_metadesc', array(self::class, 'filter_wpseo_metadesc'));
        add_filter('pre_get_document_title', array(self::class, 'filter_fallback_title'), 20);
        add_action('wp_head', array(self::class, 'render_fallback_description'), 1);
    }

    public static function ensure_post_defaults(int $post_id, \WP_Post $post, bool $update): void
    {
        if (
            !$update ||
            (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||
            wp_is_post_revision($post_id) ||
            wp_is_post_autosave($post_id) ||
            !current_user_can('edit_post', $post_id)
        ) {
            return;
        }

        $supported = array('page', 'med_topic', 'med_product', 'med_injury', 'med_litigation', 'med_update', 'med_faq');
        if (!in_array($post->post_type, $supported, true)) {
            return;
        }

        self::ensure_excerpt($post);
        self::ensure_yoast_meta($post);
    }

    public static function filter_wpseo_title(string $title): string
    {
        $archive_copy = self::resolve_archive_copy();
        if ($archive_copy === null) {
            return $title;
        }

        return $archive_copy['title'];
    }

    public static function filter_wpseo_metadesc(string $description): string
    {
        $archive_copy = self::resolve_archive_copy();
        if ($archive_copy === null) {
            return $description;
        }

        return $archive_copy['description'];
    }

    public static function filter_fallback_title(string $title): string
    {
        if (self::yoast_active()) {
            return $title;
        }

        $archive_copy = self::resolve_archive_copy();
        if ($archive_copy === null) {
            return $title;
        }

        return $archive_copy['title'];
    }

    public static function render_fallback_description(): void
    {
        if (self::yoast_active()) {
            return;
        }

        $description = '';
        $archive_copy = self::resolve_archive_copy();
        if ($archive_copy !== null) {
            $description = $archive_copy['description'];
        } elseif (is_singular()) {
            $post = get_queried_object();
            if ($post instanceof \WP_Post) {
                $description = self::generate_description($post->post_title, (string) $post->post_excerpt, (string) $post->post_content);
            }
        }

        if ($description === '') {
            return;
        }

        echo '<meta name="description" content="' . esc_attr($description) . "\" />\n";
    }

    private static function ensure_excerpt(\WP_Post $post): void
    {
        if (trim((string) $post->post_excerpt) !== '') {
            return;
        }

        $generated_excerpt = self::generate_excerpt((string) $post->post_content);
        if ($generated_excerpt === '') {
            return;
        }

        remove_action('save_post', array(self::class, 'ensure_post_defaults'), 20);
        wp_update_post(
            array(
                'ID' => (int) $post->ID,
                'post_excerpt' => $generated_excerpt,
            )
        );
        add_action('save_post', array(self::class, 'ensure_post_defaults'), 20, 3);
    }

    private static function ensure_yoast_meta(\WP_Post $post): void
    {
        if (!self::yoast_active()) {
            return;
        }

        $metadesc_key = '_yoast_wpseo_metadesc';
        $title_key = '_yoast_wpseo_title';

        $description = (string) get_post_meta($post->ID, $metadesc_key, true);
        if ($description === '') {
            update_post_meta(
                $post->ID,
                $metadesc_key,
                self::generate_description((string) $post->post_title, (string) $post->post_excerpt, (string) $post->post_content)
            );
        }

        $seo_title = (string) get_post_meta($post->ID, $title_key, true);
        if ($seo_title === '') {
            update_post_meta($post->ID, $title_key, sprintf('%s | MedLaw', wp_strip_all_tags((string) $post->post_title)));
        }
    }

    private static function generate_excerpt(string $content): string
    {
        $text = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags((string) $content)));
        if ($text === '') {
            return '';
        }

        return wp_html_excerpt($text, 170, '…');
    }

    private static function generate_description(string $title, string $excerpt, string $content): string
    {
        $seed = trim((string) $excerpt);
        if ($seed === '') {
            $seed = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags((string) $content)));
        }
        if ($seed === '') {
            $seed = trim(wp_strip_all_tags($title)) . ' legal information and case support updates.';
        }

        return wp_html_excerpt($seed, 158, '…');
    }

    /**
     * @return array{title: string, description: string}|null
     */
    private static function resolve_archive_copy(): ?array
    {
        if (!is_post_type_archive()) {
            return null;
        }

        $post_type = get_query_var('post_type');
        if (is_array($post_type)) {
            $post_type = (string) reset($post_type);
        }

        if (!is_string($post_type) || $post_type === '') {
            return null;
        }

        return self::ARCHIVE_COPY[$post_type] ?? null;
    }

    private static function yoast_active(): bool
    {
        return class_exists('WPSEO_Meta');
    }
}

