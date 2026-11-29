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
        'sholat' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/><path d="M16 5h.01M19 8h.01"/>',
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
