<?php

declare(strict_types=1);

namespace MedLaw\Core\CaseReview;

final class Repository
{
    public static function create(array $payload): \WP_Error|array
    {
        global $wpdb;

        $encrypted = Encryption::encrypt($payload);
        if ($encrypted === null) {
            return new \WP_Error('medlaw_encryption_failed', __('Unable to encrypt intake payload.', 'medlaw'), array('status' => 500));
        }

        $submission_id = wp_generate_uuid4();
        $priority_review = !empty($payload['priority_review']);
        $priority_amount = $priority_review ? Payments::priority_amount_cents() : 0;
        $priority_currency = Payments::currency();
        $payment_status = $priority_review
            ? (Payments::checkout_enabled() ? 'pending' : 'unavailable')
            : 'not_requested';

        $saved = $wpdb->insert(
            Migration::table_reviews(),
            array(
                'submission_uuid' => $submission_id,
                'locale' => sanitize_key((string) ($payload['locale'] ?? 'en')),
                'status' => 'submitted',
                'product_slug' => sanitize_title((string) ($payload['product_slug'] ?? '')),
                'injury_slug' => sanitize_title((string) ($payload['injury_slug'] ?? '')),
                'priority_review' => $priority_review ? 1 : 0,
                'priority_fee_cents' => $priority_amount,
                'priority_currency' => $priority_currency,
                'payment_status' => $payment_status,
                'encrypted_payload' => $encrypted,
                'encryption_key_version' => Encryption::key_version(),
            ),
            array('%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s')
        );

        if (!$saved) {
            return new \WP_Error('medlaw_case_review_insert_failed', __('Unable to save case review.', 'medlaw'), array('status' => 500));
        }

        $id = (int) $wpdb->insert_id;
        AuditLog::record($id, 'submitted', 'Initial submission created');
        Notifications::send_submission_notice($submission_id, $id);

        return array(
            'id' => $id,
            'submission_id' => $submission_id,
            'status' => 'submitted',
            'priority_review' => $priority_review,
            'payment_status' => $payment_status,
            'priority_fee_cents' => $priority_amount,
            'priority_currency' => $priority_currency,
            'payment_required' => $priority_review && Payments::checkout_enabled(),
        );
    }

    public static function get_by_submission_id(string $submission_id): ?array
    {
        global $wpdb;
        $row = $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM ' . Migration::table_reviews() . ' WHERE submission_uuid = %s',
                $submission_id
            ),
            ARRAY_A
        );

        return is_array($row) ? $row : null;
    }

    public static function update_status(int $case_review_id, string $status): bool
    {
        global $wpdb;
        $ok = $wpdb->update(
            Migration::table_reviews(),
            array('status' => sanitize_key($status)),
            array('id' => $case_review_id),
            array('%s'),
            array('%d')
        );

        if ($ok !== false) {
            AuditLog::record($case_review_id, 'status_updated', $status);
        }

        return $ok !== false;
    }

    public static function get_by_checkout_session_id(string $session_id): ?array
    {
        global $wpdb;
        $row = $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM ' . Migration::table_reviews() . ' WHERE stripe_checkout_session_id = %s',
                $session_id
            ),
            ARRAY_A
        );

        return is_array($row) ? $row : null;
    }

    public static function update_payment_checkout_session(int $case_review_id, string $session_id): bool
    {
        return self::update_payment_fields(
            $case_review_id,
            array(
                'payment_status' => 'pending',
                'stripe_checkout_session_id' => sanitize_text_field($session_id),
                'priority_fee_cents' => Payments::priority_amount_cents(),
                'priority_currency' => Payments::currency(),
            ),
            array('%s', '%s', '%d', '%s')
        );
    }

    public static function mark_payment_status(int $case_review_id, string $status, array $extra = array()): bool
    {
        $normalized = Payments::normalize_payment_status($status);
        $fields = array(
            'payment_status' => $normalized,
        );
        $formats = array('%s');

        if (isset($extra['stripe_checkout_session_id'])) {
            $fields['stripe_checkout_session_id'] = sanitize_text_field((string) $extra['stripe_checkout_session_id']);
            $formats[] = '%s';
        }

        if (isset($extra['priority_fee_cents'])) {
            $fields['priority_fee_cents'] = max(0, (int) $extra['priority_fee_cents']);
            $formats[] = '%d';
        }

        if (isset($extra['priority_currency'])) {
            $fields['priority_currency'] = sanitize_key((string) $extra['priority_currency']);
            $formats[] = '%s';
        }

        if (isset($extra['payment_completed_at']) && $extra['payment_completed_at'] !== null) {
            $fields['payment_completed_at'] = sanitize_text_field((string) $extra['payment_completed_at']);
            $formats[] = '%s';
        } elseif ($normalized === 'paid') {
            $fields['payment_completed_at'] = gmdate('Y-m-d H:i:s');
            $formats[] = '%s';
        }

        return self::update_payment_fields($case_review_id, $fields, $formats);
    }

    public static function mark_payment_status_by_submission_id(string $submission_id, string $status, array $extra = array()): bool
    {
        $row = self::get_by_submission_id($submission_id);
        if (!$row) {
            return false;
        }

        return self::mark_payment_status((int) $row['id'], $status, $extra);
    }

    public static function mark_payment_status_by_checkout_session_id(string $session_id, string $status, array $extra = array()): bool
    {
        $row = self::get_by_checkout_session_id($session_id);
        if (!$row) {
            return false;
        }

        return self::mark_payment_status((int) $row['id'], $status, $extra);
    }

    private static function update_payment_fields(int $case_review_id, array $fields, array $formats): bool
    {
        global $wpdb;
        if ($fields === array()) {
            return true;
        }

        $updated = $wpdb->update(
            Migration::table_reviews(),
            $fields,
            array('id' => $case_review_id),
            $formats,
            array('%d')
        );

        return $updated !== false;
    }
}
