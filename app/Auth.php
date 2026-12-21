<?php

namespace App;

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            if ($id = $_SESSION['user_id'] ?? null) {
                $user = self::find((int) $id);
                if ($user && $user['is_active'] && (int) $user['session_version'] === ($_SESSION['user_version'] ?? 0)) {
                    self::$user = $user;
                } else {
                    unset($_SESSION['user_id'], $_SESSION['user_version']);
                }
            }
        }
        return self::$user;
    }

    public static function find(int $id): ?array
    {
        $user = DB::one('SELECT u.*, r.name AS role_name, r.is_super FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$id]);
        if ($user) {
            $user['permissions'] = self::rolePermissions((int) $user['role_id'], (bool) $user['is_super']);
        }
        return $user;
    }

    /** @return string[] */
    public static function rolePermissions(int $roleId, bool $isSuper): array
    {
        return $isSuper
            ? array_keys(Permissions::all())
            : array_column(DB::all('SELECT permission FROM role_permissions WHERE role_id = ?', [$roleId]), 'permission');
    }

    public static function id(): ?int
    {
        return self::user() ? (int) self::user()['id'] : null;
    }

    public static function isSuper(): bool
    {
        return (bool) (self::user()['is_super'] ?? false);
    }

    public static function can(string $permission): bool
    {
        return in_array($permission, self::user()['permissions'] ?? [], true);
    }

    /** A user may hand out, or act on, only roles whose permissions they hold themselves. */
    public static function canGrantRole(int $roleId): bool
    {
        if (self::isSuper()) {
            return true;
        }
        $role = DB::one('SELECT * FROM roles WHERE id = ?', [$roleId]);
        return $role && !$role['is_super']
            && !array_diff(self::rolePermissions($roleId, false), self::user()['permissions'] ?? []);
    }

    public static function attempt(string $email, string $password): bool
    {
        $user = DB::one('SELECT id, password_hash, is_active, session_version FROM users WHERE email = ?', [$email]);
        // Always verify something, so timing does not reveal which emails exist.
        $hash = $user['password_hash'] ?? '$2y$12$YDTBNDuDyExoTbgcKPUHIOWS.X94uJ8xpNc3YzGyvCSRZW6u6KuBu';
        if (!password_verify($password, $hash) || !$user || !$user['is_active']) {
            return false;
        }
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            DB::update('users', (int) $user['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        }
        self::login((int) $user['id'], (int) $user['session_version']);
        return true;
    }

    public static function login(int $id, int $version): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $id;
        $_SESSION['user_version'] = $version;
        unset($_SESSION['csrf']);
        self::$loaded = false;
        self::$user = null;
        DB::run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$id]);
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        self::$user = null;
    }

    /** Sets a password and ends every other session of that user. */
    public static function setPassword(int $userId, string $password): void
    {
        DB::run(
            'UPDATE users SET password_hash = ?, session_version = session_version + 1 WHERE id = ?',
            [password_hash($password, PASSWORD_DEFAULT), $userId]
        );
        DB::run('DELETE FROM password_resets WHERE user_id = ?', [$userId]);
        if ($userId === (int) ($_SESSION['user_id'] ?? 0)) {
            $_SESSION['user_version'] = (int) DB::value('SELECT session_version FROM users WHERE id = ?', [$userId]);
        }
    }

    public static function passwordProblem(string $password): ?string
    {
        if (mb_strlen($password) < 10) {
            return 'Mật khẩu cần ít nhất 10 ký tự.';
        }
        // bcrypt ignores everything after 72 bytes.
        return strlen($password) > 72 ? 'Mật khẩu quá dài (tối đa 72 byte).' : null;
    }

    /** Creates a one-time link for choosing a password. */
    public static function passwordLink(int $userId, int $hours): string
    {
        $token = bin2hex(random_bytes(32));
        DB::run('DELETE FROM password_resets WHERE user_id = ? OR expires_at < NOW()', [$userId]);
        DB::insert('password_resets', [
            'token_hash' => hash('sha256', $token),
            'user_id' => $userId,
            'expires_at' => date('Y-m-d H:i:s', time() + $hours * 3600),
        ]);
        return absolute_url('/admin/password/' . $token);
    }
}
