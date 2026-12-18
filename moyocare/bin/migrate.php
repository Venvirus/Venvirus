<?php
declare(strict_types=1);

/**
 * Command line setup:   php bin/migrate.php          (apply migrations, then seed defaults)
 * From WAMP: open the WAMP terminal, cd to the project folder, run it with WAMP's php.exe.
 */
if (PHP_SAPI !== 'cli') {
    exit("Run this from the command line.\n");
}
require __DIR__ . '/../app/bootstrap.php';

use MoyoCare\Core\Database;
use MoyoCare\Core\Migrator;
use MoyoCare\Core\Seeder;

$c = config('database');
try {
    $server = Database::connect($c['host'], $c['port'], null, $c['user'], $c['pass']);
    $server->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $c['name']) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo = Database::connect($c['host'], $c['port'], $c['name'], $c['user'], $c['pass']);
} catch (Throwable $e) {
    fwrite(STDERR, 'Database connection failed: ' . $e->getMessage() . "\nCheck DB_* values in .env and that MySQL is running.\n");
    exit(1);
}

foreach (Migrator::migrate($pdo, ROOT . '/database/migrations') as $line) {
    echo $line, "\n";
}
foreach (Seeder::run($pdo) as $line) {
    echo $line, "\n";
}
echo "Done. Create the first administrator with: php bin/make-admin.php \"Full Name\" email@example.com\n";
