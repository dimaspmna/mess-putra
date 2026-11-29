<?php
declare(strict_types=1);

if (!defined('DIKOSTAN')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/sholat.php';
require_once __DIR__ . '/data.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
