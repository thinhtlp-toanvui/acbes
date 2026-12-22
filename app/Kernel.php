<?php

namespace App;

use App\Controllers\AccountController;
use App\Controllers\AdminController;
use App\Controllers\MailController;
use App\Controllers\MessageController;
use App\Controllers\PageController;
use App\Controllers\ResourceController;
use App\Controllers\SiteController;
use App\Controllers\UserController;
use ErrorException;
use Throwable;

final class Kernel
{
    /**
     * method, pattern, handler, access.
     * Access: null = public, '' = any signed-in user, otherwise the permission needed.
     * ResourceController checks its own permission, which depends on the list being edited.
     */
    private static function routes(): array
    {
        return [
            ['GET', '/admin/login', [AccountController::class, 'loginForm'], null],
            ['POST', '/admin/login', [AccountController::class, 'login'], null],
            ['GET', '/admin/forgot', [AccountController::class, 'forgotForm'], null],
            ['POST', '/admin/forgot', [AccountController::class, 'forgot'], null],
            ['GET', '/admin/password/([a-f0-9]{64})', [AccountController::class, 'passwordForm'], null],
            ['POST', '/admin/password/([a-f0-9]{64})', [AccountController::class, 'password'], null],
            ['POST', '/admin/logout', [AccountController::class, 'logout'], ''],
            ['GET', '/admin/account', [AccountController::class, 'account'], ''],
            ['POST', '/admin/account', [AccountController::class, 'saveAccount'], ''],

            ['GET', '/admin', [AdminController::class, 'dashboard'], ''],
            ['GET', '/admin/settings', [AdminController::class, 'settings'], 'settings'],
            ['POST', '/admin/settings', [AdminController::class, 'saveSettings'], 'settings'],
            ['GET', '/admin/media', [AdminController::class, 'media'], 'media'],
            ['POST', '/admin/media', [AdminController::class, 'uploadMedia'], 'media'],
            ['POST', '/admin/media/(\d+)/delete', [AdminController::class, 'deleteMedia'], 'media'],
            ['POST', '/admin/editor-upload', [AdminController::class, 'editorUpload'], ''],
            ['GET', '/admin/activity', [AdminController::class, 'activity'], 'activity'],

            ['GET', '/admin/pages', [PageController::class, 'index'], 'pages.edit'],
            ['GET', '/admin/pages/new', [PageController::class, 'create'], 'pages.manage'],
            ['POST', '/admin/pages/new', [PageController::class, 'store'], 'pages.manage'],
            ['POST', '/admin/pages/sort', [PageController::class, 'sort'], 'pages.manage'],
            ['GET', '/admin/pages/(\d+)', [PageController::class, 'edit'], 'pages.edit'],
            ['POST', '/admin/pages/(\d+)', [PageController::class, 'update'], 'pages.edit'],
            ['POST', '/admin/pages/(\d+)/delete', [PageController::class, 'delete'], 'pages.manage'],
            ['GET', '/admin/pages/(\d+)/revisions/(\d+)', [PageController::class, 'revision'], 'pages.edit'],
            ['POST', '/admin/pages/(\d+)/revisions/(\d+)', [PageController::class, 'restore'], 'pages.edit'],

            ['GET', '/admin/list/([a-z-]+)', [ResourceController::class, 'index'], ''],
            ['GET', '/admin/list/([a-z-]+)/new', [ResourceController::class, 'create'], ''],
            ['POST', '/admin/list/([a-z-]+)/new', [ResourceController::class, 'store'], ''],
            ['POST', '/admin/list/([a-z-]+)/sort', [ResourceController::class, 'sort'], ''],
            ['GET', '/admin/list/([a-z-]+)/(\d+)', [ResourceController::class, 'edit'], ''],
            ['POST', '/admin/list/([a-z-]+)/(\d+)', [ResourceController::class, 'update'], ''],
            ['POST', '/admin/list/([a-z-]+)/(\d+)/delete', [ResourceController::class, 'delete'], ''],

            ['GET', '/admin/messages', [MessageController::class, 'index'], 'messages'],
            ['GET', '/admin/messages/(\d+)', [MessageController::class, 'show'], 'messages'],
            ['POST', '/admin/messages/(\d+)/reply', [MessageController::class, 'reply'], 'messages'],
            ['POST', '/admin/messages/(\d+)/delete', [MessageController::class, 'delete'], 'messages'],

            ['GET', '/admin/mail', [MailController::class, 'index'], 'mail'],
            ['POST', '/admin/mail', [MailController::class, 'save'], 'mail'],
            ['POST', '/admin/mail/test', [MailController::class, 'test'], 'mail'],
            ['GET', '/admin/mail/templates', [MailController::class, 'templates'], 'mail'],
            ['GET', '/admin/mail/templates/([a-z_]+)', [MailController::class, 'template'], 'mail'],
            ['POST', '/admin/mail/templates/([a-z_]+)', [MailController::class, 'saveTemplate'], 'mail'],
            ['GET', '/admin/mail/log', [MailController::class, 'log'], 'mail'],

            ['GET', '/admin/users', [UserController::class, 'index'], 'users'],
            ['GET', '/admin/users/new', [UserController::class, 'create'], 'users'],
            ['POST', '/admin/users/new', [UserController::class, 'store'], 'users'],
            ['GET', '/admin/users/(\d+)', [UserController::class, 'edit'], 'users'],
            ['POST', '/admin/users/(\d+)', [UserController::class, 'update'], 'users'],
            ['POST', '/admin/users/(\d+)/invite', [UserController::class, 'invite'], 'users'],
            ['POST', '/admin/users/(\d+)/delete', [UserController::class, 'delete'], 'users'],
            ['GET', '/admin/roles', [UserController::class, 'roles'], 'users'],
            ['GET', '/admin/roles/new', [UserController::class, 'roleForm'], 'users'],
            ['POST', '/admin/roles/new', [UserController::class, 'saveRole'], 'users'],
            ['GET', '/admin/roles/(\d+)', [UserController::class, 'roleForm'], 'users'],
            ['POST', '/admin/roles/(\d+)', [UserController::class, 'saveRole'], 'users'],
            ['POST', '/admin/roles/(\d+)/delete', [UserController::class, 'deleteRole'], 'users'],

            ['GET', '/sitemap.xml', [SiteController::class, 'sitemap'], null],
            ['GET', '/', [SiteController::class, 'home'], null],
            ['POST', '/contact', [SiteController::class, 'contact'], null],
            ['GET', '/([a-z0-9-]+)', [SiteController::class, 'page'], null],
            ['GET', '/([a-z0-9-]+)/([a-z0-9-]+)', [SiteController::class, 'edition'], null],
        ];
    }

    public static function run(): void
    {
        self::boot();
        $path = self::path();
        try {
            if (!Config::exists()) {
                (new Installer())->handle();
                return;
            }
            Migrator::run();
            self::session($path);
            echo self::dispatch($path);
        } catch (HttpError $error) {
            self::fail($error->status, $error->getMessage(), $path);
        } catch (Throwable $error) {
            error_log((string) $error);
            self::fail(500, Config::get('debug') ? (string) $error : '', $path);
        }
    }

    private static function boot(): void
    {
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
        if (is_writable(ROOT_DIR . '/storage/logs')) {
            ini_set('error_log', ROOT_DIR . '/storage/logs/php-error.log');
        }
        error_reporting(E_ALL);
        set_error_handler(static function (int $level, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $level)) {
                return false;
            }
            if ($level & (E_DEPRECATED | E_USER_DEPRECATED)) {
                error_log("$message in $file:$line");
                return true;
            }
            throw new ErrorException($message, 0, $level, $file, $line);
        });
        mb_internal_encoding('UTF-8');
        date_default_timezone_set((string) Config::get('timezone', 'Asia/Ho_Chi_Minh'));

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        self::contentPolicy();
    }

    /** Google's hosts are allowed only on public pages, and only while Google Analytics is on. */
    public static function contentPolicy(bool $analytics = false): void
    {
        $script = $analytics ? ' https://www.googletagmanager.com' : '';
        $connect = $analytics ? ' https://www.googletagmanager.com https://*.google-analytics.com https://*.google.com' : '';
        header("Content-Security-Policy: default-src 'self'; script-src 'self'{$script}; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob: https:; font-src 'self'; connect-src 'self'{$connect}; frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com https://player.vimeo.com https://www.google.com; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
    }

    private static function path(): string
    {
        $path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $base = base_path();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $path = '/' . trim($path, '/');
        return $path === '/index.php' ? '/' : $path;
    }

    /** Public pages stay cookie-free; only the admin area and the contact form need a session. */
    private static function session(string $path): void
    {
        if (!str_starts_with($path, '/admin') && $path !== '/contact') {
            return;
        }
        session_name('acbes_session');
        session_set_cookie_params([
            'path' => base_path() . '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => self::isHttps(),
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();
        header('Cache-Control: no-store');
    }

    public static function isHttps(): bool
    {
        return (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off')
            || str_starts_with((string) Config::get('base_url', ''), 'https://');
    }

    private static function dispatch(string $path): string
    {
        $method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
        foreach (self::routes() as [$verb, $pattern, [$class, $action], $access]) {
            if ($verb !== $method || !preg_match("~^$pattern$~D", $path, $match)) {
                continue;
            }
            if ($access !== null) {
                if (!Auth::user()) {
                    if ($method === 'GET') {
                        $_SESSION['intended'] = $path;
                    }
                    redirect('/admin/login');
                }
                if ($access !== '' && !can($access)) {
                    throw new HttpError(403);
                }
            }
            if ($method === 'POST') {
                self::checkCsrf();
            }
            $arguments = array_map(static fn($v) => ctype_digit($v) ? (int) $v : $v, array_slice($match, 1));
            return (string) (new $class())->$action(...$arguments);
        }
        throw new HttpError(404);
    }

    private static function checkCsrf(): void
    {
        // PHP empties $_POST when the body is over post_max_size.
        if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0 && !isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            throw new HttpError(413);
        }
        $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
            throw new HttpError(419);
        }
    }

    private static function fail(int $status, string $detail, string $path): void
    {
        http_response_code($status);
        $admin = str_starts_with($path, '/admin');
        try {
            if ($admin || $status === 500) {
                echo view('errors/admin', compact('status', 'detail', 'admin'));
            } else {
                echo view('errors/site', ['status' => $status, 'title' => $status === 404 ? 'Page not found' : 'Request not accepted', 'page' => null], 'site/layout');
            }
        } catch (Throwable) {
            echo 'Error ' . $status;
        }
    }
}
