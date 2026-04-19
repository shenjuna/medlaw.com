<?php

declare(strict_types=1);

namespace MedLaw\Core\CaseReview;

final class Notifications
{
    public static function send_submission_notice(string $submission_id, int $row_id): void
    {
        $to = get_option('admin_email');
        if (!$to) {
            return;
        }

        $subject = sprintf('[MedLaw] New case review submission %s', $submission_id);
        $body = implode(
            "\n",
            array(
                'A new case review was submitted.',
                'Submission ID: ' . $submission_id,
                'Record ID: ' . $row_id,
                'Open admin review screen to inspect details.',
            )
        );

        wp_mail($to, $subject, $body);
    }
}

