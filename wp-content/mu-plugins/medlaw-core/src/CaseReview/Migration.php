<?php

declare(strict_types=1);

namespace MedLaw\Core\CaseReview;

final class Migration
{
    public static function table_reviews(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'medlaw_case_reviews';
    }

    public static function table_audit(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'medlaw_case_review_audit';
    }

    public static function maybe_migrate(): void
    {
        if (!self::can_run_migration()) {
            return;
        }

        $installed = get_option('medlaw_case_review_schema_version', '0');
        if ($installed === MEDLAW_CORE_VERSION) {
            return;
        }

        global $wpdb;
        $charset = $wpdb->get_charset_collate();
        $reviews = self::table_reviews();
        $audit = self::table_audit();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $sql_reviews = "CREATE TABLE {$reviews} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            submission_uuid CHAR(36) NOT NULL,
            locale VARCHAR(8) NOT NULL DEFAULT 'en',
            status VARCHAR(32) NOT NULL DEFAULT 'submitted',
            product_slug VARCHAR(200) NULL,
            injury_slug VARCHAR(200) NULL,
            priority_review TINYINT(1) NOT NULL DEFAULT 0,
            priority_fee_cents INT UNSIGNED NOT NULL DEFAULT 0,
            priority_currency CHAR(3) NOT NULL DEFAULT 'usd',
            payment_status VARCHAR(32) NOT NULL DEFAULT 'not_requested',
            stripe_checkout_session_id VARCHAR(96) NULL,
            payment_completed_at DATETIME NULL,
            encrypted_payload LONGTEXT NOT NULL,
            encryption_key_version VARCHAR(32) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_submission_uuid (submission_uuid),
            KEY idx_status_created (status, created_at),
            KEY idx_payment_status_created (payment_status, created_at),
            KEY idx_checkout_session (stripe_checkout_session_id)
        ) {$charset};";

        $sql_audit = "CREATE TABLE {$audit} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            case_review_id BIGINT UNSIGNED NOT NULL,
            actor_user_id BIGINT UNSIGNED NULL,
            action VARCHAR(64) NOT NULL,
            detail TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_case_created (case_review_id, created_at)
        ) {$charset};";

        dbDelta($sql_reviews);
        dbDelta($sql_audit);

        update_option('medlaw_case_review_schema_version', MEDLAW_CORE_VERSION, false);
    }

    private static function can_run_migration(): bool
    {
        global $wpdb;
        $options_table = (string) $wpdb->options;
        $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $options_table));
        return $exists === $options_table;
    }
}
