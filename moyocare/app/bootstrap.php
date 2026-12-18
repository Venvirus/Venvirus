<?php
declare(strict_types=1);

use MoyoCare\Core\Env;

define('ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'MoyoCare\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = ROOT . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require ROOT . '/app/helpers.php';

Env::load(ROOT . '/.env');
date_default_timezone_set('UTC'); // storage timezone; display conversion happens in views

$GLOBALS['moyocare_config'] = require ROOT . '/config/app.php';

if (config('debug')) {
    error_reporting(E_ALL);
    ini_set('display_errors', '0'); // errors are rendered by the exception handler, never raw
} else {
    error_reporting(E_ALL & ~E_DEPRECATED);
    ini_set('display_errors', '0');
}
