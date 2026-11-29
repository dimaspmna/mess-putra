<?php
declare(strict_types=1);

if (!defined('DIKOSTAN')) {
    http_response_code(403);
    exit;
}

$data = jadwal_data();
$admin = $data['pengaturan']['admin'] ?? ['username' => 'admin', 'password_hash' => ''];
$notifikasi = ['jenis' => '', 'pesan' => ''];

if (isset($_POST['keluar'])) {
    unset($_SESSION['mess_auth']);
    header('Location: /login');
    exit;
}

if (isset($_POST['username'], $_POST['password']) && empty($_SESSION['mess_auth'])) {
    $username = (string)$_POST['username'];
    $password = (string)$_POST['password'];
    $usernameOk = hash_equals((string)($admin['username'] ?? 'admin'), $username);
    $passwordOk = password_verify($password, (string)($admin['password_hash'] ?? ''));
    if ($usernameOk && $passwordOk) {
        $_SESSION['mess_auth'] = true;
        header('Location: /login');
        exit;
    }
    $notifikasi = ['jenis' => 'gagal', 'pesan' => 'Username atau password salah.'];
}

$auth = !empty($_SESSION['mess_auth']);

if ($auth && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_json'])) {
    try {
        $mentah = json_decode((string)($_POST['json_mentah'] ?? ''), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($mentah) || !isset($mentah['jadwal'], $mentah['pengaturan'])) {
            throw new RuntimeException('Struktur JSON tidak lengkap.');
        }
        $wilayahLama = (string)($data['wilayah_sholat']['id'] ?? '');
        $wilayahBaru = (string)($mentah['wilayah_sholat']['id'] ?? '');
        if (simpan_jadwal_data($mentah)) {
            $data = $mentah;
            $admin = $data['pengaturan']['admin'] ?? $admin;
            if ($wilayahLama !== $wilayahBaru) {
                @file_put_contents(berkas_cache_sholat(), "{}\n", LOCK_EX);
            }
            $notifikasi = ['jenis' => 'berhasil', 'pesan' => 'Jadwal berhasil disimpan.'];
        } else {
            $notifikasi = ['jenis' => 'gagal', 'pesan' => 'Gagal menulis jadwal.json. Periksa izin file.'];
        }
    } catch (Throwable $ex) {
        $notifikasi = ['jenis' => 'gagal', 'pesan' => 'JSON tidak valid: ' . $ex->getMessage()];
    }
}
