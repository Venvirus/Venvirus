<?php
declare(strict_types=1);

use MoyoCare\Core\Request;
use MoyoCare\Core\Session;
use MoyoCare\Core\Csrf;
use MoyoCare\Core\Auth;

function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['moyocare_config'] ?? [];
    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    // Always relative to wherever the app is served, so it works from localhost and from other
    // computers on the clinic network (for example http://192.168.1.10/moyocare).
    return Request::base() . '/' . ltrim($path, '/');
}

/** Full address for emails and SMS. Set APP_URL in .env for production; otherwise the request host is used. */
function absolute_url(string $path = ''): string
{
    $configured = rtrim((string) config('url', ''), '/');
    if ($configured !== '') {
        return $configured . '/' . ltrim($path, '/');
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^[A-Za-z0-9.\-]+(:\d{1,5})?$/', $host)) {
        $host = 'localhost';
    }
    return ($https ? 'https://' : 'http://') . $host . url($path);
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path): never
{
    $target = preg_match('#^https?://#i', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function old(string $key, mixed $default = ''): mixed
{
    $old = Session::get('_old', []);
    return $old[$key] ?? $default;
}

function error_for(string $key): ?string
{
    $errors = Session::get('_errors', []);
    return $errors[$key] ?? null;
}

function field_error(string $key): string
{
    $msg = error_for($key);
    return $msg ? '<p class="field-error" role="alert">' . e($msg) . '</p>' : '';
}

function can(string $permission): bool
{
    return Auth::can($permission);
}

/** Convert a UTC database timestamp to Malawi time for display. */
function local_time(?string $utc, string $format = 'd M Y, H:i'): string
{
    if (!$utc) {
        return '';
    }
    try {
        $dt = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
        return $dt->setTimezone(new DateTimeZone((string) config('timezone_display', 'Africa/Blantyre')))->format($format);
    } catch (Throwable) {
        return $utc;
    }
}

function utc_now(): string
{
    return gmdate('Y-m-d H:i:s');
}

function is_active_path(string $prefix): bool
{
    $path = Request::path();
    return $prefix === '/dashboard' ? $path === '/dashboard' : str_starts_with($path, $prefix);
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';
    return mb_strtoupper($first . $last);
}

/** Convert a Malawi-local calendar date (Y-m-d) to the UTC timestamp at its start or end. */
function local_date_to_utc(string $date, bool $endOfDay = false): ?string
{
    try {
        $dt = new DateTimeImmutable($date . ($endOfDay ? ' 23:59:59' : ' 00:00:00'), new DateTimeZone((string) config('timezone_display', 'Africa/Blantyre')));
        return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    } catch (Throwable) {
        return null;
    }
}

function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (MoyoCare\Core\Database::all('SELECT setting_key, setting_value FROM system_settings') as $row) {
                $cache[$row['setting_key']] = (string) $row['setting_value'];
            }
        } catch (Throwable) {
            // database unavailable: fall back to defaults
        }
    }
    return $cache[$key] ?? $default;
}

/** @param array<string,mixed> $query */
function page_url(string $path, array $query, int $page): string
{
    $query['page'] = $page;
    return url($path) . '?' . http_build_query(array_filter($query, static fn ($v) => $v !== '' && $v !== null));
}

function status_label(string $status): string
{
    return ['active' => 'Active', 'suspended' => 'Suspended', 'pending' => 'Pending', 'closed' => 'Closed'][$status] ?? ucfirst($status);
}
