<?php
/**
 * Plugin Name: MedLaw Editor Controls
 * Description: Header/Footer editable controls for legal-content operators with shortcode output in block templates.
 * Version: 0.2.0
 * Author: MedLaw
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

final class MedLaw_Editor_Controls
{
    private const OPTION_KEY = 'medlaw_editor_controls';
    private const PAGE_SLUG = 'medlaw-header-footer-editor';
    private const CAPABILITY = 'edit_pages';

    /**
     * @return array<string, string>
     */
    private static function defaults(): array
    {
        return array(
            'header_topbar_eyebrow' => 'Medical-legal information and case support',
            'header_contact_email' => 'info@medlaw.com',
            'header_contact_response' => 'Response within one business day',
            'header_brand_subline' => 'LEGAL REVIEW & CASE SUPPORT',
            'header_cta_label' => 'Free Case Review',
            'header_cta_url' => '/case-review/',

            'footer_brand_title' => 'MedLaw Group',
            'footer_brand_subtitle' => 'LEGAL REVIEW & CASE SUPPORT',
            'footer_tagline' => 'Medical-legal information and confidential case review support in English and Chinese.',
            'footer_cta_label' => 'Free Case Review',
            'footer_cta_url' => '/case-review/',
            'footer_contact_email' => 'info@medlaw.com',
            'footer_contact_phone' => '+1 (202) 555-0147',
            'footer_contact_phone_href' => '+12025550147',
            'footer_contact_address' => 'San Diego, CA 92130',
            'footer_copyright_text' => '© 2026 MedLaw Group. All rights reserved.',
        );
    }

    public static function init(): void
    {
        add_action('admin_menu', array(self::class, 'register_menu'));
        add_action('init', array(self::class, 'register_polylang_strings'));
        add_action('admin_post_medlaw_save_editor_controls', array(self::class, 'handle_save'));

        add_shortcode('medlaw_header_eyebrow', array(self::class, 'shortcode_header_eyebrow'));
        add_shortcode('medlaw_header_contact', array(self::class, 'shortcode_header_contact'));
        add_shortcode('medlaw_header_brand_subline', array(self::class, 'shortcode_header_brand_subline'));
        add_shortcode('medlaw_header_cta', array(self::class, 'shortcode_header_cta'));

        add_shortcode('medlaw_footer_brand_title', array(self::class, 'shortcode_footer_brand_title'));
        add_shortcode('medlaw_footer_brand_subtitle', array(self::class, 'shortcode_footer_brand_subtitle'));
        add_shortcode('medlaw_footer_tagline', array(self::class, 'shortcode_footer_tagline'));
        add_shortcode('medlaw_footer_cta', array(self::class, 'shortcode_footer_cta'));
        add_shortcode('medlaw_footer_contact_email', array(self::class, 'shortcode_footer_contact_email'));
        add_shortcode('medlaw_footer_contact_phone', array(self::class, 'shortcode_footer_contact_phone'));
        add_shortcode('medlaw_footer_contact_address', array(self::class, 'shortcode_footer_contact_address'));
        add_shortcode('medlaw_footer_copyright', array(self::class, 'shortcode_footer_copyright'));
    }

    public static function register_polylang_strings(): void
    {
        if (!function_exists('pll_register_string')) {
            return;
        }

        foreach (self::options() as $key => $value) {
            if (!self::is_translatable_key($key)) {
                continue;
            }

            pll_register_string(
                'medlaw_' . $key,
                $value,
                'MedLaw Header/Footer',
                true
            );
        }
    }

    public static function register_menu(): void
    {
        add_submenu_page(
            'edit.php?post_type=page',
            __('Header & Footer Editor', 'medlaw'),
            __('Header/Footer Content', 'medlaw'),
            self::CAPABILITY,
            self::PAGE_SLUG,
            array(self::class, 'render_admin_page')
        );
    }

    public static function handle_save(): void
    {
        if (!current_user_can(self::CAPABILITY)) {
            wp_die(esc_html__('You do not have permission to edit this content.', 'medlaw'));
        }

        check_admin_referer('medlaw_editor_controls_save');

        $raw = isset($_POST[self::OPTION_KEY]) ? wp_unslash($_POST[self::OPTION_KEY]) : array();
        $sanitized = self::sanitize_options($raw);
        update_option(self::OPTION_KEY, $sanitized, false);

        $redirect = add_query_arg(
            array(
                'page' => self::PAGE_SLUG,
                'updated' => 'true',
            ),
            admin_url('edit.php?post_type=page')
        );

        wp_safe_redirect($redirect);
        exit;
    }

    /**
     * @param mixed $value
     * @return array<string, string>
     */
    public static function sanitize_options($value): array
    {
        $input = is_array($value) ? $value : array();
        $defaults = self::defaults();
        $output = array();

        foreach ($defaults as $key => $default) {
            $raw = isset($input[$key]) ? (string) $input[$key] : $default;
            if (str_ends_with($key, '_email')) {
                $sanitized_email = sanitize_email($raw);
                $output[$key] = $sanitized_email !== '' ? $sanitized_email : $default;
                continue;
            }

            if (str_ends_with($key, '_url')) {
                $sanitized_url = esc_url_raw($raw);
                $output[$key] = $sanitized_url !== '' ? $sanitized_url : $default;
                continue;
            }

            if ($key === 'footer_tagline') {
                $output[$key] = wp_kses_post($raw);
                continue;
            }

            $output[$key] = sanitize_text_field($raw);
        }

        return $output;
    }

    public static function render_admin_page(): void
    {
        if (!current_user_can(self::CAPABILITY)) {
            return;
        }

        $opts = self::options();
        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Header & Footer Editor', 'medlaw') . '</h1>';
        echo '<p class="description">' . esc_html__('Lawyer-friendly content controls. Update text and links here without editing templates.', 'medlaw') . '</p>';

        if (isset($_GET['updated']) && $_GET['updated'] === 'true') {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Header/Footer content updated.', 'medlaw') . '</p></div>';
        }

        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="medlaw_save_editor_controls" />';
        wp_nonce_field('medlaw_editor_controls_save');

        echo '<h2>' . esc_html__('Header', 'medlaw') . '</h2>';
        echo '<table class="form-table" role="presentation"><tbody>';
        self::render_text_row('header_topbar_eyebrow', __('Topbar Eyebrow', 'medlaw'), $opts['header_topbar_eyebrow']);
        self::render_text_row('header_contact_email', __('Topbar Email', 'medlaw'), $opts['header_contact_email'], 'email');
        self::render_text_row('header_contact_response', __('Topbar Response Text', 'medlaw'), $opts['header_contact_response']);
        self::render_text_row('header_brand_subline', __('Brand Subline', 'medlaw'), $opts['header_brand_subline']);
        self::render_text_row('header_cta_label', __('Header CTA Label', 'medlaw'), $opts['header_cta_label']);
        self::render_text_row('header_cta_url', __('Header CTA URL', 'medlaw'), $opts['header_cta_url'], 'url');
        echo '</tbody></table>';

        echo '<h2>' . esc_html__('Footer', 'medlaw') . '</h2>';
        echo '<table class="form-table" role="presentation"><tbody>';
        self::render_text_row('footer_brand_title', __('Footer Brand Title', 'medlaw'), $opts['footer_brand_title']);
        self::render_text_row('footer_brand_subtitle', __('Footer Brand Subtitle', 'medlaw'), $opts['footer_brand_subtitle']);
        self::render_editor_row('footer_tagline', __('Footer Tagline', 'medlaw'), $opts['footer_tagline']);
        self::render_text_row('footer_cta_label', __('Footer CTA Label', 'medlaw'), $opts['footer_cta_label']);
        self::render_text_row('footer_cta_url', __('Footer CTA URL', 'medlaw'), $opts['footer_cta_url'], 'url');
        self::render_text_row('footer_contact_email', __('Footer Contact Email', 'medlaw'), $opts['footer_contact_email'], 'email');
        self::render_text_row('footer_contact_phone', __('Footer Contact Phone (Visible)', 'medlaw'), $opts['footer_contact_phone']);
        self::render_text_row('footer_contact_phone_href', __('Footer Contact Phone (tel: value)', 'medlaw'), $opts['footer_contact_phone_href']);
        self::render_text_row('footer_contact_address', __('Footer Address', 'medlaw'), $opts['footer_contact_address']);
        self::render_text_row('footer_copyright_text', __('Footer Copyright', 'medlaw'), $opts['footer_copyright_text']);
        echo '</tbody></table>';

        submit_button(__('Save Header/Footer Content', 'medlaw'));
        echo '</form>';
        echo '</div>';
    }

    private static function render_text_row(string $key, string $label, string $value, string $type = 'text'): void
    {
        echo '<tr>';
        echo '<th scope="row"><label for="' . esc_attr($key) . '">' . esc_html($label) . '</label></th>';
        echo '<td><input type="' . esc_attr($type) . '" id="' . esc_attr($key) . '" name="' . esc_attr(self::OPTION_KEY . '[' . $key . ']') . '" value="' . esc_attr($value) . '" class="regular-text" /></td>';
        echo '</tr>';
    }

    private static function render_editor_row(string $key, string $label, string $value): void
    {
        echo '<tr>';
        echo '<th scope="row"><label for="' . esc_attr($key) . '">' . esc_html($label) . '</label></th>';
        echo '<td>';
        wp_editor(
            $value,
            'medlaw_' . $key,
            array(
                'textarea_name' => self::OPTION_KEY . '[' . $key . ']',
                'media_buttons' => false,
                'teeny' => true,
                'textarea_rows' => 3,
            )
        );
        echo '</td>';
        echo '</tr>';
    }

    /**
     * @return array<string, string>
     */
    private static function options(): array
    {
        $defaults = self::defaults();
        $saved = get_option(self::OPTION_KEY, array());
        if (!is_array($saved)) {
            return $defaults;
        }

        $normalized = array_map('strval', $saved);
        return array_merge($defaults, $normalized);
    }

    private static function opt(string $key): string
    {
        $opts = self::options();
        return $opts[$key] ?? '';
    }

    private static function text(string $key): string
    {
        $value = self::opt($key);
        if ($value === '' || !self::is_translatable_key($key) || !function_exists('pll__')) {
            return $value;
        }

        $translated = pll__($value);
        return is_string($translated) ? $translated : $value;
    }

    private static function is_translatable_key(string $key): bool
    {
        if (str_ends_with($key, '_url')) {
            return false;
        }

        if (str_ends_with($key, '_email')) {
            return false;
        }

        if ($key === 'footer_contact_phone_href') {
            return false;
        }

        return true;
    }

    public static function shortcode_header_eyebrow(): string
    {
        return '<p class="medlaw-topbar-eyebrow">' . esc_html(self::text('header_topbar_eyebrow')) . '</p>';
    }

    public static function shortcode_header_contact(): string
    {
        $email = self::opt('header_contact_email');
        $response = self::text('header_contact_response');

        return '<p class="medlaw-topbar-contact"><a href="' . esc_url('mailto:' . $email) . '">' . esc_html($email) . '</a><span class="medlaw-topbar-dot" aria-hidden="true">•</span><span>' . esc_html($response) . '</span></p>';
    }

    public static function shortcode_header_brand_subline(): string
    {
        return '<p class="medlaw-brand-subline">' . esc_html(self::text('header_brand_subline')) . '</p>';
    }

    public static function shortcode_header_cta(): string
    {
        $label = self::text('header_cta_label');
        $url = self::opt('header_cta_url');
        return '<p class="medlaw-header-cta-wrap"><a class="medlaw-header-cta" href="' . esc_url($url) . '">' . esc_html($label) . '</a></p>';
    }

    public static function shortcode_footer_brand_title(): string
    {
        return '<h2 class="wp-block-heading medlaw-footer-title">' . esc_html(self::text('footer_brand_title')) . '</h2>';
    }

    public static function shortcode_footer_brand_subtitle(): string
    {
        return '<p class="medlaw-footer-subtitle">' . esc_html(self::text('footer_brand_subtitle')) . '</p>';
    }

    public static function shortcode_footer_tagline(): string
    {
        return '<div class="medlaw-footer-tagline">' . wp_kses_post(self::text('footer_tagline')) . '</div>';
    }

    public static function shortcode_footer_cta(): string
    {
        return '<p class="medlaw-footer-cta-wrap"><a class="medlaw-footer-cta" href="' . esc_url(self::opt('footer_cta_url')) . '">' . esc_html(self::text('footer_cta_label')) . '</a></p>';
    }

    public static function shortcode_footer_contact_email(): string
    {
        $email = self::opt('footer_contact_email');
        return '<p class="medlaw-footer-contact-item"><span class="medlaw-footer-contact-label">Email:</span><a class="medlaw-footer-contact-value" href="' . esc_url('mailto:' . $email) . '">' . esc_html($email) . '</a></p>';
    }

    public static function shortcode_footer_contact_phone(): string
    {
        $label = self::text('footer_contact_phone');
        $href = self::opt('footer_contact_phone_href');
        return '<p class="medlaw-footer-contact-item"><span class="medlaw-footer-contact-label">Phone:</span><a class="medlaw-footer-contact-value" href="' . esc_url('tel:' . $href) . '">' . esc_html($label) . '</a></p>';
    }

    public static function shortcode_footer_contact_address(): string
    {
        return '<p class="medlaw-footer-contact-item"><span class="medlaw-footer-contact-label">Address:</span><span class="medlaw-footer-contact-value">' . esc_html(self::text('footer_contact_address')) . '</span></p>';
    }

    public static function shortcode_footer_copyright(): string
    {
        return '<p>' . esc_html(self::text('footer_copyright_text')) . '</p>';
    }
}

MedLaw_Editor_Controls::init();
