<?php

declare(strict_types=1);

namespace MedLaw\Core\CaseReview;

final class AdminScreen
{
    public static function register_menu(): void
    {
        add_menu_page(
            __('Case Reviews', 'medlaw'),
            __('Case Reviews', 'medlaw'),
            Permissions::CAPABILITY,
            'medlaw-case-reviews',
            array(self::class, 'render'),
            'dashicons-shield',
            27
        );
    }

    public static function render(): void
    {
        if (!Permissions::can_review()) {
            wp_die(esc_html__('Insufficient permissions', 'medlaw'));
        }

        self::maybe_handle_status_update();

        $submission_id = isset($_GET['submission_id']) ? sanitize_text_field((string) $_GET['submission_id']) : '';

        echo '<div class="wrap"><h1>' . esc_html__('Case Reviews', 'medlaw') . '</h1>';

        if ($submission_id !== '') {
            self::render_detail($submission_id);
        } else {
            self::render_list();
        }

        echo '</div>';
    }

    private static function render_list(): void
    {
        global $wpdb;
        $rows = $wpdb->get_results(
            'SELECT id, submission_uuid, status, locale, product_slug, injury_slug, priority_review, payment_status, priority_fee_cents, priority_currency, created_at FROM ' . Migration::table_reviews() . ' ORDER BY created_at DESC LIMIT 100',
            ARRAY_A
        );

        echo '<table class="widefat striped"><thead><tr>';
        echo '<th>ID</th><th>Submission</th><th>Status</th><th>Locale</th><th>Product</th><th>Injury</th><th>Priority</th><th>Payment</th><th>Created</th>';
        echo '</tr></thead><tbody>';

        if (!is_array($rows) || $rows === array()) {
            echo '<tr><td colspan="9">' . esc_html__('No submissions found.', 'medlaw') . '</td></tr>';
        } else {
            foreach ($rows as $row) {
                $link = admin_url('admin.php?page=medlaw-case-reviews&submission_id=' . urlencode((string) $row['submission_uuid']));
                $priority = ((int) ($row['priority_review'] ?? 0)) === 1 ? __('Yes', 'medlaw') : __('No', 'medlaw');
                $fee = (int) ($row['priority_fee_cents'] ?? 0);
                $currency = strtoupper((string) ($row['priority_currency'] ?? 'USD'));
                $payment_text = (string) ($row['payment_status'] ?? 'not_requested');
                if ($fee > 0) {
                    $payment_text .= sprintf(' (%0.2f %s)', $fee / 100, $currency);
                }
                echo '<tr>';
                echo '<td>' . (int) $row['id'] . '</td>';
                echo '<td><a href="' . esc_url($link) . '">' . esc_html((string) $row['submission_uuid']) . '</a></td>';
                echo '<td>' . esc_html((string) $row['status']) . '</td>';
                echo '<td>' . esc_html((string) $row['locale']) . '</td>';
                echo '<td>' . esc_html((string) $row['product_slug']) . '</td>';
                echo '<td>' . esc_html((string) $row['injury_slug']) . '</td>';
                echo '<td>' . esc_html($priority) . '</td>';
                echo '<td>' . esc_html($payment_text) . '</td>';
                echo '<td>' . esc_html((string) $row['created_at']) . '</td>';
                echo '</tr>';
            }
        }

        echo '</tbody></table>';
    }

    private static function render_detail(string $submission_id): void
    {
        $row = Repository::get_by_submission_id($submission_id);
        if (!$row) {
            echo '<p>' . esc_html__('Submission not found.', 'medlaw') . '</p>';
            return;
        }

        $payload = Encryption::decrypt((string) $row['encrypted_payload']);
        AuditLog::record((int) $row['id'], 'admin_view', 'Viewed submission detail');

        echo '<p><a href="' . esc_url(admin_url('admin.php?page=medlaw-case-reviews')) . '">&larr; ' . esc_html__('Back to list', 'medlaw') . '</a></p>';
        echo '<h2>' . esc_html((string) $row['submission_uuid']) . '</h2>';
        echo '<p><strong>Status:</strong> ' . esc_html((string) $row['status']) . '</p>';
        echo '<p><strong>Locale:</strong> ' . esc_html((string) $row['locale']) . '</p>';
        echo '<p><strong>Created:</strong> ' . esc_html((string) $row['created_at']) . '</p>';
        echo '<p><strong>Priority Review:</strong> ' . (((int) ($row['priority_review'] ?? 0)) === 1 ? esc_html__('Yes', 'medlaw') : esc_html__('No', 'medlaw')) . '</p>';
        echo '<p><strong>Payment Status:</strong> ' . esc_html((string) ($row['payment_status'] ?? 'not_requested')) . '</p>';
        echo '<p><strong>Priority Fee:</strong> ' . esc_html(sprintf('%0.2f %s', ((int) ($row['priority_fee_cents'] ?? 0)) / 100, strtoupper((string) ($row['priority_currency'] ?? 'USD')))) . '</p>';
        if (!empty($row['stripe_checkout_session_id'])) {
            echo '<p><strong>Stripe Session:</strong> <code>' . esc_html((string) $row['stripe_checkout_session_id']) . '</code></p>';
        }
        if (!empty($row['payment_completed_at'])) {
            echo '<p><strong>Payment Completed:</strong> ' . esc_html((string) $row['payment_completed_at']) . '</p>';
        }

        echo '<form method="post">';
        wp_nonce_field('medlaw_update_case_status', 'medlaw_case_status_nonce');
        echo '<input type="hidden" name="submission_id" value="' . esc_attr($submission_id) . '" />';
        echo '<label for="medlaw_status"><strong>' . esc_html__('Update Status', 'medlaw') . '</strong></label> ';
        echo '<select name="status" id="medlaw_status">';
        foreach (array('submitted', 'under-review', 'needs-records', 'closed') as $status) {
            echo '<option value="' . esc_attr($status) . '"' . selected($status, (string) $row['status'], false) . '>' . esc_html($status) . '</option>';
        }
        echo '</select> ';
        submit_button(__('Save Status', 'medlaw'), 'primary', 'medlaw_submit_status', false);
        echo '</form>';

        echo '<h3>' . esc_html__('Decrypted Payload', 'medlaw') . '</h3>';
        echo '<pre style="white-space:pre-wrap;background:#fff;border:1px solid #ccd0d4;padding:12px;">';
        echo esc_html(wp_json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        echo '</pre>';
    }

    private static function maybe_handle_status_update(): void
    {
        if (!isset($_POST['medlaw_submit_status'])) {
            return;
        }

        $nonce = isset($_POST['medlaw_case_status_nonce']) ? sanitize_text_field((string) $_POST['medlaw_case_status_nonce']) : '';
        if (!wp_verify_nonce($nonce, 'medlaw_update_case_status')) {
            return;
        }

        $submission_id = isset($_POST['submission_id']) ? sanitize_text_field((string) $_POST['submission_id']) : '';
        $status = isset($_POST['status']) ? sanitize_key((string) $_POST['status']) : '';
        if ($submission_id === '' || $status === '') {
            return;
        }

        $row = Repository::get_by_submission_id($submission_id);
        if (!$row) {
            return;
        }

        Repository::update_status((int) $row['id'], $status);
    }
}
