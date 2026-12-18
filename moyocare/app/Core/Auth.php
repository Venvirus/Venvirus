<?php
declare(strict_types=1);

namespace MoyoCare\Core;

final class Auth
{
    private static bool $loaded = false;
    private static ?array $user = null;
    private static bool $expired = false;
    private static ?string $dummyHash = null;

    public static function id(): ?int
    {
        $id = Session::get('user_id');
        return $id ? (int) $id : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function expired(): bool
    {
        return self::$expired;
    }

    /**
     * The signed-in user with roles and permissions, reloaded from the database on every request
     * so suspensions and permission changes take effect immediately.
     * @return array<string,mixed>|null
     */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;

        $id = Session::get('user_id');
        if (!$id) {
            return null;
        }

        $idleSeconds = (int) config('security.session_idle_minutes', 30) * 60;
        $last = (int) Session::get('last_activity', 0);
        if ($last > 0 && (time() - $last) > $idleSeconds) {
            self::$expired = true;
            self::forgetLogin();
            return null;
        }

        $user = Database::one(
            'SELECT id, email, phone, display_name, account_status, must_change_password, last_login_at FROM users WHERE id = ?',
            [(int) $id]
        );
        if (!$user || $user['account_status'] !== 'active') {
            self::forgetLogin();
            return null;
        }

        $roles = Database::all(
            'SELECT r.id, r.slug, r.name, r.is_staff_role FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ? ORDER BY r.id',
            [(int) $id]
        );
        $perms = Database::all(
            'SELECT DISTINCT p.slug FROM user_roles ur
               JOIN role_permissions rp ON rp.role_id = ur.role_id
               JOIN permissions p ON p.id = rp.permission_id
              WHERE ur.user_id = ?',
            [(int) $id]
        );

        $user['roles'] = $roles;
        $user['role_slugs'] = array_column($roles, 'slug');
        $user['permissions'] = array_fill_keys(array_column($perms, 'slug'), true);

        Session::set('last_activity', time());
        return self::$user = $user;
    }

    public static function can(string $permission): bool
    {
        $user = self::user();
        return $user !== null && isset($user['permissions'][$permission]);
    }

    public static function hasRole(string $slug): bool
    {
        $user = self::user();
        return $user !== null && in_array($slug, $user['role_slugs'], true);
    }

    /**
     * Verify credentials with throttling. Never reveals whether an account exists.
     * @return array{status:string,user?:array<string,mixed>,retry_minutes?:int}
     */
    public static function attempt(string $identifier, string $password): array
    {
        $identifier = self::normalizeIdentifier($identifier);
        $ip = Request::ip();
        $window = (int) config('security.login_window_minutes', 15);
        $max = (int) config('security.login_max_failures', 5);
        $since = gmdate('Y-m-d H:i:s', time() - $window * 60);

        Database::run('DELETE FROM login_attempts WHERE attempted_at < ?', [gmdate('Y-m-d H:i:s', time() - 86400)]);

        $byIdentity = (int) Database::value('SELECT COUNT(*) FROM login_attempts WHERE identifier = ? AND ip_address = ? AND success = 0 AND attempted_at >= ?', [$identifier, $ip, $since]);
        $byIp = (int) Database::value('SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND success = 0 AND attempted_at >= ?', [$ip, $since]);
        if ($byIdentity >= $max || $byIp >= $max * 4) {
            Audit::log('auth.login_locked', 'user', null, null, ['identifier' => $identifier], null);
            return ['status' => 'locked', 'retry_minutes' => $window];
        }

        $user = str_contains($identifier, '@')
            ? Database::one('SELECT * FROM users WHERE email = ?', [$identifier])
            : Database::one('SELECT * FROM users WHERE phone = ?', [$identifier]);

        $valid = $user
            ? password_verify($password, $user['password_hash'])
            : password_verify($password, self::dummyHash()); // equalise timing for unknown accounts

        if (!$user || !$valid) {
            Database::insert('login_attempts', ['identifier' => $identifier, 'ip_address' => $ip, 'success' => 0, 'attempted_at' => utc_now()]);
            Audit::log('auth.login_failed', 'user', $user['id'] ?? null, null, ['identifier' => $identifier], $user['id'] ?? null);
            return ['status' => 'invalid'];
        }

        if ($user['account_status'] !== 'active') {
            Audit::log('auth.login_blocked', 'user', $user['id'], null, ['status' => $user['account_status']], (int) $user['id']);
            return ['status' => 'inactive'];
        }

        Database::run('DELETE FROM login_attempts WHERE identifier = ? AND ip_address = ?', [$identifier, $ip]);
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            Database::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        return ['status' => 'ok', 'user' => $user];
    }

    /** Start an authenticated session for a verified user. */
    public static function login(int $userId, string $auditAction = 'auth.login'): void
    {
        Session::regenerate(); // prevent session fixation
        Session::set('user_id', $userId);
        Session::set('last_activity', time());
        Database::run('UPDATE users SET last_login_at = ? WHERE id = ?', [utc_now(), $userId]);
        self::$loaded = false;
        self::$user = null;
        Audit::log($auditAction, 'user', $userId, null, null, $userId);
    }

    public static function logout(): void
    {
        if (self::id()) {
            Audit::log('auth.logout', 'user', self::id());
        }
        self::forgetLogin();
        Session::destroy();
        Session::start();
    }

    public static function auditDenied(string $permission): void
    {
        Audit::log('auth.access_denied', 'permission', $permission);
    }

    public static function normalizeIdentifier(string $raw): string
    {
        $raw = trim($raw);
        return str_contains($raw, '@') ? mb_strtolower($raw) : (string) Phone::normalize($raw);
    }

    public static function hashPassword(string $plain): string
    {
        return password_hash($plain, PASSWORD_DEFAULT);
    }

    public static function randomPassword(int $length = 12): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $out;
    }

    private static function forgetLogin(): void
    {
        Session::forget('user_id');
        Session::forget('last_activity');
        self::$user = null;
        self::$loaded = true;
    }

    private static function dummyHash(): string
    {
        return self::$dummyHash ??= password_hash('moyocare-timing-equaliser', PASSWORD_DEFAULT);
    }
}
