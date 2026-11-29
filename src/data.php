<?php
declare(strict_types=1);

if (!defined('DIKOSTAN')) {
    http_response_code(403);
    exit;
}

/**
 * Menyiapkan payload JSON untuk halaman yang dirender klien.
 */
function data_halaman(string $page, array $data): array
{
    $hariIni = new DateTimeImmutable('now');
    $senin = awal_pekan($hariIni);

    $minggu = [];
    $tanggalDiperlukan = [];
    for ($i = 0; $i < 7; $i++) {
        $hari = $senin->modify('+' . $i . ' days');
        $kunci = tanggal_kunci($hari);
        $minggu[] = ['hari' => nama_hari((int)$hari->format('N')), 'tanggal' => $kunci];
        $tanggalDiperlukan[$kunci] = true;
    }

    $sholat = [];
    foreach (array_keys($tanggalDiperlukan) as $kunci) {
        $sholat[$kunci] = jam_sholat_tanggal($kunci, $data);
    }

    $bulanSekarang = ambil_bulan_sholat((int)$hariIni->format('Y'), (int)$hariIni->format('n'), $data);
    $lokasi = $bulanSekarang['lokasi'] ?? ($data['wilayah_sholat']['nama'] ?? 'Kemenag');
    $sumber = $bulanSekarang['sumber'] ?? 'fallback';

    return [
        'page' => $page,
        'hariIni' => nama_hari((int)$hariIni->format('N')),
        'tanggalHariIni' => tanggal_kunci($hariIni),
        'tanggalIndonesia' => tanggal_indonesia($hariIni),
        'minggu' => $minggu,
        'sholat' => $sholat,
        'lokasiSholat' => $lokasi,
        'sumberSholat' => $sumber,
        'data' => $data,
    ];
}
