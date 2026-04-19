<?php

declare(strict_types=1);

namespace MedLaw\Core\CaseReview;

final class AuditLog
{
    public static function record(int $case_review_id, string $action, string $detail = ''): void
    {
        global $wpdb;

        $wpdb->insert(
            Migration::table_audit(),
            array(
                'case_review_id' => $case_review_id,
                'actor_user_id' => get_current_user_id() ?: null,
                'action' => sanitize_key($action),
                'detail' => $detail !== '' ? sanitize_text_field($detail) : null,
            ),
            array('%d', '%d', '%s', '%s')
        );
    }
}

