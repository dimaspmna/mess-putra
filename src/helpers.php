<?php
declare(strict_types=1);

if (!defined('DIKOSTAN')) {
    http_response_code(403);
    exit;
}

const HARI_INDONESIA = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
const BULAN_INDONESIA = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function e(mixed $nilai): string
{
    return htmlspecialchars((string)$nilai, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function bersih(mixed $nilai): string
{
    return trim(strip_tags((string)$nilai));
}

function daftar_nama(mixed $nilai): array
{
    $hasil = [];
    foreach (explode(',', (string)$nilai) as $nama) {
        $nama = bersih($nama);
        if ($nama !== '') {
            $hasil[] = $nama;
        }
    }
    return $hasil;
}

function jam_valid(mixed $nilai, string $awal): string
{
    $nilai = (string)$nilai;
    return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $nilai) ? $nilai : $awal;
}

function menit_dari_jam(string $jam): int
{
    [$j, $m] = array_pad(explode(':', $jam), 2, '0');
    return ((int)$j * 60) + (int)$m;
}

function jadwal_data(): array
{
    static $data = null;
    if ($data === null) {
        $berkas = dirname(__DIR__) . '/jadwal.json';
        $mentah = @file_get_contents($berkas);
        $data = $mentah !== false ? json_decode($mentah, true) : null;
        if (!is_array($data)) {
            $data = [];
        }
    }
    return $data;
}

function simpan_jadwal_data(array $data): bool
{
    $json = json_encode(
        $data,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
    return @file_put_contents(dirname(__DIR__) . '/jadwal.json', $json . "\n", LOCK_EX) !== false;
}

function nama_hari(int $nomor): string
{
    return HARI_INDONESIA[max(1, min(7, $nomor))];
}

function tanggal_indonesia(DateTimeImmutable $tanggal): string
{
    return nama_hari((int)$tanggal->format('N')) . ', ' . $tanggal->format('j')
        . ' ' . BULAN_INDONESIA[(int)$tanggal->format('n')] . ' ' . $tanggal->format('Y');
}

function tanggal_kunci(DateTimeImmutable $tanggal): string
{
    return $tanggal->format('Y-m-d');
}

function awal_pekan(DateTimeImmutable $tanggal): DateTimeImmutable
{
    return $tanggal->modify('monday this week');
}

/**
 * Ikon flat stroke minimalis bergaya Lucide (inline SVG, tanpa emoji).
 */
function ikon(string $nama, string $kelas = 'h-5 w-5'): string
{
    $jalur = [
        'semua' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9 21v-6h6v6"/>',
        'piket' => '<path d="M12 3v2"/><path d="M7 5h10"/><rect x="5" y="5" width="14" height="16" rx="2"/><path d="M9 10l2 2 4-4"/>',
        'sholat' => '<path d="M3 21h18"/><path d="M7 21v-9h10v9"/><path d="M8 12c0-2.8 1.8-5 4-5s4 2.2 4 5"/><path d="M12 7V5M11 5h2"/><path d="M10 21v-4a2 2 0 0 1 4 0v4"/><path d="M4 21V10h2v11M5 10V7M4.3 7h1.4"/><path d="M18 21V10h2v11M19 10V7M18.3 7h1.4"/>',
        'kilau' => '<path d="m12 3 1.6 4.4L18 9l-4.4 1.6L12 15l-1.6-4.4L6 9l4.4-1.6L12 3Z"/><path d="m18 15 .8 2.2L21 18l-2.2.8L18 21l-.8-2.2L15 18l2.2-.8L18 15Z"/>',
        'kamar' => '<path d="M3 18v-6h18v6"/><path d="M3 12V7h8v5M11 12V7h10v5"/><path d="M3 18v2M21 18v2"/>',
        'piring' => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3.5"/>',
        'wadah' => '<rect x="4" y="8" width="16" height="11" rx="2"/><path d="M4 12h16"/><path d="M9 8V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/>',
        'shower' => '<path d="M6 4h8a4 4 0 0 1 4 4v2"/><path d="M4 10h16"/><path d="M7 13v2M11 13v3M15 13v2"/>',
        'sampah' => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="m6 7 1 13h10l1-13"/><path d="M10 11v5M14 11v5"/>',
        'tetesan' => '<path d="M12 3s6 6.5 6 10.5a6 6 0 0 1-12 0C6 9.5 12 3 12 3Z"/>',
        'chat' => '<path d="M4 5h16v11H9l-5 4V5Z"/>',
        'mesin_cuci' => '<rect x="4" y="3" width="16" height="18" rx="2"/><circle cx="12" cy="13" r="4"/><path d="M8 6h.01M11 6h.01"/>',
        'masak' => '<path d="M3 11h18"/><path d="M5 11v5a4 4 0 0 0 4 4h6a4 4 0 0 0 4-4v-5"/><path d="M8 8V6"/><path d="M12 8V5"/><path d="M16 8V6"/>',
        'rules' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M9 13h6"/><path d="M9 17h6"/>',
        'jam' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'kalender' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/>',
        'orang' => '<circle cx="12" cy="8" r="3.5"/><path d="M4 20a8 8 0 0 1 16 0"/>',
        'keluar' => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/>',
        'simpan' => '<path d="M5 4h11l3 3v13H5z"/><path d="M8 4v5h8V4"/><path d="M8 20v-5h8v5"/>',
        'kunci' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'peringatan' => '<path d="M12 3 2 20h20L12 3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
        'centang' => '<path d="M20 6 9 17l-5-5"/>',
    ];

    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" '
        . 'stroke-linecap="round" stroke-linejoin="round" class="' . e($kelas) . '" aria-hidden="true">'
        . ($jalur[$nama] ?? $jalur['info']) . '</svg>';
}
