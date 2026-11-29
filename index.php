<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');
define('DIKOSTAN', true);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = '/' . trim((string)$path, '/');

// Blokir akses langsung ke file internal, termasuk di PHP built-in server.
if (preg_match('#^/(src/|jadwal\.json$|cache_sholat\.json$)#', $path)) {
    http_response_code(404);
    exit;
}
if ($path === '/index.php') {
    header('Location: /', true, 301);
    exit;
}

// Pada PHP built-in server, biarkan file aset statis disajikan langsung.
if (PHP_SAPI === 'cli-server' && $path !== '/' && is_file(__DIR__ . $path)) {
    return false;
}

require __DIR__ . '/src/bootstrap.php';

$rute = [
    '/'       => ['home',   'Semua'],
    '/piket'  => ['piket',  'Piket'],
    '/sholat' => ['sholat', 'Sholat'],
    '/masak'  => ['masak',  'Masak'],
    '/rules'  => ['rules',  'Rules'],
    '/login'  => ['login',  'Login Admin'],
    '/admin'  => ['admin',  'Admin'],
];

if (isset($rute[$path])) {
    [$page, $judul] = $rute[$path];
} else {
    http_response_code(404);
    $page  = 'notfound';
    $judul = 'Halaman Tidak Ditemukan';
}

// /admin hanya untuk admin terautentikasi.
if ($page === 'admin') {
    if (empty($_SESSION['mess_auth'])) {
        header('Location: /login', true, 302);
        exit;
    }
    $page = 'login';
}

if ($page === 'login') {
    require __DIR__ . '/src/auth.php';
}

require __DIR__ . '/src/views/layout.php';
