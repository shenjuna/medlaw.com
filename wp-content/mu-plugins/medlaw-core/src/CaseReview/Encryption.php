<?php

declare(strict_types=1);

namespace MedLaw\Core\CaseReview;

final class Encryption
{
    public static function key_version(): string
    {
        return (string) (getenv('MEDLAW_CASE_REVIEW_KEY_VERSION') ?: 'v1');
    }

    public static function encrypt(array $payload): ?string
    {
        $keyB64 = getenv('MEDLAW_CASE_REVIEW_KEY');
        if (!$keyB64) {
            return null;
        }

        return self::encrypt_with_key($payload, (string) $keyB64, self::key_version());
    }

    public static function encrypt_with_key(array $payload, string $base64_key, string $key_version): ?string
    {
        if (!function_exists('sodium_crypto_secretbox')) {
            return null;
        }

        $key = sodium_base642bin($base64_key, SODIUM_BASE64_VARIANT_ORIGINAL);
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plaintext = wp_json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($plaintext === false) {
            return null;
        }

        $cipher = sodium_crypto_secretbox($plaintext, $nonce, $key);
        return wp_json_encode(
            array(
                'v' => $key_version,
                'n' => sodium_bin2base64($nonce, SODIUM_BASE64_VARIANT_ORIGINAL),
                'c' => sodium_bin2base64($cipher, SODIUM_BASE64_VARIANT_ORIGINAL),
            ),
            JSON_UNESCAPED_UNICODE
        );
    }

    public static function decrypt(string $encoded): ?array
    {
        $keyB64 = getenv('MEDLAW_CASE_REVIEW_KEY');
        if (!$keyB64) {
            return null;
        }

        return self::decrypt_with_key($encoded, (string) $keyB64);
    }

    public static function decrypt_with_key(string $encoded, string $base64_key): ?array
    {
        if (!function_exists('sodium_crypto_secretbox_open')) {
            return null;
        }

        $payload = json_decode($encoded, true);
        if (!is_array($payload) || empty($payload['n']) || empty($payload['c'])) {
            return null;
        }

        $key = sodium_base642bin($base64_key, SODIUM_BASE64_VARIANT_ORIGINAL);
        $nonce = sodium_base642bin((string) $payload['n'], SODIUM_BASE64_VARIANT_ORIGINAL);
        $cipher = sodium_base642bin((string) $payload['c'], SODIUM_BASE64_VARIANT_ORIGINAL);

        $plain = sodium_crypto_secretbox_open($cipher, $nonce, $key);
        if ($plain === false) {
            return null;
        }

        $decoded = json_decode($plain, true);
        return is_array($decoded) ? $decoded : null;
    }
}
