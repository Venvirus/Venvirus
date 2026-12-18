<?php
declare(strict_types=1);

/**
 * One-time browser installer for WAMP.
 * Creates the database, runs the migrations, seeds roles and permissions, writes .env and creates
 * the first Super Administrator. It locks itself (storage/installed.lock) when finished.
 */
require __DIR__ . '/../app/bootstrap.php';

use MoyoCare\Core\Csrf;
use MoyoCare\Core\Database;
use MoyoCare\Core\Migrator;
use MoyoCare\Core\Seeder;
use MoyoCare\Core\Session;
use MoyoCare\Core\View;

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; frame-ancestors 'self'; form-action 'self'");
header('Cache-Control: no-store');

$clientAddress = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($clientAddress, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('The installer is only available from the server itself.');
}

Session::start();
Session::rotateFormState();

$lock = ROOT . '/storage/installed.lock';
$render = static function (array $data): void {
    echo View::render('install', $data, 'layouts/auth');
    exit;
};

if (is_file($lock)) {
    http_response_code(403);
    $render(['title' => 'Already installed', 'locked' => true, 'checks' => [], 'ready' => false]);
}

$checks = [
    ['PHP 8.1 or newer', version_compare(PHP_VERSION, '8.1.0', '>='), 'You have ' . PHP_VERSION],
    ['PDO MySQL driver (pdo_mysql)', extension_loaded('pdo_mysql'), 'Enable pdo_mysql in the WAMP PHP extensions menu'],
    ['Multibyte strings (mbstring)', extension_loaded('mbstring'), 'Enable mbstring in the WAMP PHP extensions menu'],
    ['Folder storage/ is writable', is_writable(ROOT . '/storage') && is_writable(ROOT . '/storage/logs'), 'Give the web server write access to storage/'],
    ['Folder for .env is writable', is_writable(ROOT) || (is_file(ROOT . '/.env') && is_writable(ROOT . '/.env')), 'Give the web server write access to the project folder, or create .env by hand'],
];
$ready = !in_array(false, array_column($checks, 1), true);

$defaults = [
    'db_host' => Env_get('DB_HOST', '127.0.0.1'), 'db_port' => Env_get('DB_PORT', '3306'),
    'db_name' => Env_get('DB_NAME', 'moyocare_db'), 'db_user' => Env_get('DB_USER', 'root'),
    'admin_name' => '', 'admin_email' => '',
];
function Env_get(string $k, string $d): string { return (string) \MoyoCare\Core\Env::get($k, $d); }

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $ready) {
    if (!Csrf::verify()) {
        http_response_code(419);
        exit('Form expired. Reload the page and try again.');
    }
    $in = [];
    foreach (['db_host', 'db_port', 'db_name', 'db_user', 'admin_name', 'admin_email'] as $k) {
        $in[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $in['db_pass'] = (string) ($_POST['db_pass'] ?? '');
    $adminPass = (string) ($_POST['admin_password'] ?? '');
    $adminPass2 = (string) ($_POST['admin_password_confirmation'] ?? '');
    $min = (int) config('security.password_min_length', 10);

    $errors = [];
    if ($in['db_host'] === '') { $errors['db_host'] = 'Enter the database host (127.0.0.1 on WAMP).'; }
    if (!ctype_digit($in['db_port'])) { $errors['db_port'] = 'Port must be a number (3306 on WAMP).'; }
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $in['db_name'])) { $errors['db_name'] = 'Use letters, numbers and underscores only.'; }
    if ($in['db_user'] === '') { $errors['db_user'] = 'Enter the database user (root on WAMP).'; }
    if (preg_match('/[\r\n]/', $in['db_pass']) || (str_contains($in['db_pass'], '"') && str_contains($in['db_pass'], "'"))) { $errors['db_pass'] = 'This password contains characters the installer cannot store. Change the database password.'; }
    if ($in['admin_name'] === '') { $errors['admin_name'] = 'Enter the administrator\'s full name.'; }
    if (!filter_var($in['admin_email'], FILTER_VALIDATE_EMAIL)) { $errors['admin_email'] = 'Enter a valid email address.'; }
    if (strlen($adminPass) < $min) { $errors['admin_password'] = "Use at least {$min} characters."; }
    elseif ($adminPass !== $adminPass2) { $errors['admin_password'] = 'The two passwords do not match.'; }

    if (!$errors) {
        try {
            $server = Database::connect($in['db_host'], (int) $in['db_port'], null, $in['db_user'], $in['db_pass']);
            $server->exec('CREATE DATABASE IF NOT EXISTS `' . $in['db_name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $pdo = Database::connect($in['db_host'], (int) $in['db_port'], $in['db_name'], $in['db_user'], $in['db_pass']);

            $log = Migrator::migrate($pdo, ROOT . '/database/migrations');
            $log = array_merge($log, Seeder::run($pdo));

            if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
                Seeder::createSuperAdmin($pdo, $in['admin_name'], $in['admin_email'], $adminPass);
                $log[] = 'Super Administrator created';
            } else {
                $log[] = 'Users already exist: no administrator was created';
            }

            $quote = static fn (string $v): string => str_contains($v, '"') ? "'" . $v . "'" : '"' . $v . '"';
            $env = "APP_NAME=MoyoCare\nAPP_ENV=local\nAPP_DEBUG=false\nAPP_URL=\n\n"
                . "DB_HOST={$in['db_host']}\nDB_PORT={$in['db_port']}\nDB_NAME={$in['db_name']}\nDB_USER={$in['db_user']}\nDB_PASS=" . $quote($in['db_pass']) . "\n\nMAIL_DRIVER=log\n";
            if (@file_put_contents(ROOT . '/.env', $env, LOCK_EX) === false) {
                throw new RuntimeException('Database was created, but .env could not be written. Create .env by hand from .env.example.');
            }
            @chmod(ROOT . '/.env', 0600);
            file_put_contents($lock, gmdate('Y-m-d H:i:s'));

            Session::flash('success', 'MoyoCare is installed. Sign in with the administrator account you just created.');
            header('Location: ' . MoyoCare\Core\Request::base() . '/login');
            exit;
        } catch (Throwable $e) {
            @file_put_contents(ROOT . '/storage/logs/app.log', '[' . gmdate('Y-m-d H:i:s') . ' UTC] INSTALL: ' . $e->getMessage() . "\n", FILE_APPEND | LOCK_EX);
            $errors['general'] = 'Setup stopped: ' . $e->getMessage();
        }
    }
    Session::flashForm($errors, $in);
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}

$render(['title' => 'Set up MoyoCare', 'locked' => false, 'checks' => $checks, 'ready' => $ready, 'defaults' => $defaults]);
