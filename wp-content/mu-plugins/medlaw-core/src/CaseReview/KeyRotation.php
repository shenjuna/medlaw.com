<?php

declare(strict_types=1);

namespace MedLaw\Core\CaseReview;

final class KeyRotation
{
    public static function register_cli(): void
    {
        \WP_CLI::add_command('medlaw case-review rotate-key', array(self::class, 'rotate_key_command'));
    }

    /**
     * Rotate encrypted payload key for case review rows.
     *
     * ## OPTIONS
     *
     * --from-version=<from_version>
     * : Current key version in DB rows (for example: v1).
     *
     * --to-version=<to_version>
     * : New key version to write (for example: v2).
     *
     * --old-key=<old_base64_key>
     * : Old base64 key.
     *
     * --new-key=<new_base64_key>
     * : New base64 key.
     *
     * [--limit=<limit>]
     * : Optional max rows to rotate in this run.
     *
     * ## EXAMPLES
     *
     *     wp medlaw case-review rotate-key --from-version=v1 --to-version=v2 --old-key=... --new-key=...
     */
    public static function rotate_key_command(array $args, array $assoc_args): void
    {
        $from_version = sanitize_key((string) ($assoc_args['from-version'] ?? ''));
        $to_version = sanitize_key((string) ($assoc_args['to-version'] ?? ''));
        $old_key = (string) ($assoc_args['old-key'] ?? '');
        $new_key = (string) ($assoc_args['new-key'] ?? '');
        $limit = isset($assoc_args['limit']) ? max(1, (int) $assoc_args['limit']) : 0;

        if ($from_version === '' || $to_version === '' || $old_key === '' || $new_key === '') {
            \WP_CLI::error('Missing required options: --from-version --to-version --old-key --new-key');
        }

        global $wpdb;
        $table = Migration::table_reviews();
        $sql = "SELECT id, encrypted_payload, encryption_key_version FROM {$table} WHERE encryption_key_version = %s ORDER BY id ASC";
        if ($limit > 0) {
            $sql .= ' LIMIT ' . $limit;
        }
        $rows = $wpdb->get_results($wpdb->prepare($sql, $from_version), ARRAY_A);
        if (!is_array($rows) || $rows === array()) {
            \WP_CLI::success('No rows matched the from-version filter.');
            return;
        }

        $ok = 0;
        $failed = 0;

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $decoded = Encryption::decrypt_with_key((string) $row['encrypted_payload'], $old_key);
            if (!is_array($decoded)) {
                $failed++;
                \WP_CLI::warning("Row {$id}: decrypt failed");
                continue;
            }

            $re_encrypted = Encryption::encrypt_with_key($decoded, $new_key, $to_version);
            if (!is_string($re_encrypted) || $re_encrypted === '') {
                $failed++;
                \WP_CLI::warning("Row {$id}: encrypt failed");
                continue;
            }

            $updated = (bool) $wpdb->update(
                $table,
                array(
                    'encrypted_payload' => $re_encrypted,
                    'encryption_key_version' => $to_version,
                ),
                array('id' => $id),
                array('%s', '%s'),
                array('%d')
            );

            if (!$updated) {
                $failed++;
                \WP_CLI::warning("Row {$id}: update failed");
                continue;
            }

            AuditLog::record($id, 'key_rotated', "{$from_version}=>{$to_version}");
            $ok++;
        }

        \WP_CLI::success("Rotation done. success={$ok}, failed={$failed}");
    }
}

