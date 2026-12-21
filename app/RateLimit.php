<?php

namespace App;

final class RateLimit
{
    public static function tooMany(string $bucket, int $max, int $minutes): bool
    {
        return (int) DB::value(
            'SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND created_at > ?',
            [self::key($bucket), date('Y-m-d H:i:s', time() - $minutes * 60)]
        ) >= $max;
    }

    public static function hit(string $bucket): void
    {
        DB::insert('rate_limits', ['bucket' => self::key($bucket), 'created_at' => date('Y-m-d H:i:s')]);
        if (random_int(1, 50) === 1) {
            DB::run('DELETE FROM rate_limits WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
        }
    }

    public static function clear(string $bucket): void
    {
        DB::run('DELETE FROM rate_limits WHERE bucket = ?', [self::key($bucket)]);
    }

    private static function key(string $bucket): string
    {
        return hash('sha256', $bucket);
    }
}
