<?php

namespace App;

use RuntimeException;

/** Encrypts the SMTP password at rest with the key from config.php. */
final class Crypto
{
    private static function key(): string
    {
        $key = base64_decode((string) Config::get('app_key'), true);
        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException('app_key trong config.php không hợp lệ.');
        }
        return $key;
    }

    public static function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $data = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        return base64_encode($iv . $tag . $data);
    }

    public static function decrypt(string $value): string
    {
        $raw = base64_decode($value, true);
        if ($raw === false || strlen($raw) < 28) {
            return '';
        }
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        if ($plain === false) {
            throw new RuntimeException('Không giải mã được mật khẩu SMTP. Hãy nhập lại mật khẩu trong trang cấu hình email.');
        }
        return $plain;
    }
}
