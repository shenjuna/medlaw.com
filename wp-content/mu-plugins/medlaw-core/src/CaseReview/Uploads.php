<?php

declare(strict_types=1);

namespace MedLaw\Core\CaseReview;

final class Uploads
{
    public static function temp_dir(): string
    {
        $uploads = wp_upload_dir();
        return trailingslashit((string) $uploads['basedir']) . 'medlaw-temp';
    }

    public static function ensure_temp_dir(): bool
    {
        $dir = self::temp_dir();
        if (!is_dir($dir) && !wp_mkdir_p($dir)) {
            return false;
        }

        $index = trailingslashit($dir) . 'index.php';
        if (!file_exists($index)) {
            file_put_contents($index, "<?php\nhttp_response_code(403);\n");
        }

        $htaccess = trailingslashit($dir) . '.htaccess';
        if (!file_exists($htaccess)) {
            file_put_contents($htaccess, "Deny from all\n");
        }

        return true;
    }

    public static function issue_upload_token(string $submission_id): string
    {
        $token = wp_generate_password(32, false, false);
        set_transient('medlaw_upload_token_' . $token, $submission_id, 10 * MINUTE_IN_SECONDS);
        return $token;
    }

    public static function consume_upload_token(string $token): ?string
    {
        $key = 'medlaw_upload_token_' . $token;
        $submission_id = get_transient($key);
        if (!is_string($submission_id) || $submission_id === '') {
            return null;
        }

        delete_transient($key);
        return $submission_id;
    }

    public static function store_uploaded_file(string $submission_id, array $file): \WP_Error|array
    {
        if (!self::ensure_temp_dir()) {
            return new \WP_Error('medlaw_temp_dir_failed', __('Cannot initialize upload temp directory.', 'medlaw'), array('status' => 500));
        }

        if (empty($file['tmp_name']) || empty($file['name'])) {
            return new \WP_Error('medlaw_file_missing', __('No file uploaded.', 'medlaw'), array('status' => 400));
        }

        $dir = self::temp_dir();
        $final_name = wp_unique_filename($dir, self::build_storage_file_name($submission_id, (string) $file['name']));
        $target = trailingslashit($dir) . $final_name;

        $moved = false;
        if (is_uploaded_file((string) $file['tmp_name'])) {
            $moved = move_uploaded_file((string) $file['tmp_name'], $target);
        }
        if (!$moved) {
            $moved = rename((string) $file['tmp_name'], $target);
        }

        if (!$moved) {
            return new \WP_Error('medlaw_file_store_failed', __('Could not store attachment.', 'medlaw'), array('status' => 500));
        }

        $mime = sanitize_mime_type((string) ($file['type'] ?? 'application/octet-stream'));
        $s3_key = self::build_object_key($submission_id, $final_name);
        $uploaded = S3Adapter::put_file($s3_key, $target, $mime);

        @unlink($target);

        if (is_wp_error($uploaded)) {
            return $uploaded;
        }

        return array(
            'attachment_id' => wp_generate_uuid4(),
            'file_name' => $final_name,
            'mime_type' => $mime,
            'size' => (int) ($file['size'] ?? 0),
            'stored_at' => gmdate('c'),
            'storage' => 's3',
            'bucket' => $uploaded['bucket'],
            'region' => $uploaded['region'],
            'object_key' => $uploaded['object_key'],
            'etag' => $uploaded['etag'],
        );
    }

    public static function build_storage_file_name(string $submission_id, string $original_name): string
    {
        $sanitized_name = sanitize_file_name($original_name);
        if ($sanitized_name === '') {
            $sanitized_name = 'attachment.bin';
        }

        return $submission_id . '-' . time() . '-' . $sanitized_name;
    }

    public static function build_object_key(string $submission_id, string $file_name): string
    {
        $safe_name = ltrim(sanitize_file_name($file_name), '/');
        if ($safe_name === '') {
            $safe_name = $submission_id . '-' . time() . '-attachment.bin';
        }

        return sprintf('case-reviews/%s/%s', $submission_id, $safe_name);
    }
}
