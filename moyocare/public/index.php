<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use MoyoCare\Core\Database;
use MoyoCare\Core\Request;
use MoyoCare\Core\Router;
use MoyoCare\Core\Session;

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; frame-ancestors 'self'; form-action 'self'; base-uri 'self'");

set_exception_handler(static function (Throwable $e): void {
    @file_put_contents(ROOT . '/storage/logs/app.log', sprintf("[%s UTC] %s: %s in %s:%d\n", gmdate('Y-m-d H:i:s'), get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()), FILE_APPEND | LOCK_EX);
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    $detail = config('debug') ? '<pre>' . e(get_class($e) . ': ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine()) . '</pre>' : '';
    echo '<!doctype html><meta charset="utf-8"><title>Something went wrong</title><body style="font-family:Segoe UI,sans-serif;max-width:36rem;margin:4rem auto;padding:0 1rem"><h1>Something went wrong</h1><p>The system hit an unexpected problem and the details were logged. Try again in a moment.</p>' . $detail . '</body>';
    exit;
});

// First run: send people to the installer until an administrator exists.
$lock = ROOT . '/storage/installed.lock';
if (!is_file($lock)) {
    $installed = false;
    if (is_file(ROOT . '/.env')) {
        try {
            $installed = (int) Database::value('SELECT COUNT(*) FROM users') > 0;
        } catch (Throwable) {
            $installed = false;
        }
    }
    if ($installed) {
        @file_put_contents($lock, utc_now());
    } else {
        header('Location: ' . Request::base() . '/install.php');
        exit;
    }
}

Session::start();
Session::rotateFormState();

$router = new Router();
require ROOT . '/routes/web.php';
$router->dispatch(Request::method(), Request::path());
