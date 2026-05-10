<?php

declare(strict_types=1);

/**
 * Elementor native structure audit for all published WP pages.
 *
 * Run inside WP container:
 *   php /var/www/html/scripts/audit_elementor_native.php
 */

$wpLoad = '/var/www/html/wp-load.php';
if (!is_file($wpLoad)) {
    fwrite(STDERR, "wp-load.php not found at {$wpLoad}\n");
    exit(1);
}

require $wpLoad;

if (!function_exists('get_posts')) {
    fwrite(STDERR, "WordPress bootstrap failed.\n");
    exit(1);
}

/**
 * @param mixed $node
 * @param array<string, int> $counts
 */
function medlaw_collect_widget_types($node, array &$counts): void
{
    if (!is_array($node)) {
        return;
    }

    $is_widget = isset($node['elType'], $node['widgetType']) && $node['elType'] === 'widget';
    if ($is_widget && is_string($node['widgetType']) && $node['widgetType'] !== '') {
        $counts[$node['widgetType']] = ($counts[$node['widgetType']] ?? 0) + 1;
    }

    if (isset($node['elements']) && is_array($node['elements'])) {
        foreach ($node['elements'] as $child) {
            medlaw_collect_widget_types($child, $counts);
        }
    }
}

/**
 * @param array<string, int> $counts
 */
function medlaw_widget_summary(array $counts): string
{
    if ($counts === array()) {
        return '-';
    }

    arsort($counts);
    $parts = array();
    foreach ($counts as $type => $count) {
        $parts[] = $type . ':' . $count;
    }

    return implode(', ', $parts);
}

function medlaw_route_for_page(int $postId): string
{
    $url = get_permalink($postId);
    if (!is_string($url) || $url === '') {
        return '/';
    }

    $path = (string) wp_parse_url($url, PHP_URL_PATH);
    if ($path === '') {
        return '/';
    }

    return $path;
}

/** @var array<int, WP_Post> $pages */
$pages = get_posts(
    array(
        'post_type' => 'page',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'ID',
        'order' => 'ASC',
        'lang' => '',
    )
);

$rows = array();
$passCount = 0;
$failCount = 0;

foreach ($pages as $page) {
    if (!$page instanceof WP_Post) {
        continue;
    }

    $pageId = (int) $page->ID;
    $title = (string) get_the_title($pageId);
    $lang = function_exists('pll_get_post_language') ? (string) pll_get_post_language($pageId, 'slug') : 'default';
    if ($lang === '') {
        $lang = 'default';
    }

    $editMode = (string) get_post_meta($pageId, '_elementor_edit_mode', true);
    $elementorDataRaw = (string) get_post_meta($pageId, '_elementor_data', true);
    $postContent = (string) $page->post_content;

    $hasData = trim($elementorDataRaw) !== '';
    $decoded = $hasData ? json_decode($elementorDataRaw, true) : null;
    $validJson = is_array($decoded);

    $hasShortcodeWidget = str_contains($elementorDataRaw, '"widgetType":"shortcode"');
    $hasShortcodeInContent = preg_match('/\[[a-z0-9_:-]+(?:\s[^\]]*)?\]/i', $postContent) === 1;
    $hasShortcodeInElementor = preg_match('/\[[a-z0-9_:-]+(?:\s[^\]]*)?\]/i', $elementorDataRaw) === 1;

    $widgetCounts = array();
    if ($validJson) {
        foreach ($decoded as $node) {
            medlaw_collect_widget_types($node, $widgetCounts);
        }
    }

    $pass = (
        $editMode === 'builder' &&
        $hasData &&
        $validJson &&
        !$hasShortcodeWidget &&
        !$hasShortcodeInContent &&
        !$hasShortcodeInElementor
    );

    if ($pass) {
        $passCount++;
    } else {
        $failCount++;
    }

    $rows[] = array(
        'id' => $pageId,
        'title' => $title,
        'lang' => strtoupper($lang),
        'route' => medlaw_route_for_page($pageId),
        'edit_mode' => $editMode,
        'has_data' => $hasData ? 'yes' : 'no',
        'valid_json' => $validJson ? 'yes' : 'no',
        'shortcode_widget' => $hasShortcodeWidget ? 'yes' : 'no',
        'shortcode_in_content' => $hasShortcodeInContent ? 'yes' : 'no',
        'shortcode_in_elementor' => $hasShortcodeInElementor ? 'yes' : 'no',
        'widgets' => medlaw_widget_summary($widgetCounts),
        'result' => $pass ? 'PASS' : 'FAIL',
    );
}

$generatedAt = gmdate('Y-m-d H:i:s') . ' UTC';
$total = count($rows);
$reportPath = '/var/www/html/reports/elementor-native-audit-2026-04-19.md';

$lines = array();
$lines[] = '# Elementor Native Page Audit';
$lines[] = '';
$lines[] = '- Generated at: ' . $generatedAt;
$lines[] = '- Scope: all published `page` posts';
$lines[] = '- Audit criteria: `_elementor_edit_mode=builder`, valid `_elementor_data`, no shortcode widget, no shortcode token in page content or Elementor JSON';
$lines[] = '- Result: PASS ' . $passCount . ' / ' . $total . ', FAIL ' . $failCount . ' / ' . $total;
$lines[] = '';
$lines[] = '| ID | Title | Lang | Route | Edit Mode | Data | JSON | SC Widget | SC in Content | SC in Elementor | Widgets (evidence) | Result |';
$lines[] = '|---:|---|---|---|---|---|---|---|---|---|---|---|';

foreach ($rows as $row) {
    $lines[] = sprintf(
        '| %d | %s | %s | `%s` | `%s` | %s | %s | %s | %s | %s | %s | **%s** |',
        (int) $row['id'],
        str_replace('|', '\\|', (string) $row['title']),
        (string) $row['lang'],
        (string) $row['route'],
        (string) $row['edit_mode'],
        (string) $row['has_data'],
        (string) $row['valid_json'],
        (string) $row['shortcode_widget'],
        (string) $row['shortcode_in_content'],
        (string) $row['shortcode_in_elementor'],
        str_replace('|', '\\|', (string) $row['widgets']),
        (string) $row['result']
    );
}

$lines[] = '';
if ($failCount > 0) {
    $lines[] = '## Failed Pages';
    $lines[] = '';
    foreach ($rows as $row) {
        if ($row['result'] !== 'FAIL') {
            continue;
        }
        $lines[] = sprintf(
            '- ID %d `%s` (%s) route `%s`',
            (int) $row['id'],
            (string) $row['title'],
            (string) $row['lang'],
            (string) $row['route']
        );
    }
}

wp_mkdir_p(dirname($reportPath));
file_put_contents($reportPath, implode("\n", $lines) . "\n");

echo "wrote_report={$reportPath}\n";
echo "pass={$passCount} fail={$failCount} total={$total}\n";

exit($failCount > 0 ? 2 : 0);

