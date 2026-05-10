<?php

declare(strict_types=1);

namespace MedLaw\Core;

final class ContentMap
{
    private const MENU_SLUG = 'litigation-authority-content-map';
    private const ACTIVE_ROUTES_QUERY_VAR = 'medlaw_active_routes';

    public static function register(): void
    {
        add_action('admin_menu', array(self::class, 'register_menu'));
        add_filter('views_edit-page', array(self::class, 'register_views_link'));
        add_filter('manage_pages_columns', array(self::class, 'register_page_columns'));
        add_action('manage_pages_custom_column', array(self::class, 'render_page_columns'), 10, 2);
        add_filter('page_row_actions', array(self::class, 'register_row_actions'), 10, 2);
        add_action('pre_get_posts', array(self::class, 'filter_active_routes_view'));
        add_action('admin_head-edit.php', array(self::class, 'print_page_list_styles'));
        add_action('admin_head', array(self::class, 'print_content_map_styles'));
    }

    public static function register_menu(): void
    {
        add_submenu_page(
            'edit.php?post_type=page',
            __('Content Map', 'medlaw'),
            __('Content Map', 'medlaw'),
            'edit_pages',
            self::MENU_SLUG,
            array(self::class, 'render_content_map_page')
        );
    }

    /**
     * @param array<string, string> $views
     * @return array<string, string>
     */
    public static function register_views_link(array $views): array
    {
        $count = (int) (wp_count_posts('page')->publish ?? 0);
        $is_current = isset($_GET[self::ACTIVE_ROUTES_QUERY_VAR]) && $_GET[self::ACTIVE_ROUTES_QUERY_VAR] === '1';
        $url = add_query_arg(
            array(
                'post_type' => 'page',
                self::ACTIVE_ROUTES_QUERY_VAR => '1',
            ),
            admin_url('edit.php')
        );

        $views['medlaw_active_routes'] = sprintf(
            '<a href="%s" class="%s">%s</a>',
            esc_url($url),
            $is_current ? 'current' : '',
            esc_html(sprintf(__('Active Routes (%d)', 'medlaw'), $count))
        );

        return $views;
    }

    /**
     * @param array<string, string> $columns
     * @return array<string, string>
     */
    public static function register_page_columns(array $columns): array
    {
        $new_columns = array();
        foreach ($columns as $key => $label) {
            $new_columns[$key] = $label;
            if ($key === 'title') {
                $new_columns['medlaw_public_route'] = __('Public Route', 'medlaw');
                $new_columns['medlaw_editor_mode'] = __('Editor Mode', 'medlaw');
            }
        }

        return $new_columns;
    }

    public static function render_page_columns(string $column_name, int $post_id): void
    {
        $post = get_post($post_id);
        if (!$post instanceof \WP_Post || $post->post_type !== 'page') {
            return;
        }

        if ($column_name === 'medlaw_public_route') {
            $route = self::resolve_route($post);
            $language = self::resolve_language_label($post_id);
            $status = ucfirst((string) $post->post_status);
            echo '<span class="medlaw-public-route"><code>' . esc_html($route) . '</code></span>';
            echo '<span class="medlaw-public-route-meta">' . esc_html(sprintf('%s · %s', $language, $status)) . '</span>';
            return;
        }

        if ($column_name === 'medlaw_editor_mode') {
            $mode = self::resolve_editor_mode($post);
            echo '<span class="medlaw-editor-mode medlaw-editor-mode-' . esc_attr($mode['key']) . '">' . esc_html($mode['label']) . '</span>';
            if ($mode['context'] !== '') {
                echo '<span class="medlaw-editor-mode-context">' . esc_html($mode['context']) . '</span>';
            }
        }
    }

    /**
     * @param array<string, string> $actions
     * @return array<string, string>
     */
    public static function register_row_actions(array $actions, \WP_Post $post): array
    {
        if ($post->post_type !== 'page') {
            return $actions;
        }

        $elementor_mode = (string) get_post_meta((int) $post->ID, '_elementor_edit_mode', true);
        if ($elementor_mode === 'builder') {
            $elementor_url = add_query_arg(
                array(
                    'post' => (int) $post->ID,
                    'action' => 'elementor',
                ),
                admin_url('post.php')
            );
            $actions['medlaw_edit_elementor'] = '<a href="' . esc_url($elementor_url) . '">' . esc_html__('Edit with Elementor', 'medlaw') . '</a>';
        }

        $url = add_query_arg(
            array(
                'post_type' => 'page',
                'page' => self::MENU_SLUG,
                'highlight' => (int) $post->ID,
            ),
            admin_url('edit.php')
        );

        $actions['medlaw_content_map'] = '<a href="' . esc_url($url) . '">' . esc_html__('Content Map', 'medlaw') . '</a>';
        return $actions;
    }

    public static function filter_active_routes_view(\WP_Query $query): void
    {
        if (!is_admin() || !$query->is_main_query()) {
            return;
        }

        if (($query->get('post_type') ?? '') !== 'page') {
            return;
        }

        if (!isset($_GET[self::ACTIVE_ROUTES_QUERY_VAR]) || $_GET[self::ACTIVE_ROUTES_QUERY_VAR] !== '1') {
            return;
        }

        $query->set('post_status', array('publish'));
    }

    public static function render_content_map_page(): void
    {
        if (!current_user_can('edit_pages')) {
            wp_die(esc_html__('You do not have permission to view this page.', 'medlaw'));
        }

        $rows = self::build_page_rows();
        $groups = self::group_rows_by_section($rows);
        $dynamic_rows = self::build_dynamic_archive_rows();
        $stats = self::build_stats($rows, $dynamic_rows);
        $highlight_id = isset($_GET['highlight']) ? (int) $_GET['highlight'] : 0;

        echo '<div class="wrap medlaw-content-map-wrap">';
        echo '<h1>' . esc_html__('Public Route Content Map', 'medlaw') . '</h1>';
        echo '<p class="description">' . esc_html__('Use this map to locate where each public route is edited in WordPress and what is locked by the theme.', 'medlaw') . '</p>';
        echo '<p class="medlaw-content-map-stats">';
        echo esc_html(
            sprintf(
                __('Active routes: %1$d   Direct content: %2$d   Partial content: %3$d   Template-driven: %4$d   Dynamic archive: %5$d', 'medlaw'),
                $stats['active'],
                $stats['direct'],
                $stats['partial'],
                $stats['template'],
                $stats['dynamic']
            )
        );
        echo '</p>';

        foreach ($groups as $section_title => $section_rows) {
            self::render_group_table($section_title, $section_rows, $highlight_id);
        }

        if ($dynamic_rows !== array()) {
            self::render_group_table(__('Dynamic Archives', 'medlaw'), $dynamic_rows, $highlight_id);
        }

        echo '</div>';
    }

    public static function print_page_list_styles(): void
    {
        $screen = get_current_screen();
        if (!$screen || $screen->id !== 'edit-page') {
            return;
        }

        echo '<style>
            .column-medlaw_public_route { width: 19%; }
            .column-medlaw_editor_mode { width: 14%; }
            .medlaw-public-route code { background: #f3f4f6; padding: 2px 6px; border-radius: 4px; }
            .medlaw-public-route-meta, .medlaw-editor-mode-context { display: block; color: #6b7280; margin-top: 4px; font-size: 12px; }
            .medlaw-editor-mode { display: inline-block; border-radius: 999px; padding: 2px 10px; font-size: 12px; font-weight: 600; }
            .medlaw-editor-mode-template-driven { background: #dbeafe; color: #1d4ed8; }
            .medlaw-editor-mode-partial-content { background: #fef3c7; color: #92400e; }
            .medlaw-editor-mode-direct-content { background: #dcfce7; color: #166534; }
            .medlaw-editor-mode-dynamic-archive { background: #e5e7eb; color: #374151; }
        </style>';
    }

    public static function print_content_map_styles(): void
    {
        if (
            !is_admin() ||
            !isset($_GET['page']) ||
            sanitize_key((string) $_GET['page']) !== self::MENU_SLUG
        ) {
            return;
        }

        echo '<style>
            .medlaw-content-map-wrap .medlaw-content-map-stats {
                margin: 10px 0 18px;
                font-size: 14px;
                font-weight: 600;
                color: #1f2937;
            }
            .medlaw-content-map-group {
                margin-top: 26px;
            }
            .medlaw-content-map-group h2 {
                margin-bottom: 6px;
            }
            .medlaw-content-map-note {
                margin: 0 0 12px;
                color: #4b5563;
            }
            .medlaw-content-map-table th {
                font-weight: 600;
            }
            .medlaw-content-map-table td code {
                background: #f3f4f6;
                padding: 2px 6px;
                border-radius: 4px;
            }
            .medlaw-content-map-table td .medlaw-page-id,
            .medlaw-content-map-table td .medlaw-route-meta,
            .medlaw-content-map-table td .medlaw-mode-context {
                display: block;
                margin-top: 4px;
                color: #6b7280;
            }
            .medlaw-editor-mode { display: inline-block; border-radius: 999px; padding: 2px 10px; font-size: 12px; font-weight: 600; }
            .medlaw-editor-mode-template-driven { background: #dbeafe; color: #1d4ed8; }
            .medlaw-editor-mode-partial-content { background: #fef3c7; color: #92400e; }
            .medlaw-editor-mode-direct-content { background: #dcfce7; color: #166534; }
            .medlaw-editor-mode-dynamic-archive { background: #e5e7eb; color: #374151; }
            .medlaw-content-map-table tr.is-highlight {
                background: #fff7ed;
            }
            .medlaw-content-map-actions {
                display: inline-flex;
                gap: 8px;
                align-items: center;
                flex-wrap: wrap;
            }
            .medlaw-content-map-actions a.button {
                margin: 0;
            }
        </style>';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function build_page_rows(): array
    {
        /** @var array<int, \WP_Post> $pages */
        $pages = get_posts(
            array(
                'post_type' => 'page',
                'post_status' => array('publish'),
                'posts_per_page' => -1,
                'orderby' => array(
                    'menu_order' => 'ASC',
                    'title' => 'ASC',
                ),
            )
        );

        $rows = array();
        foreach ($pages as $page) {
            $mode = self::resolve_editor_mode($page);
            $guide = self::resolve_mode_guide($mode['key'], $mode['context']);
            $elementor_url = '';
            if ((string) get_post_meta((int) $page->ID, '_elementor_edit_mode', true) === 'builder') {
                $elementor_url = add_query_arg(
                    array(
                        'post' => (int) $page->ID,
                        'action' => 'elementor',
                    ),
                    admin_url('post.php')
                );
            }

            $rows[] = array(
                'section' => self::resolve_section_title($page),
                'route' => self::resolve_route($page),
                'route_meta' => sprintf('%s · %s', self::resolve_language_label((int) $page->ID), ucfirst((string) $page->post_status)),
                'page_title' => get_the_title($page->ID) ?: __('(no title)', 'medlaw'),
                'page_id' => (int) $page->ID,
                'mode' => $mode,
                'edit_here' => $guide['edit_here'],
                'locked_by_theme' => $guide['locked_by_theme'],
                'edit_url' => get_edit_post_link($page->ID, 'raw') ?: '',
                'elementor_url' => $elementor_url,
                'view_url' => get_permalink($page->ID) ?: '',
            );
        }

        return $rows;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<string, array<int, array<string, mixed>>>
     */
    private static function group_rows_by_section(array $rows): array
    {
        $groups = array();
        foreach ($rows as $row) {
            $section = (string) $row['section'];
            if (!isset($groups[$section])) {
                $groups[$section] = array();
            }
            $groups[$section][] = $row;
        }

        ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);
        return $groups;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function build_dynamic_archive_rows(): array
    {
        $rows = array();
        $post_types = array('med_product', 'med_injury', 'med_litigation', 'med_topic', 'med_update');
        foreach ($post_types as $post_type) {
            $obj = get_post_type_object($post_type);
            if (!$obj) {
                continue;
            }

            $archive_url = get_post_type_archive_link($post_type);
            if (!is_string($archive_url) || $archive_url === '') {
                continue;
            }

            $path = (string) parse_url($archive_url, PHP_URL_PATH);
            if ($path === '') {
                $path = '/';
            }
            if ($path !== '/') {
                $path = '/' . trim($path, '/') . '/';
            }

            $rows[] = array(
                'section' => __('Dynamic Archives', 'medlaw'),
                'route' => $path,
                'route_meta' => __('Archive shell', 'medlaw'),
                'page_title' => (string) ($obj->labels->name ?? $post_type),
                'page_id' => 0,
                'mode' => array(
                    'key' => 'dynamic-archive',
                    'label' => __('Dynamic Archive', 'medlaw'),
                    'context' => $post_type,
                ),
                'edit_here' => __('Edit archive entries in the related post type list.', 'medlaw'),
                'locked_by_theme' => __('Archive page shell and sidebar modules are template-driven.', 'medlaw'),
                'edit_url' => admin_url('edit.php?post_type=' . urlencode($post_type)),
                'view_url' => $archive_url,
            );
        }

        return $rows;
    }

    /**
     * @param array<int, array<string, mixed>> $page_rows
     * @param array<int, array<string, mixed>> $dynamic_rows
     * @return array<string, int>
     */
    private static function build_stats(array $page_rows, array $dynamic_rows): array
    {
        $stats = array(
            'active' => count($page_rows) + count($dynamic_rows),
            'direct' => 0,
            'partial' => 0,
            'template' => 0,
            'dynamic' => count($dynamic_rows),
        );

        foreach ($page_rows as $row) {
            $mode = (string) ($row['mode']['key'] ?? '');
            if ($mode === 'direct-content') {
                $stats['direct']++;
            } elseif ($mode === 'partial-content') {
                $stats['partial']++;
            } else {
                $stats['template']++;
            }
        }

        return $stats;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private static function render_group_table(string $title, array $rows, int $highlight_id): void
    {
        echo '<section class="medlaw-content-map-group">';
        echo '<h2>' . esc_html($title) . '</h2>';
        echo '<p class="medlaw-content-map-note">' . esc_html__('These pages belong to the active public route map.', 'medlaw') . '</p>';
        echo '<table class="widefat striped medlaw-content-map-table">';
        echo '<thead><tr>';
        echo '<th>' . esc_html__('Route', 'medlaw') . '</th>';
        echo '<th>' . esc_html__('Page', 'medlaw') . '</th>';
        echo '<th>' . esc_html__('Editor Mode', 'medlaw') . '</th>';
        echo '<th>' . esc_html__('Edit Here', 'medlaw') . '</th>';
        echo '<th>' . esc_html__('Locked By Theme', 'medlaw') . '</th>';
        echo '<th>' . esc_html__('Actions', 'medlaw') . '</th>';
        echo '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $is_highlight = $highlight_id > 0 && $highlight_id === (int) ($row['page_id'] ?? 0);
            echo '<tr' . ($is_highlight ? ' class="is-highlight"' : '') . '>';
            echo '<td><code>' . esc_html((string) $row['route']) . '</code><span class="medlaw-route-meta">' . esc_html((string) $row['route_meta']) . '</span></td>';
            echo '<td>' . esc_html((string) $row['page_title']);
            if (!empty($row['page_id'])) {
                echo '<span class="medlaw-page-id">ID ' . esc_html((string) $row['page_id']) . '</span>';
            }
            echo '</td>';
            echo '<td>';
            echo '<span class="medlaw-editor-mode medlaw-editor-mode-' . esc_attr((string) $row['mode']['key']) . '">' . esc_html((string) $row['mode']['label']) . '</span>';
            if ((string) ($row['mode']['context'] ?? '') !== '') {
                echo '<span class="medlaw-mode-context">' . esc_html((string) $row['mode']['context']) . '</span>';
            }
            echo '</td>';
            echo '<td>' . esc_html((string) $row['edit_here']) . '</td>';
            echo '<td>' . esc_html((string) $row['locked_by_theme']) . '</td>';
            echo '<td><span class="medlaw-content-map-actions">';
            if ((string) $row['edit_url'] !== '') {
                echo '<a class="button button-small" href="' . esc_url((string) $row['edit_url']) . '">' . esc_html__('Edit', 'medlaw') . '</a>';
            }
            if ((string) ($row['elementor_url'] ?? '') !== '') {
                echo '<a class="button button-small button-primary" href="' . esc_url((string) $row['elementor_url']) . '">' . esc_html__('Edit with Elementor', 'medlaw') . '</a>';
            }
            if ((string) $row['view_url'] !== '') {
                echo '<a class="button button-small" href="' . esc_url((string) $row['view_url']) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('View', 'medlaw') . '</a>';
            }
            echo '</span></td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
        echo '</section>';
    }

    /**
     * @return array{key: string, label: string, context: string}
     */
    private static function resolve_editor_mode(\WP_Post $post): array
    {
        $elementor_mode = (string) get_post_meta((int) $post->ID, '_elementor_edit_mode', true);
        $has_elementor_data = trim((string) get_post_meta((int) $post->ID, '_elementor_data', true)) !== '';

        if ($elementor_mode === 'builder' && $has_elementor_data) {
            return array(
                'key' => 'direct-content',
                'label' => __('Direct Content', 'medlaw'),
                'context' => 'elementor',
            );
        }

        $front_page_id = (int) get_option('page_on_front');
        $posts_page_id = (int) get_option('page_for_posts');
        $template = get_page_template_slug($post->ID);

        if ($front_page_id > 0 && $post->ID === $front_page_id) {
            return array(
                'key' => 'template-driven',
                'label' => __('Template-Driven', 'medlaw'),
                'context' => 'front-page',
            );
        }

        if ($posts_page_id > 0 && $post->ID === $posts_page_id) {
            return array(
                'key' => 'dynamic-archive',
                'label' => __('Dynamic Archive', 'medlaw'),
                'context' => 'posts-index',
            );
        }

        if (is_string($template) && $template !== '' && $template !== 'default') {
            return array(
                'key' => 'partial-content',
                'label' => __('Partial Content', 'medlaw'),
                'context' => basename($template),
            );
        }

        if (trim((string) $post->post_content) === '') {
            return array(
                'key' => 'template-driven',
                'label' => __('Template-Driven', 'medlaw'),
                'context' => 'empty-content',
            );
        }

        return array(
            'key' => 'direct-content',
            'label' => __('Direct Content', 'medlaw'),
            'context' => 'block-editor',
        );
    }

    /**
     * @return array{edit_here: string, locked_by_theme: string}
     */
    private static function resolve_mode_guide(string $mode_key, string $mode_context = ''): array
    {
        if ($mode_key === 'template-driven') {
            return array(
                'edit_here' => __('Use controlled page fields and template parts. Core shell is assembled by the theme.', 'medlaw'),
                'locked_by_theme' => __('Header/footer, shared modules, and layout rails are not edited as freeform page content.', 'medlaw'),
            );
        }

        if ($mode_key === 'partial-content') {
            return array(
                'edit_here' => __('Edit intro and approved body sections in the block editor.', 'medlaw'),
                'locked_by_theme' => __('Route cards, sidebar modules, and generated archive structures remain theme-driven.', 'medlaw'),
            );
        }

        if ($mode_key === 'dynamic-archive') {
            return array(
                'edit_here' => __('Edit posts inside the linked post type list.', 'medlaw'),
                'locked_by_theme' => __('Archive shell and navigation modules are template-driven.', 'medlaw'),
            );
        }

        if ($mode_context === 'elementor') {
            return array(
                'edit_here' => __('Use "Edit with Elementor" for click-to-edit text and sections (WYSIWYG).', 'medlaw'),
                'locked_by_theme' => __('Global header/footer shell and design tokens remain shared for consistency.', 'medlaw'),
            );
        }

        return array(
            'edit_here' => __('Edit title/body blocks directly in the page editor (WYSIWYG).', 'medlaw'),
            'locked_by_theme' => __('Only global header/footer and shared style tokens are theme-controlled.', 'medlaw'),
        );
    }

    private static function resolve_route(\WP_Post $post): string
    {
        $url = get_permalink($post->ID);
        if (!is_string($url) || $url === '') {
            $uri = get_page_uri($post->ID);
            if (!is_string($uri) || $uri === '') {
                return '/';
            }

            return '/' . trim($uri, '/') . '/';
        }

        $path = (string) parse_url($url, PHP_URL_PATH);
        if ($path === '') {
            return '/';
        }

        if ($path !== '/') {
            $path = '/' . trim($path, '/') . '/';
        }

        return $path;
    }

    private static function resolve_language_label(int $post_id): string
    {
        if (function_exists('pll_get_post_language')) {
            $language = pll_get_post_language($post_id, 'slug');
            if (is_string($language) && $language !== '') {
                return strtoupper($language);
            }
        }

        return __('Default', 'medlaw');
    }

    private static function resolve_section_title(\WP_Post $post): string
    {
        $front_page_id = (int) get_option('page_on_front');
        if ($front_page_id > 0 && $post->ID === $front_page_id) {
            return __('Home', 'medlaw');
        }

        $ancestors = get_post_ancestors($post->ID);
        if ($ancestors === array()) {
            $title = get_the_title($post->ID);
            return is_string($title) && $title !== '' ? $title : __('Ungrouped', 'medlaw');
        }

        $root_id = (int) end($ancestors);
        $root_title = get_the_title($root_id);
        return is_string($root_title) && $root_title !== '' ? $root_title : __('Ungrouped', 'medlaw');
    }
}
