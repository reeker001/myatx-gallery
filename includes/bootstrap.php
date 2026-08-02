<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

$config = require dirname(__DIR__) . '/config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = new mysqli(
        $config['db']['host'],
        $config['db']['user'],
        $config['db']['pass'],
        $config['db']['name'],
        $config['db']['port']
    );
    $db->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    $db = null;
}

require_once __DIR__ . '/functions.php';
refresh_account_state();
load_plugins(dirname(__DIR__) . '/plugins');
