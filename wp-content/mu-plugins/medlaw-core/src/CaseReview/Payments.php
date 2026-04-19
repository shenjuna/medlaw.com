<?php

declare(strict_types=1);

namespace MedLaw\Core\CaseReview;

use WP_REST_Request;

final class Payments
{
    private const STRIPE_API_VERSION = '2026-02-25.clover';
    private const DEFAULT_AMOUNT_CENTS = 4900;
    private const DEFAULT_CURRENCY = 'usd';
    private const MAX_AMOUNT_CENTS = 1000000;
    private const WEBHOOK_TOLERANCE_SECONDS = 300;

    public static function checkout_enabled(): bool
    {
        return self::stripe_secret_key() !== '' && self::priority_amount_cents() > 0;
    }

    public static function priority_amount_cents(): int
    {
        $raw = getenv('MEDLAW_PRIORITY_REVIEW_AMOUNT_CENTS');
        if (!is_string($raw) || trim($raw) === '') {
            return self::DEFAULT_AMOUNT_CENTS;
        }

        $amount = (int) trim($raw);
        if ($amount < 0) {
            return 0;
        }

        return min(self::MAX_AMOUNT_CENTS, $amount);
    }

    public static function currency(): string
    {
        $raw = getenv('MEDLAW_PRIORITY_REVIEW_CURRENCY');
        if (!is_string($raw) || trim($raw) === '') {
            return self::DEFAULT_CURRENCY;
        }

        $value = strtolower(trim($raw));
        $value = preg_replace('/[^a-z]/', '', $value);
        if (!is_string($value) || strlen($value) !== 3) {
            return self::DEFAULT_CURRENCY;
        }

        return $value;
    }

    public static function stripe_api_version(): string
    {
        return self::STRIPE_API_VERSION;
    }

    public static function create_checkout_session(
        string $submission_id,
        string $customer_email,
        string $success_url,
        string $cancel_url
    ): \WP_Error|array {
        $secret_key = self::stripe_secret_key();
        if ($secret_key === '') {
            return new \WP_Error('medlaw_stripe_key_missing', __('Stripe secret key is not configured.', 'medlaw'), array('status' => 503));
        }

        if (!wp_http_validate_url($success_url) || !wp_http_validate_url($cancel_url)) {
            return new \WP_Error('medlaw_payment_url_invalid', __('Invalid payment redirect URLs.', 'medlaw'), array('status' => 400));
        }

        $amount = self::priority_amount_cents();
        if ($amount <= 0) {
            return new \WP_Error('medlaw_priority_amount_invalid', __('Priority review amount is invalid.', 'medlaw'), array('status' => 500));
        }

        $fields = array(
            'mode' => 'payment',
            'success_url' => $success_url,
            'cancel_url' => $cancel_url,
            'client_reference_id' => $submission_id,
            'metadata[submission_id]' => $submission_id,
            'line_items[0][quantity]' => '1',
            'line_items[0][price_data][currency]' => self::currency(),
            'line_items[0][price_data][unit_amount]' => (string) $amount,
            'line_items[0][price_data][product_data][name]' => __('Priority Case Review', 'medlaw'),
            'line_items[0][price_data][product_data][description]' => __('Expedited legal intake review queue.', 'medlaw'),
            'payment_intent_data[metadata][submission_id]' => $submission_id,
        );

        if ($customer_email !== '' && is_email($customer_email)) {
            $fields['customer_email'] = $customer_email;
        }

        $response = wp_remote_post(
            'https://api.stripe.com/v1/checkout/sessions',
            array(
                'headers' => array(
                    'Authorization' => 'Bearer ' . $secret_key,
                    'Stripe-Version' => self::STRIPE_API_VERSION,
                    'Content-Type' => 'application/x-www-form-urlencoded',
                ),
                'body' => http_build_query($fields, '', '&'),
                'timeout' => 45,
            )
        );

        if (is_wp_error($response)) {
            return $response;
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $json = json_decode($body, true);

        if ($status < 200 || $status >= 300 || !is_array($json)) {
            $message = __('Unable to create Stripe checkout session.', 'medlaw');
            if (is_array($json) && isset($json['error']['message']) && is_string($json['error']['message'])) {
                $message = sanitize_text_field($json['error']['message']);
            }

            return new \WP_Error(
                'medlaw_stripe_checkout_failed',
                $message,
                array(
                    'status' => $status >= 400 ? $status : 502,
                    'stripe_status' => $status,
                )
            );
        }

        $checkout_url = isset($json['url']) ? (string) $json['url'] : '';
        $session_id = isset($json['id']) ? (string) $json['id'] : '';
        if ($checkout_url === '' || $session_id === '') {
            return new \WP_Error('medlaw_stripe_checkout_incomplete', __('Stripe checkout session is missing required fields.', 'medlaw'), array('status' => 502));
        }

        return array(
            'session_id' => $session_id,
            'checkout_url' => $checkout_url,
            'payment_status' => self::normalize_payment_status(isset($json['payment_status']) ? (string) $json['payment_status'] : 'pending'),
            'amount_total' => isset($json['amount_total']) ? (int) $json['amount_total'] : $amount,
            'currency' => isset($json['currency']) ? strtolower(sanitize_key((string) $json['currency'])) : self::currency(),
        );
    }

    public static function verify_webhook_request(WP_REST_Request $request): \WP_Error|array
    {
        $secret = self::webhook_secret();
        if ($secret === '') {
            return new \WP_Error('medlaw_stripe_webhook_secret_missing', __('Stripe webhook secret is not configured.', 'medlaw'), array('status' => 503));
        }

        $payload = file_get_contents('php://input');
        if (!is_string($payload) || $payload === '') {
            $payload = (string) $request->get_body();
        }
        if ($payload === '') {
            return new \WP_Error('medlaw_stripe_webhook_payload_missing', __('Stripe webhook payload is empty.', 'medlaw'), array('status' => 400));
        }

        $header = (string) $request->get_header('stripe-signature');
        if ($header === '') {
            return new \WP_Error('medlaw_stripe_webhook_signature_missing', __('Stripe webhook signature is missing.', 'medlaw'), array('status' => 400));
        }

        if (!self::is_valid_signature($payload, $header, $secret)) {
            return new \WP_Error('medlaw_stripe_webhook_signature_invalid', __('Stripe webhook signature is invalid.', 'medlaw'), array('status' => 400));
        }

        $decoded = json_decode($payload, true);
        if (!is_array($decoded)) {
            return new \WP_Error('medlaw_stripe_webhook_payload_invalid', __('Stripe webhook payload is not valid JSON.', 'medlaw'), array('status' => 400));
        }

        return $decoded;
    }

    public static function normalize_payment_status(string $status): string
    {
        $clean = sanitize_key($status);
        if ($clean === 'no_payment_required') {
            return 'unpaid';
        }

        $allowed = array('not_requested', 'pending', 'paid', 'unpaid', 'failed', 'expired', 'unavailable');
        if (!in_array($clean, $allowed, true)) {
            return 'pending';
        }

        return $clean;
    }

    private static function stripe_secret_key(): string
    {
        $key = getenv('STRIPE_SECRET_KEY');
        return is_string($key) ? trim($key) : '';
    }

    private static function webhook_secret(): string
    {
        $secret = getenv('STRIPE_WEBHOOK_SECRET');
        return is_string($secret) ? trim($secret) : '';
    }

    private static function is_valid_signature(string $payload, string $header, string $secret): bool
    {
        $timestamp = 0;
        $v1 = array();
        $parts = explode(',', $header);
        foreach ($parts as $part) {
            $pair = explode('=', trim($part), 2);
            if (count($pair) !== 2) {
                continue;
            }

            $key = trim($pair[0]);
            $value = trim($pair[1]);
            if ($key === 't') {
                $timestamp = (int) $value;
            }
            if ($key === 'v1' && $value !== '') {
                $v1[] = $value;
            }
        }

        if ($timestamp <= 0 || $v1 === array()) {
            return false;
        }

        if (abs(time() - $timestamp) > self::WEBHOOK_TOLERANCE_SECONDS) {
            return false;
        }

        $signed_payload = $timestamp . '.' . $payload;
        $expected = hash_hmac('sha256', $signed_payload, $secret);
        foreach ($v1 as $candidate) {
            if (hash_equals($expected, $candidate)) {
                return true;
            }
        }

        return false;
    }
}
