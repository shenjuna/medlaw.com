<?php

declare(strict_types=1);

namespace MedLaw\Core\CaseReview;

final class Validation
{
    public static function sanitize_payload(array $input): array
    {
        return array(
            'product_slug' => sanitize_title((string) ($input['product_slug'] ?? '')),
            'injury_slug' => sanitize_title((string) ($input['injury_slug'] ?? '')),
            'diagnosis_summary' => sanitize_textarea_field((string) ($input['diagnosis_summary'] ?? '')),
            'diagnosis_date' => sanitize_text_field((string) ($input['diagnosis_date'] ?? '')),
            'exposure_start' => sanitize_text_field((string) ($input['exposure_start'] ?? '')),
            'exposure_end' => sanitize_text_field((string) ($input['exposure_end'] ?? '')),
            'still_using' => !empty($input['still_using']),
            'timeline' => sanitize_textarea_field((string) ($input['timeline'] ?? '')),
            'has_medical_records' => !empty($input['has_medical_records']),
            'has_prescription_records' => !empty($input['has_prescription_records']),
            'name' => sanitize_text_field((string) ($input['name'] ?? '')),
            'email' => sanitize_email((string) ($input['email'] ?? '')),
            'phone' => sanitize_text_field((string) ($input['phone'] ?? '')),
            'state' => sanitize_text_field((string) ($input['state'] ?? '')),
            'contact_preference' => sanitize_key((string) ($input['contact_preference'] ?? 'email')),
            'locale' => sanitize_key((string) ($input['locale'] ?? 'en')),
            'consent' => !empty($input['consent']),
            'priority_review' => !empty($input['priority_review']),
        );
    }

    public static function validate(array $payload): \WP_Error|true
    {
        if ($payload['product_slug'] === '') {
            return new \WP_Error('medlaw_missing_product', __('Product is required.', 'medlaw'), array('status' => 400));
        }

        if ($payload['name'] === '' || $payload['email'] === '') {
            return new \WP_Error('medlaw_missing_contact', __('Name and email are required.', 'medlaw'), array('status' => 400));
        }

        if (!is_email($payload['email'])) {
            return new \WP_Error('medlaw_invalid_email', __('Email is invalid.', 'medlaw'), array('status' => 400));
        }

        if (trim((string) $payload['timeline']) === '') {
            return new \WP_Error('medlaw_missing_timeline', __('Treatment timeline is required.', 'medlaw'), array('status' => 400));
        }

        if (trim((string) $payload['diagnosis_summary']) === '') {
            return new \WP_Error('medlaw_missing_diagnosis', __('Diagnosis summary is required.', 'medlaw'), array('status' => 400));
        }

        if ($payload['consent'] !== true) {
            return new \WP_Error('medlaw_consent_required', __('Consent is required.', 'medlaw'), array('status' => 400));
        }

        return true;
    }
}
