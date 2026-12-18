<?php
declare(strict_types=1);

use MoyoCare\Core\Env;

return [
    'name'  => Env::get('APP_NAME', 'MoyoCare'),
    'env'   => Env::get('APP_ENV', 'production'),
    'debug' => in_array(strtolower((string) Env::get('APP_DEBUG', 'false')), ['1', 'true', 'yes'], true),
    'url'   => Env::get('APP_URL', ''),

    // All timestamps are stored in UTC and shown in Malawi time.
    'timezone_display' => 'Africa/Blantyre',

    'database' => [
        'host' => Env::get('DB_HOST', '127.0.0.1'),
        'port' => (int) Env::get('DB_PORT', '3306'),
        'name' => Env::get('DB_NAME', 'moyocare_db'),
        'user' => Env::get('DB_USER', 'root'),
        'pass' => Env::get('DB_PASS', ''),
    ],

    'mail' => ['driver' => Env::get('MAIL_DRIVER', 'log')],

    'security' => [
        'session_idle_minutes'  => 30,
        'login_max_failures'    => 5,   // failures per identifier + IP ...
        'login_window_minutes'  => 15,  // ... within this window
        'reset_token_minutes'   => 60,
        'password_min_length'   => 10,
    ],

    'consent_version' => '1.0',
];
