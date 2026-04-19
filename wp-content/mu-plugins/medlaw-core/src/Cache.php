<?php

declare(strict_types=1);

namespace MedLaw\Core;

final class Cache
{
    private const VERSION_OPTION = 'medlaw_cache_version';

    public static function version(): int
    {
        return (int) get_option(self::VERSION_OPTION, 1);
    }

    public static function bump_version(): void
    {
        update_option(self::VERSION_OPTION, self::version() + 1, false);
    }

    public static function key(string $namespace, array $context = array()): string
    {
        return 'medlaw:' . $namespace . ':' . self::version() . ':' . md5(wp_json_encode($context));
    }

    public static function get(string $key): mixed
    {
        return wp_cache_get($key, 'medlaw');
    }

    public static function set(string $key, mixed $value, int $ttl = 300): void
    {
        wp_cache_set($key, $value, 'medlaw', $ttl);
    }
}

