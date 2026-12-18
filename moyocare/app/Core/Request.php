<?php
declare(strict_types=1);

namespace MoyoCare\Core;

final class Request
{
    private static ?string $base = null;

    /** URL prefix the app is served under, e.g. "/moyocare/public", "/moyocare" or "". */
    public static function base(): string
    {
        if (self::$base !== null) {
            return self::$base;
        }
        $script = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        $project = rtrim(str_replace('\\', '/', dirname($script)), '/');
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        if ($script !== '' && ($path === $script || str_starts_with($path, $script . '/'))) {
            return self::$base = $script;          // browsed directly via /public
        }
        if ($project !== '' && ($path === $project || str_starts_with($path, $project . '/'))) {
            return self::$base = $project;         // root .htaccess rewrote into /public
        }
        return self::$base = '';                   // virtual host pointing at /public
    }

    public static function path(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = rawurldecode($path);
        $base = self::base();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $path = '/' . trim($path, '/');
        return $path === '' ? '/' : $path;
    }

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function ip(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    }

    public static function userAgent(): string
    {
        return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public static function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    public static function str(string $key): string
    {
        $v = self::input($key, '');
        return is_string($v) ? trim($v) : '';
    }

    /** @return array<int,string> */
    public static function ids(string $key): array
    {
        $v = $_POST[$key] ?? [];
        if (!is_array($v)) {
            return [];
        }
        return array_values(array_filter(array_map('strval', $v), static fn ($x) => ctype_digit($x)));
    }
}
