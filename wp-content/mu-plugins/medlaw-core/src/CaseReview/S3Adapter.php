<?php

declare(strict_types=1);

namespace MedLaw\Core\CaseReview;

final class S3Adapter
{
    public static function put_file(string $key, string $file_path, string $content_type = 'application/octet-stream'): \WP_Error|array
    {
        if (!is_readable($file_path)) {
            return new \WP_Error('medlaw_s3_file_not_readable', __('Upload source file not readable.', 'medlaw'), array('status' => 500));
        }

        $bucket = self::bucket();
        if ($bucket === '') {
            return new \WP_Error('medlaw_s3_bucket_missing', __('S3 bucket is not configured.', 'medlaw'), array('status' => 500));
        }

        $creds = self::credentials();
        if (is_wp_error($creds)) {
            return $creds;
        }

        $region = self::region();
        $host = $region === 'us-east-1' ? 's3.amazonaws.com' : sprintf('s3.%s.amazonaws.com', $region);
        $uri = '/' . rawurlencode($bucket) . '/' . self::encode_key_path($key);
        $endpoint = 'https://' . $host . $uri;

        $payload = file_get_contents($file_path);
        if ($payload === false) {
            return new \WP_Error('medlaw_s3_read_failed', __('Could not read upload source file.', 'medlaw'), array('status' => 500));
        }

        $amz_date = gmdate('Ymd\THis\Z');
        $date_stamp = gmdate('Ymd');
        $payload_hash = hash('sha256', $payload);

        $headers = array(
            'host' => $host,
            'x-amz-content-sha256' => $payload_hash,
            'x-amz-date' => $amz_date,
            'content-type' => $content_type,
        );
        if ($creds['session_token'] !== '') {
            $headers['x-amz-security-token'] = $creds['session_token'];
        }

        ksort($headers);
        $canonical_headers = '';
        foreach ($headers as $name => $value) {
            $canonical_headers .= strtolower($name) . ':' . trim((string) $value) . "\n";
        }
        $signed_headers = implode(';', array_keys($headers));

        $canonical_request = implode(
            "\n",
            array(
                'PUT',
                $uri,
                '',
                $canonical_headers,
                $signed_headers,
                $payload_hash,
            )
        );

        $credential_scope = sprintf('%s/%s/s3/aws4_request', $date_stamp, $region);
        $string_to_sign = implode(
            "\n",
            array(
                'AWS4-HMAC-SHA256',
                $amz_date,
                $credential_scope,
                hash('sha256', $canonical_request),
            )
        );

        $signature = hash_hmac(
            'sha256',
            $string_to_sign,
            self::signing_key($creds['secret_access_key'], $date_stamp, $region),
            false
        );

        $authorization = sprintf(
            'AWS4-HMAC-SHA256 Credential=%s/%s, SignedHeaders=%s, Signature=%s',
            $creds['access_key_id'],
            $credential_scope,
            $signed_headers,
            $signature
        );

        $request_headers = array(
            'Authorization' => $authorization,
            'x-amz-date' => $amz_date,
            'x-amz-content-sha256' => $payload_hash,
            'Content-Type' => $content_type,
        );
        if ($creds['session_token'] !== '') {
            $request_headers['x-amz-security-token'] = $creds['session_token'];
        }

        $response = wp_remote_request(
            $endpoint,
            array(
                'method' => 'PUT',
                'headers' => $request_headers,
                'body' => $payload,
                'timeout' => 60,
            )
        );

        if (is_wp_error($response)) {
            return $response;
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        if ($status < 200 || $status >= 300) {
            return new \WP_Error(
                'medlaw_s3_put_failed',
                __('S3 upload failed.', 'medlaw'),
                array(
                    'status' => 500,
                    's3_status' => $status,
                    'body' => wp_remote_retrieve_body($response),
                )
            );
        }

        return array(
            'bucket' => $bucket,
            'region' => $region,
            'object_key' => $key,
            'etag' => wp_remote_retrieve_header($response, 'etag'),
        );
    }

    public static function create_presigned_put(string $key, int $expires_in_seconds = 600): \WP_Error|array
    {
        $bucket = self::bucket();
        if ($bucket === '') {
            return new \WP_Error('medlaw_s3_bucket_missing', __('S3 bucket is not configured.', 'medlaw'), array('status' => 500));
        }

        $creds = self::credentials();
        if (is_wp_error($creds)) {
            return $creds;
        }

        $expires = max(60, min(3600, $expires_in_seconds));
        $region = self::region();
        $host = $region === 'us-east-1' ? 's3.amazonaws.com' : sprintf('s3.%s.amazonaws.com', $region);
        $uri = '/' . rawurlencode($bucket) . '/' . self::encode_key_path($key);

        $amz_date = gmdate('Ymd\THis\Z');
        $date_stamp = gmdate('Ymd');
        $credential_scope = sprintf('%s/%s/s3/aws4_request', $date_stamp, $region);
        $signed_headers = 'host';

        $query = array(
            'X-Amz-Algorithm' => 'AWS4-HMAC-SHA256',
            'X-Amz-Credential' => $creds['access_key_id'] . '/' . $credential_scope,
            'X-Amz-Date' => $amz_date,
            'X-Amz-Expires' => (string) $expires,
            'X-Amz-SignedHeaders' => $signed_headers,
        );
        if ($creds['session_token'] !== '') {
            $query['X-Amz-Security-Token'] = $creds['session_token'];
        }

        $canonical_query = self::build_canonical_query($query);
        $canonical_request = implode(
            "\n",
            array(
                'PUT',
                $uri,
                $canonical_query,
                'host:' . $host . "\n",
                $signed_headers,
                'UNSIGNED-PAYLOAD',
            )
        );

        $string_to_sign = implode(
            "\n",
            array(
                'AWS4-HMAC-SHA256',
                $amz_date,
                $credential_scope,
                hash('sha256', $canonical_request),
            )
        );

        $signature = hash_hmac(
            'sha256',
            $string_to_sign,
            self::signing_key($creds['secret_access_key'], $date_stamp, $region),
            false
        );

        $query['X-Amz-Signature'] = $signature;
        $url = 'https://' . $host . $uri . '?' . self::build_canonical_query($query);

        return array(
            'bucket' => $bucket,
            'region' => $region,
            'object_key' => $key,
            'upload_url' => $url,
            'expires_in_seconds' => $expires,
        );
    }

    private static function bucket(): string
    {
        $bucket = getenv('MEDLAW_S3_BUCKET');
        return $bucket ? trim((string) $bucket) : 'medlaw.com';
    }

    private static function region(): string
    {
        $region = getenv('MEDLAW_AWS_REGION');
        if ($region) {
            return trim((string) $region);
        }

        $aws_region = getenv('AWS_REGION');
        if ($aws_region) {
            return trim((string) $aws_region);
        }

        return 'us-west-1';
    }

    private static function credentials(): \WP_Error|array
    {
        $access_key_id = getenv('AWS_ACCESS_KEY_ID');
        $secret_access_key = getenv('AWS_SECRET_ACCESS_KEY');
        $session_token = getenv('AWS_SESSION_TOKEN') ?: '';

        if ($access_key_id && $secret_access_key) {
            return array(
                'access_key_id' => trim((string) $access_key_id),
                'secret_access_key' => trim((string) $secret_access_key),
                'session_token' => trim((string) $session_token),
            );
        }

        $profile = (string) (getenv('MEDLAW_AWS_PROFILE') ?: getenv('AWS_PROFILE') ?: 'default');
        $credentials_file = '';
        $candidates = array();

        $explicit_file = getenv('AWS_SHARED_CREDENTIALS_FILE');
        if (is_string($explicit_file) && trim($explicit_file) !== '') {
            $candidates[] = trim($explicit_file);
        }

        $home = getenv('HOME');
        if (is_string($home) && trim($home) !== '') {
            $candidates[] = trailingslashit(trim($home)) . '.aws/credentials';
        }

        $candidates[] = '/home/www-data/.aws/credentials';
        $candidates[] = '/root/.aws/credentials';

        foreach (array_unique($candidates) as $candidate) {
            if (is_readable($candidate)) {
                $credentials_file = $candidate;
                break;
            }
        }

        if ($credentials_file === '') {
            return new \WP_Error('medlaw_s3_credentials_file_missing', __('AWS credentials file not found for profile.', 'medlaw'), array('status' => 500));
        }

        if (!is_readable($credentials_file)) {
            return new \WP_Error('medlaw_s3_credentials_file_missing', __('AWS credentials file not found for profile.', 'medlaw'), array('status' => 500));
        }

        $all = parse_ini_file($credentials_file, true, INI_SCANNER_RAW);
        if (!is_array($all)) {
            return new \WP_Error('medlaw_s3_profile_missing', __('AWS profile not found in credentials file.', 'medlaw'), array('status' => 500));
        }

        if (!isset($all[$profile]) && $profile !== 'default' && isset($all['default'])) {
            $profile = 'default';
        }

        if (!isset($all[$profile])) {
            return new \WP_Error('medlaw_s3_profile_missing', __('AWS profile not found in credentials file.', 'medlaw'), array('status' => 500));
        }

        $cfg = $all[$profile];
        if (empty($cfg['aws_access_key_id']) || empty($cfg['aws_secret_access_key'])) {
            return new \WP_Error('medlaw_s3_profile_incomplete', __('AWS profile is missing access keys.', 'medlaw'), array('status' => 500));
        }

        return array(
            'access_key_id' => trim((string) $cfg['aws_access_key_id']),
            'secret_access_key' => trim((string) $cfg['aws_secret_access_key']),
            'session_token' => isset($cfg['aws_session_token']) ? trim((string) $cfg['aws_session_token']) : '',
        );
    }

    private static function signing_key(string $secret, string $date_stamp, string $region): string
    {
        $k_date = hash_hmac('sha256', $date_stamp, 'AWS4' . $secret, true);
        $k_region = hash_hmac('sha256', $region, $k_date, true);
        $k_service = hash_hmac('sha256', 's3', $k_region, true);
        return hash_hmac('sha256', 'aws4_request', $k_service, true);
    }

    private static function encode_key_path(string $key): string
    {
        $segments = explode('/', ltrim($key, '/'));
        $encoded = array_map(static fn(string $seg): string => rawurlencode($seg), $segments);
        return implode('/', $encoded);
    }

    private static function build_canonical_query(array $query): string
    {
        ksort($query);
        $pairs = array();
        foreach ($query as $k => $v) {
            $pairs[] = rawurlencode((string) $k) . '=' . rawurlencode((string) $v);
        }
        return implode('&', $pairs);
    }
}
