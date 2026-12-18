<?php
declare(strict_types=1);

/** Create a Super Administrator:  php bin/make-admin.php "Full Name" admin@example.com  (password is prompted) */
if (PHP_SAPI !== 'cli') {
    exit("Run this from the command line.\n");
}
require __DIR__ . '/../app/bootstrap.php';

use MoyoCare\Core\Database;
use MoyoCare\Core\Seeder;

$name = $argv[1] ?? '';
$email = $argv[2] ?? '';
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Usage: php bin/make-admin.php \"Full Name\" admin@example.com\n");
}
$password = $argv[3] ?? '';
if ($password === '') {
    fwrite(STDOUT, 'Password (min ' . config('security.password_min_length') . ' characters): ');
    $password = trim((string) fgets(STDIN));
}
if (strlen($password) < (int) config('security.password_min_length')) {
    exit("Password is too short.\n");
}
$id = Seeder::createSuperAdmin(Database::pdo(), $name, $email, $password);
echo "Super Administrator created (user id {$id}).\n";
