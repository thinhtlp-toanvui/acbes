<?php

namespace App;

final class Settings
{
    private static ?array $values = null;

    public static function get(string $name, string $default = ''): string
    {
        self::$values ??= array_column(DB::all('SELECT name, value FROM settings'), 'value', 'name');
        return self::$values[$name] ?? $default;
    }

    public static function save(array $values): void
    {
        foreach ($values as $name => $value) {
            DB::run('REPLACE INTO settings (name, value) VALUES (?, ?)', [$name, $value]);
        }
        self::$values = null;
    }
}
