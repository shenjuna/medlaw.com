<?php

declare(strict_types=1);

namespace MedLaw\Core;

use MedLaw\Core\CaseReview\Permissions;
use MedLaw\Core\CaseReview\Payments;
use MedLaw\Core\CaseReview\Repository;
use MedLaw\Core\CaseReview\S3Adapter;
use MedLaw\Core\CaseReview\Uploads;
use MedLaw\Core\CaseReview\Validation;
use WP_Query;
use WP_REST_Request;
use WP_REST_Response;

final class Routes
{
    public static function register(): void
    {
        register_rest_route('medlaw/v1', '/topics', array(
            'methods' => 'GET',
            'callback' => fn(WP_REST_Request $request) => self::list_posts($request, 'med_topic'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('medlaw/v1', '/topics/(?P<slug>[a-z0-9-]+)', array(
            'methods' => 'GET',
            'callback' => fn(WP_REST_Request $request) => self::single_post($request, 'med_topic'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('medlaw/v1', '/products', array(
            'methods' => 'GET',
            'callback' => fn(WP_REST_Request $request) => self::list_posts($request, 'med_product'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('medlaw/v1', '/products/(?P<slug>[a-z0-9-]+)', array(
            'methods' => 'GET',
            'callback' => fn(WP_REST_Request $request) => self::single_post($request, 'med_product'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('medlaw/v1', '/injuries/(?P<slug>[a-z0-9-]+)', array(
            'methods' => 'GET',
            'callback' => fn(WP_REST_Request $request) => self::single_post($request, 'med_injury'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('medlaw/v1', '/litigations/(?P<slug>[a-z0-9-]+)', array(
            'methods' => 'GET',
            'callback' => fn(WP_REST_Request $request) => self::single_post($request, 'med_litigation'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('medlaw/v1', '/updates', array(
            'methods' => 'GET',
            'callback' => fn(WP_REST_Request $request) => self::list_posts($request, 'med_update'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('medlaw/v1', '/faqs', array(
            'methods' => 'GET',
            'callback' => fn(WP_REST_Request $request) => self::list_posts($request, 'med_faq'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('medlaw/v1', '/search', array(
            'methods' => 'GET',
            'callback' => array(self::class, 'search'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('medlaw/v1', '/case-reviews', array(
            'methods' => 'POST',
            'callback' => array(self::class, 'create_case_review'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('medlaw/v1', '/case-reviews/(?P<id>[a-f0-9-]+)/attachments', array(
            'methods' => 'POST',
            'callback' => array(self::class, 'create_attachment_ticket'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('medlaw/v1', '/case-reviews/(?P<id>[a-f0-9-]+)/checkout-session', array(
            'methods' => 'POST',
            'callback' => array(self::class, 'create_checkout_session'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('medlaw/v1', '/payments/stripe/webhook', array(
            'methods' => 'POST',
            'callback' => array(self::class, 'stripe_webhook'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('medlaw/v1', '/admin/case-reviews/(?P<id>[a-f0-9-]+)', array(
            'methods' => 'GET',
            'callback' => array(self::class, 'admin_get_case_review'),
            'permission_callback' => fn() => Permissions::can_review(),
        ));

        register_rest_route('medlaw/v1', '/admin/case-reviews/(?P<id>[a-f0-9-]+)/status', array(
            'methods' => 'POST',
            'callback' => array(self::class, 'admin_update_case_review_status'),
            'permission_callback' => fn() => Permissions::can_review(),
        ));
    }

    private static function list_posts(WP_REST_Request $request, string $post_type): WP_REST_Response
    {
        $per_page = max(1, min(50, (int) $request->get_param('per_page') ?: 10));
        $page = max(1, (int) $request->get_param('page') ?: 1);
        $lang = self::resolve_lang($request);
        $cache_key = Cache::key('list_posts', array(
            'post_type' => $post_type,
            'per_page' => $per_page,
            'page' => $page,
            'lang' => $lang,
        ));
        $cached = Cache::get($cache_key);
        if (is_array($cached)) {
            return new WP_REST_Response($cached);
        }

        $args = array(
            'post_type' => $post_type,
            'post_status' => 'publish',
            'posts_per_page' => $per_page,
            'paged' => $page,
            'orderby' => 'date',
            'order' => 'DESC',
        );
        if ($lang !== '') {
            $args['lang'] = $lang;
        }
        $query = new WP_Query($args);

        $items = array_map(array(Query::class, 'normalize_post'), $query->posts);
        $response = array(
            'items' => $items,
            'total' => (int) $query->found_posts,
            'pages' => (int) $query->max_num_pages,
        );
        Cache::set($cache_key, $response, 300);
        return new WP_REST_Response($response);
    }

    private static function single_post(WP_REST_Request $request, string $post_type): WP_REST_Response|\WP_Error
    {
        $slug = sanitize_title((string) $request->get_param('slug'));
        $lang = self::resolve_lang($request);
        $cache_key = Cache::key('single_post', array(
            'post_type' => $post_type,
            'slug' => $slug,
            'lang' => $lang,
        ));
        $cached = Cache::get($cache_key);
        if (is_array($cached)) {
            return new WP_REST_Response($cached);
        }

        $args = array(
            'name' => $slug,
            'post_type' => $post_type,
            'post_status' => 'publish',
            'posts_per_page' => 1,
        );
        if ($lang !== '') {
            $args['lang'] = $lang;
        }
        $query = new WP_Query($args);

        if (!$query->have_posts()) {
            return new \WP_Error('medlaw_not_found', __('Not found', 'medlaw'), array('status' => 404));
        }

        $post = $query->posts[0];
        $response = array(
            'item' => Query::normalize_post($post),
            'related' => array_map(
                array(Query::class, 'normalize_post'),
                Query::get_related_posts($post_type, (int) $post->ID, '', $lang !== '' ? $lang : 'en')
            ),
        );
        Cache::set($cache_key, $response, 300);
        return new WP_REST_Response($response);
    }

    public static function search(WP_REST_Request $request): WP_REST_Response
    {
        $term = sanitize_text_field((string) $request->get_param('s'));
        $lang = self::resolve_lang($request);
        $cache_key = Cache::key('search', array('s' => $term, 'lang' => $lang));
        $cached = Cache::get($cache_key);
        if (is_array($cached)) {
            return new WP_REST_Response($cached);
        }

        $args = array(
            'post_type' => array('med_topic', 'med_product', 'med_injury', 'med_litigation', 'med_update', 'med_faq'),
            'post_status' => 'publish',
            's' => $term,
            'posts_per_page' => 20,
        );
        if ($lang !== '') {
            $args['lang'] = $lang;
        }
        $query = new WP_Query($args);

        $response = array(
            'items' => array_map(array(Query::class, 'normalize_post'), $query->posts),
        );
        Cache::set($cache_key, $response, 120);
        return new WP_REST_Response($response);
    }

    private static function resolve_lang(WP_REST_Request $request): string
    {
        $lang = sanitize_key((string) $request->get_param('lang'));
        if ($lang !== '') {
            return $lang;
        }

        if (function_exists('pll_current_language')) {
            $current = pll_current_language('slug');
            if (is_string($current) && $current !== '') {
                return sanitize_key($current);
            }
        }

        return '';
    }

    public static function create_case_review(WP_REST_Request $request): WP_REST_Response|\WP_Error
    {
        $honeypot = sanitize_text_field((string) $request->get_param('website'));
        if ($honeypot !== '') {
            return new \WP_Error('medlaw_spam_detected', __('Invalid submission.', 'medlaw'), array('status' => 400));
        }

        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field((string) $_SERVER['REMOTE_ADDR']) : 'unknown';
        $rate_key = 'medlaw_rate_' . md5($ip);
        $count = (int) get_transient($rate_key);
        if ($count >= 10) {
            return new \WP_Error('medlaw_rate_limited', __('Too many requests. Try later.', 'medlaw'), array('status' => 429));
        }
        set_transient($rate_key, $count + 1, 10 * MINUTE_IN_SECONDS);

        $payload = Validation::sanitize_payload($request->get_json_params() ?: array());
        $validated = Validation::validate($payload);
        if (is_wp_error($validated)) {
            return $validated;
        }

        $result = Repository::create($payload);
        if (is_wp_error($result)) {
            return $result;
        }

        return new WP_REST_Response(
            array(
                'submission_id' => $result['submission_id'],
                'status' => $result['status'],
                'priority_review' => !empty($result['priority_review']),
                'payment_status' => (string) ($result['payment_status'] ?? 'not_requested'),
                'payment' => array(
                    'enabled' => Payments::checkout_enabled(),
                    'required' => !empty($result['payment_required']),
                    'amount_cents' => (int) ($result['priority_fee_cents'] ?? 0),
                    'currency' => (string) ($result['priority_currency'] ?? Payments::currency()),
                ),
            ),
            201
        );
    }

    public static function create_attachment_ticket(WP_REST_Request $request): WP_REST_Response|\WP_Error
    {
        $submission_id = sanitize_text_field((string) $request->get_param('id'));
        $row = Repository::get_by_submission_id($submission_id);
        if (!$row) {
            return new \WP_Error('medlaw_submission_not_found', __('Submission not found.', 'medlaw'), array('status' => 404));
        }

        $transport = sanitize_key((string) $request->get_param('transport'));

        $files = $request->get_file_params();
        if (is_array($files) && !empty($files['file']) && is_array($files['file'])) {
            $token = sanitize_text_field((string) $request->get_param('upload_token'));
            if ($token === '') {
                return new \WP_Error('medlaw_upload_token_required', __('Upload token is required.', 'medlaw'), array('status' => 400));
            }

            $token_submission = Uploads::consume_upload_token($token);
            if ($token_submission === null || $token_submission !== $submission_id) {
                return new \WP_Error('medlaw_upload_token_invalid', __('Upload token is invalid.', 'medlaw'), array('status' => 403));
            }

            $stored = Uploads::store_uploaded_file($submission_id, $files['file']);
            if (is_wp_error($stored)) {
                return $stored;
            }

            \MedLaw\Core\CaseReview\AuditLog::record((int) $row['id'], 'attachment_uploaded', (string) $stored['file_name']);
            return new WP_REST_Response(
                array(
                    'submission_id' => $submission_id,
                    'attachment' => $stored,
                ),
                201
            );
        }

        if ($transport === 'direct') {
            $file_name = sanitize_file_name((string) $request->get_param('file_name'));
            if ($file_name === '') {
                return new \WP_Error('medlaw_file_name_required', __('File name is required for direct upload.', 'medlaw'), array('status' => 400));
            }

            $content_type = sanitize_mime_type((string) $request->get_param('content_type'));
            if ($content_type === '') {
                $content_type = 'application/octet-stream';
            }

            $final_name = Uploads::build_storage_file_name($submission_id, $file_name);
            $object_key = Uploads::build_object_key($submission_id, $final_name);
            $presigned = S3Adapter::create_presigned_put($object_key, 600);
            if (is_wp_error($presigned)) {
                return $presigned;
            }

            \MedLaw\Core\CaseReview\AuditLog::record((int) $row['id'], 'attachment_presigned_issued', $final_name);

            return new WP_REST_Response(
                array(
                    'submission_id' => $submission_id,
                    'transport' => 'direct',
                    'file_name' => $final_name,
                    'content_type' => $content_type,
                    'upload_url' => $presigned['upload_url'],
                    'bucket' => $presigned['bucket'],
                    'region' => $presigned['region'],
                    'object_key' => $presigned['object_key'],
                    'expires_in_seconds' => $presigned['expires_in_seconds'],
                ),
                201
            );
        }

        $token = Uploads::issue_upload_token($submission_id);

        return new WP_REST_Response(
            array(
                'submission_id' => $submission_id,
                'upload_token' => $token,
                'expires_in_seconds' => 600,
            ),
            201
        );
    }

    public static function create_checkout_session(WP_REST_Request $request): WP_REST_Response|\WP_Error
    {
        $submission_id = sanitize_text_field((string) $request->get_param('id'));
        $row = Repository::get_by_submission_id($submission_id);
        if (!$row) {
            return new \WP_Error('medlaw_submission_not_found', __('Submission not found.', 'medlaw'), array('status' => 404));
        }

        if ((int) ($row['priority_review'] ?? 0) !== 1) {
            return new \WP_Error('medlaw_priority_not_requested', __('Priority review was not requested for this submission.', 'medlaw'), array('status' => 400));
        }

        if (!Payments::checkout_enabled()) {
            Repository::mark_payment_status((int) $row['id'], 'unavailable');
            return new \WP_Error('medlaw_payment_unavailable', __('Priority review payment is temporarily unavailable.', 'medlaw'), array('status' => 503));
        }

        $decrypted_payload = \MedLaw\Core\CaseReview\Encryption::decrypt((string) $row['encrypted_payload']);
        $email = '';
        if (is_array($decrypted_payload) && isset($decrypted_payload['email']) && is_string($decrypted_payload['email'])) {
            $email = sanitize_email($decrypted_payload['email']);
        }

        $default_success = add_query_arg(
            array(
                'submission_id' => $submission_id,
                'payment' => 'success',
            ),
            home_url('/case-review/')
        );
        $default_cancel = add_query_arg(
            array(
                'submission_id' => $submission_id,
                'payment' => 'cancelled',
            ),
            home_url('/case-review/')
        );

        $success_url_raw = (string) $request->get_param('success_url');
        $cancel_url_raw = (string) $request->get_param('cancel_url');
        $success_url = wp_http_validate_url($success_url_raw) ? esc_url_raw($success_url_raw) : esc_url_raw($default_success);
        $cancel_url = wp_http_validate_url($cancel_url_raw) ? esc_url_raw($cancel_url_raw) : esc_url_raw($default_cancel);

        $checkout = Payments::create_checkout_session($submission_id, $email, $success_url, $cancel_url);
        if (is_wp_error($checkout)) {
            return $checkout;
        }

        $session_id = sanitize_text_field((string) $checkout['session_id']);
        $updated = Repository::update_payment_checkout_session((int) $row['id'], $session_id);
        if (!$updated) {
            return new \WP_Error('medlaw_checkout_persist_failed', __('Unable to persist checkout session state.', 'medlaw'), array('status' => 500));
        }

        \MedLaw\Core\CaseReview\AuditLog::record((int) $row['id'], 'payment_checkout_created', $session_id);

        return new WP_REST_Response(
            array(
                'submission_id' => $submission_id,
                'checkout_url' => (string) $checkout['checkout_url'],
                'session_id' => $session_id,
                'payment_status' => 'pending',
                'amount_cents' => (int) ($checkout['amount_total'] ?? Payments::priority_amount_cents()),
                'currency' => (string) ($checkout['currency'] ?? Payments::currency()),
            ),
            201
        );
    }

    public static function stripe_webhook(WP_REST_Request $request): WP_REST_Response|\WP_Error
    {
        $event = Payments::verify_webhook_request($request);
        if (is_wp_error($event)) {
            return $event;
        }

        $event_type = isset($event['type']) ? sanitize_text_field((string) $event['type']) : '';
        $object = array();
        if (isset($event['data']['object']) && is_array($event['data']['object'])) {
            $object = $event['data']['object'];
        }

        if ($object === array()) {
            return new \WP_Error('medlaw_webhook_missing_object', __('Webhook payload missing data object.', 'medlaw'), array('status' => 400));
        }

        $session_id = isset($object['id']) ? sanitize_text_field((string) $object['id']) : '';
        $submission_id = '';
        if (isset($object['metadata']) && is_array($object['metadata']) && isset($object['metadata']['submission_id'])) {
            $submission_id = sanitize_text_field((string) $object['metadata']['submission_id']);
        }
        if ($submission_id === '' && isset($object['client_reference_id'])) {
            $submission_id = sanitize_text_field((string) $object['client_reference_id']);
        }

        $target_status = '';
        if ($event_type === 'checkout.session.completed') {
            $payment_status = isset($object['payment_status']) ? (string) $object['payment_status'] : 'paid';
            $target_status = Payments::normalize_payment_status($payment_status);
            if ($target_status !== 'paid' && $target_status !== 'unpaid') {
                $target_status = 'paid';
            }
        } elseif ($event_type === 'checkout.session.expired') {
            $target_status = 'expired';
        } elseif ($event_type === 'checkout.session.async_payment_failed') {
            $target_status = 'failed';
        } else {
            return new WP_REST_Response(
                array(
                    'received' => true,
                    'ignored' => true,
                    'event_type' => $event_type,
                ),
                200
            );
        }

        $extra = array();
        if ($session_id !== '') {
            $extra['stripe_checkout_session_id'] = $session_id;
        }
        if (isset($object['amount_total'])) {
            $extra['priority_fee_cents'] = (int) $object['amount_total'];
        }
        if (isset($object['currency'])) {
            $extra['priority_currency'] = sanitize_key((string) $object['currency']);
        }

        $updated = false;
        $row = null;
        if ($submission_id !== '') {
            $row = Repository::get_by_submission_id($submission_id);
            $updated = Repository::mark_payment_status_by_submission_id($submission_id, $target_status, $extra);
        }
        if (!$updated && $session_id !== '') {
            $row = Repository::get_by_checkout_session_id($session_id);
            $updated = Repository::mark_payment_status_by_checkout_session_id($session_id, $target_status, $extra);
        }
        if (!$updated) {
            return new \WP_Error('medlaw_payment_target_not_found', __('No matching case review found for payment event.', 'medlaw'), array('status' => 404));
        }

        if (is_array($row) && isset($row['id'])) {
            \MedLaw\Core\CaseReview\AuditLog::record(
                (int) $row['id'],
                'payment_webhook_' . sanitize_key($target_status),
                $session_id !== '' ? $session_id : $submission_id
            );
        }

        return new WP_REST_Response(
            array(
                'received' => true,
                'event_type' => $event_type,
                'submission_id' => $submission_id,
                'session_id' => $session_id,
                'payment_status' => $target_status,
            ),
            200
        );
    }

    public static function admin_get_case_review(WP_REST_Request $request): WP_REST_Response|\WP_Error
    {
        $submission_id = sanitize_text_field((string) $request->get_param('id'));
        $row = Repository::get_by_submission_id($submission_id);
        if (!$row) {
            return new \WP_Error('medlaw_submission_not_found', __('Submission not found.', 'medlaw'), array('status' => 404));
        }

        $decrypted = \MedLaw\Core\CaseReview\Encryption::decrypt((string) $row['encrypted_payload']);

        return new WP_REST_Response(
            array(
                'submission_id' => $row['submission_uuid'],
                'status' => $row['status'],
                'locale' => $row['locale'],
                'product_slug' => $row['product_slug'],
                'injury_slug' => $row['injury_slug'],
                'priority_review' => (int) ($row['priority_review'] ?? 0) === 1,
                'payment_status' => (string) ($row['payment_status'] ?? 'not_requested'),
                'priority_fee_cents' => (int) ($row['priority_fee_cents'] ?? 0),
                'priority_currency' => (string) ($row['priority_currency'] ?? 'usd'),
                'stripe_checkout_session_id' => (string) ($row['stripe_checkout_session_id'] ?? ''),
                'payment_completed_at' => (string) ($row['payment_completed_at'] ?? ''),
                'payload' => $decrypted,
                'created_at' => $row['created_at'],
            )
        );
    }

    public static function admin_update_case_review_status(WP_REST_Request $request): WP_REST_Response|\WP_Error
    {
        $submission_id = sanitize_text_field((string) $request->get_param('id'));
        $status = sanitize_key((string) $request->get_param('status'));
        if ($status === '') {
            return new \WP_Error('medlaw_missing_status', __('Status is required.', 'medlaw'), array('status' => 400));
        }

        $row = Repository::get_by_submission_id($submission_id);
        if (!$row) {
            return new \WP_Error('medlaw_submission_not_found', __('Submission not found.', 'medlaw'), array('status' => 404));
        }

        $ok = Repository::update_status((int) $row['id'], $status);
        if (!$ok) {
            return new \WP_Error('medlaw_status_update_failed', __('Could not update status.', 'medlaw'), array('status' => 500));
        }

        return new WP_REST_Response(array('submission_id' => $submission_id, 'status' => $status));
    }
}
