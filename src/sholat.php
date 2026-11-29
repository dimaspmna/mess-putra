<?php
declare(strict_types=1);

if (!defined('DIKOSTAN')) {
    http_response_code(403);
    exit;
}

/**
 * Layanan jadwal sholat Kemenag via MyQuran dengan cache JSON lokal.
 * API utama: https://api.myquran.com/v2/sholat/jadwal/{id}/{tahun}/{bulan}/{tanggal}
 * Cache ditulis per bulan agar refresh berikutnya cepat.
 */

function berkas_cache_sholat(): string
{
    return dirname(__DIR__) . '/cache_sholat.json';
}

function baca_cache_sholat(): array
{
    $mentah = @file_get_contents(berkas_cache_sholat());
    if ($mentah === false) {
        return [];
    }
    $cache = json_decode($mentah, true);
    return is_array($cache) ? $cache : [];
}

function tulis_cache_sholat(array $cache): bool
{
    $json = json_encode($cache, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    return @file_put_contents(berkas_cache_sholat(), $json . "\n", LOCK_EX) !== false;
}

function jam_fallback_sholat(array $data): array
{
    $awal = $data['fallback_jam_sholat'] ?? [];
    return [
        'subuh'   => jam_valid($awal['subuh'] ?? null, '04:29'),
        'dzuhur'  => jam_valid($awal['dzuhur'] ?? null, '11:47'),
        'ashar'   => jam_valid($awal['ashar'] ?? null, '15:09'),
        'maghrib' => jam_valid($awal['maghrib'] ?? null, '17:47'),
        'isya'    => jam_valid($awal['isya'] ?? null, '19:01'),
    ];
}

function fallback_bulanan_sholat(int $tahun, int $bulan, array $data): array
{
    $jam = jam_fallback_sholat($data);
    $awal = DateTimeImmutable::createFromFormat('!Y-n-j', $tahun . '-' . $bulan . '-1');
    $awal = $awal ?: new DateTimeImmutable(sprintf('%04d-%02d-01', $tahun, $bulan));
    $jumlah = (int)$awal->format('t');
    $hasil = [];
    for ($hari = 1; $hari <= $jumlah; $hari++) {
        $hasil[sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari)] = $jam;
    }
    return $hasil;
}

function ambil_api_sholat(string $url): ?array
{
    $konteks = stream_context_create([
        'http' => [
            'timeout' => 6,
            'header'  => "User-Agent: MessPutra/1.0\r\nAccept: application/json\r\n",
        ],
    ]);
    $mentah = @file_get_contents($url, false, $konteks);
    if ($mentah === false) {
        return null;
    }
    $hasil = json_decode($mentah, true);
    return is_array($hasil) ? $hasil : null;
}

function normalisasi_api_sholat(array $payload, array $data): ?array
{
    if (empty($payload['status']) || empty($payload['data']['jadwal'])) {
        return null;
    }
    $baris = $payload['data']['jadwal'];
    if (isset($baris['date'])) {
        $baris = [$baris];
    }
    if (!is_array($baris)) {
        return null;
    }

    $kunci = ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'];
    $fallback = jam_fallback_sholat($data);
    $jadwal = [];
    foreach ($baris as $item) {
        if (!is_array($item) || empty($item['date'])) {
            continue;
        }
        $tanggal = (string)$item['date'];
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            continue;
        }
        $waktu = [];
        foreach ($kunci as $sholat) {
            $waktu[$sholat] = jam_valid($item[$sholat] ?? null, $fallback[$sholat]);
        }
        $jadwal[$tanggal] = $waktu;
    }
    if (!$jadwal) {
        return null;
    }

    $lokasi = (string)($payload['data']['lokasi'] ?? ($data['wilayah_sholat']['nama'] ?? 'Kemenag'));
    return ['lokasi' => $lokasi, 'jadwal' => $jadwal];
}

function ambil_bulan_sholat(int $tahun, int $bulan, array $data): array
{
    $kunci = sprintf('%04d-%02d', $tahun, $bulan);
    $cache = baca_cache_sholat();
    if (isset($cache[$kunci]['jadwal']) && is_array($cache[$kunci]['jadwal'])) {
        return $cache[$kunci];
    }

    $id = rawurlencode((string)($data['wilayah_sholat']['id'] ?? '1207'));
    $namaLokasi = (string)($data['wilayah_sholat']['nama'] ?? 'Kabupaten Ciamis');
    $jadwal = fallback_bulanan_sholat($tahun, $bulan, $data);
    $sumber = 'fallback';

    // Coba endpoint bulanan terlebih dahulu.
    $urlBulan = "https://api.myquran.com/v2/sholat/jadwal/{$id}/{$tahun}/{$bulan}";
    $api = normalisasi_api_sholat(ambil_api_sholat($urlBulan) ?? [], $data);
    if ($api !== null) {
        $jadwal = $api['jadwal'];
        $namaLokasi = $api['lokasi'];
        $sumber = 'api';
    } else {
        // Fallback ke endpoint harian sesuai format spesifikasi.
        $hariIni = (int)(new DateTimeImmutable())->format('j');
        $urlHari = "https://api.myquran.com/v2/sholat/jadwal/{$id}/{$tahun}/{$bulan}/{$hariIni}";
        $apiHarian = normalisasi_api_sholat(ambil_api_sholat($urlHari) ?? [], $data);
        if ($apiHarian !== null) {
            $jadwal = array_merge($jadwal, $apiHarian['jadwal']);
            $namaLokasi = $apiHarian['lokasi'];
            $sumber = 'api-harian';
        }
    }

    $hasil = [
        'lokasi'  => $namaLokasi,
        'sumber'  => $sumber,
        'diambil' => date('Y-m-d H:i:s'),
        'jadwal'  => $jadwal,
    ];
    $cache[$kunci] = $hasil;
    tulis_cache_sholat($cache);

    return $hasil;
}

function jam_sholat_tanggal(string $kunciTanggal, array $data): array
{
    $bagian = explode('-', $kunciTanggal);
    $tahun = (int)($bagian[0] ?? date('Y'));
    $bulan = (int)($bagian[1] ?? date('n'));
    $bulanData = ambil_bulan_sholat($tahun, $bulan, $data);
    return $bulanData['jadwal'][$kunciTanggal] ?? jam_fallback_sholat($data);
}
