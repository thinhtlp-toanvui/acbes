<?php

use App\Auth;
use App\Config;
use App\Settings;

/** Escape for HTML text and attributes. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Path prefix when the site lives in a sub-folder ('' at the domain root). */
function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        // Root .htaccess rewrites into public/ without showing it in the address.
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if (str_ends_with($base, '/public') && $path !== $base && !str_starts_with($path, $base . '/')) {
            $base = substr($base, 0, -7);
        }
    }
    return $base;
}

function url(string $path = '/'): string
{
    return base_path() . '/' . ltrim($path, '/');
}

/** Absolute address for emails. Uses the configured host, never the request's Host header. */
function absolute_url(string $path = '/'): string
{
    return rtrim((string) Config::get('base_url'), '/') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = PUBLIC_DIR . '/' . $path;
    return url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

function setting(string $name, string $default = ''): string
{
    return Settings::get($name, $default);
}

function can(string $permission): bool
{
    return Auth::can($permission);
}

function view(string $name, array $data = [], ?string $layout = null): string
{
    $render = static function (string $__file, array $__data): string {
        extract($__data, EXTR_SKIP);
        ob_start();
        try {
            require APP_DIR . "/views/$__file.php";
            return (string) ob_get_clean();
        } catch (Throwable $error) {
            ob_end_clean();
            throw $error;
        }
    };
    $content = $render($name, $data);
    return $layout ? $render($layout, ['content' => $content] + $data) : $content;
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function flash(string $message, string $type = 'ok'): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function take_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function input(string $name, string $default = ''): string
{
    $value = $_POST[$name] ?? $default;
    return is_string($value) ? trim(str_replace("\0", '', $value)) : $default;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '';
}

/** "1 June", "2–3 August", "30 July – 2 August" */
function date_range(string $start, ?string $end = null): string
{
    $a = new DateTimeImmutable($start);
    if (!$end || $end === $start) {
        return $a->format('j F');
    }
    $b = new DateTimeImmutable($end);
    return $a->format('Ym') === $b->format('Ym')
        ? $a->format('j') . '–' . $b->format('j F')
        : $a->format('j F') . ' – ' . $b->format('j F');
}

function vn_datetime(?string $value): string
{
    return $value ? (new DateTimeImmutable($value))->format('d/m/Y H:i') : '';
}

function initials(string $name): string
{
    $words = preg_split('/\s+/', trim($name)) ?: [];
    return mb_strtoupper(mb_substr($words[0] ?? '', 0, 1) . (count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
}

function slugify(string $text): string
{
    $text = str_replace(['đ', 'Đ'], 'd', $text);
    if (class_exists(Normalizer::class)) {
        $text = preg_replace('/\p{Mn}/u', '', Normalizer::normalize($text, Normalizer::FORM_D));
    }
    return trim(preg_replace('/[^a-z0-9]+/', '-', mb_strtolower($text)), '-');
}
