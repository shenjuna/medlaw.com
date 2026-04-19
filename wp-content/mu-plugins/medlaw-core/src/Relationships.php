<?php

declare(strict_types=1);

namespace MedLaw\Core;

final class Relationships
{
    public static function table_name(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'medlaw_relations';
    }

    public static function maybe_migrate(): void
    {
        if (!self::can_run_migration()) {
            return;
        }

        $installed = get_option('medlaw_relations_schema_version', '0');
        if ($installed === MEDLAW_CORE_VERSION) {
            return;
        }

        global $wpdb;
        $table = self::table_name();
        $charset_collate = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $sql = "CREATE TABLE {$table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            from_type VARCHAR(32) NOT NULL,
            from_id BIGINT UNSIGNED NOT NULL,
            to_type VARCHAR(32) NOT NULL,
            to_id BIGINT UNSIGNED NOT NULL,
            relation_type VARCHAR(64) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            note TEXT NULL,
            lang VARCHAR(8) NOT NULL DEFAULT 'en',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_from (from_type, from_id, relation_type, lang, sort_order),
            KEY idx_to (to_type, to_id, relation_type, lang, sort_order),
            UNIQUE KEY uniq_edge (from_type, from_id, to_type, to_id, relation_type, lang)
        ) {$charset_collate};";

        dbDelta($sql);
        update_option('medlaw_relations_schema_version', MEDLAW_CORE_VERSION, false);
    }

    private static function can_run_migration(): bool
    {
        global $wpdb;
        $options_table = (string) $wpdb->options;
        $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $options_table));
        return $exists === $options_table;
    }

    public static function upsert(array $edge): bool
    {
        global $wpdb;
        $table = self::table_name();
        $defaults = array(
            'note' => null,
            'sort_order' => 0,
            'lang' => 'en',
        );
        $edge = array_merge($defaults, $edge);

        return (bool) $wpdb->replace(
            $table,
            array(
                'from_type' => sanitize_key((string) $edge['from_type']),
                'from_id' => (int) $edge['from_id'],
                'to_type' => sanitize_key((string) $edge['to_type']),
                'to_id' => (int) $edge['to_id'],
                'relation_type' => sanitize_key((string) $edge['relation_type']),
                'sort_order' => (int) $edge['sort_order'],
                'note' => is_null($edge['note']) ? null : sanitize_text_field((string) $edge['note']),
                'lang' => sanitize_key((string) $edge['lang']),
            ),
            array('%s', '%d', '%s', '%d', '%s', '%d', '%s', '%s')
        );
    }

    public static function find(string $from_type, int $from_id, string $relation_type = '', string $lang = 'en'): array
    {
        global $wpdb;
        $table = self::table_name();
        $query = "SELECT * FROM {$table} WHERE from_type = %s AND from_id = %d AND lang = %s";
        $args = array($from_type, $from_id, $lang);

        if ($relation_type !== '') {
            $query .= " AND relation_type = %s";
            $args[] = $relation_type;
        }

        $query .= " ORDER BY sort_order ASC, id ASC";
        return $wpdb->get_results($wpdb->prepare($query, $args), ARRAY_A) ?: array();
    }
}
