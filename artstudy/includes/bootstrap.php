<?php
declare(strict_types=1);

$GLOBALS['config'] = require __DIR__ . '/../config/config.php';
date_default_timezone_set($GLOBALS['config']['timezone']);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/layout.php';
