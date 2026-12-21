<?php

namespace App;

final class Config
{
    private static ?array $values = null;

    public static function file(): string
    {
        return ROOT_DIR . '/config/config.php';
    }

    public static function exists(): bool
    {
        return is_file(self::file());
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::$values ??= self::exists() ? require self::file() : [];
        return self::$values[$key] ?? $default;
    }

    public static function set(array $values): void
    {
        self::$values = $values;
    }
}
