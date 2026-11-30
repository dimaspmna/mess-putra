<?php
declare(strict_types=1);

if (!defined('DIKOSTAN')) {
    http_response_code(403);
    exit;
}

$rulesFile = dirname(__DIR__, 2) . '/rules.md';
$rulesText = is_file($rulesFile) ? (string)file_get_contents($rulesFile) : 'Rules tidak ditemukan.';
$lines = preg_split('/\r\n|\r|\n/', $rulesText) ?: [];

function format_inline(string $teks): string
{
    $aman = e($teks);
    $aman = preg_replace('/\*\*(.+?)\*\*/s', '<span class="font-semibold text-[#0f172a]">$1</span>', $aman) ?? $aman;
    return preg_replace('/\*(.+?)\*/s', '<span class="italic">$1</span>', $aman) ?? $aman;
}

function ikon_poin(string $teks): string
{
    $peta = [
        '/Area Bersama/i' => 'kilau',
        '/Kamar Pribadi/i' => 'kamar',
        '/Cuci Langsung/i' => 'piring',
        '/Bersihkan Area/i' => 'kilau',
        '/Makanan & Alat/i' => 'wadah',
        '/Tanpa Barang Tertinggal/i' => 'shower',
        '/Bebas Sampah/i' => 'sampah',
        '/Bersih & Hemat/i' => 'tetesan',
        '/Wajib Claim/i' => 'chat',
        '/Disiplin & Cek Saku/i' => 'centang',
    ];
    foreach ($peta as $pola => $nama) {
        if (preg_match($pola, $teks)) {
            return $nama;
        }
    }
    return 'info';
}

function ikon_bagian(string $teks): string
{
    if (str_contains($teks, 'Piket')) return 'piket';
    if (str_contains($teks, 'Dapur')) return 'masak';
    if (str_contains($teks, 'Kamar Mandi')) return 'shower';
    if (str_contains($teks, 'Mesin Cuci')) return 'mesin_cuci';
    return 'info';
}

$warnaBagian = [
    1 => 'bg-[#fff0e4] text-[#ea580c] ring-[#fbdcc1]',
    2 => 'bg-[#e7f7f1] text-[#0f9d76] ring-[#d3eee4]',
    3 => 'bg-[#e8f0ff] text-[#2563eb] ring-[#bfdbfe]',
    4 => 'bg-[#ede9fe] text-[#6d28d9] ring-[#ddd6fe]',
];
?>
<div class="space-y-4 pb-4">
    <div>
        <div class="mb-1.5 h-1 w-9 rounded-full bg-gradient-to-r from-[#ff8a3d] to-[#ff5900]"></div>
        <h1 class="text-[20px] font-semibold tracking-tight text-[#0F172A]">Rules</h1>
        <p class="mt-0.5 text-[12px] text-[#64748B]">Tata tertib dan kebersihan bersama</p>
    </div>

    <div class="rounded-2xl border border-[#e8edf3] bg-white p-4 card-shadow">
        <div class="space-y-2.5 text-[12px] leading-relaxed text-[#475569]">
            <?php
            $i = 0;
            $total = count($lines);
            while ($i < $total):
                $baris = trim($lines[$i]);

                if ($baris === '') {
                    $i++;
                    continue;
                }

                if ($baris === '---'): ?>
                    <div class="h-px bg-gradient-to-r from-[#ffdcc8] via-[#e8edf3] to-transparent"></div>
                    <?php
                    $i++;
                    continue;
                endif;

                if (str_starts_with($baris, '### ')): ?>
                    <p class="pt-1 text-[14px] font-bold tracking-tight text-[#0f172a]"><?= e(substr($baris, 4)) ?></p>
                    <?php
                    $i++;
                    continue;
                endif;

                if (preg_match('/^\*\*(\d+)\.\s*(.+?)\*\*$/u', $baris, $cocok)):
                    $nomor = (int)$cocok[1];
                    $warna = $warnaBagian[$nomor] ?? $warnaBagian[1];
                    ?>
                    <div class="flex items-center gap-2.5 pt-2">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl ring-1 <?= $warna ?>">
                            <?= ikon(ikon_bagian($cocok[2]), 'h-4 w-4') ?>
                        </span>
                        <p class="text-[13px] font-semibold text-[#0f172a]"><?= e($nomor . '. ' . $cocok[2]) ?></p>
                    </div>
                    <?php
                    $i++;
                    continue;
                endif;

                if (str_starts_with($baris, '> ')):
                    $kutipan = [];
                    while ($i < $total && str_starts_with(trim($lines[$i]), '> ')) {
                        $kutipan[] = format_inline(substr(trim($lines[$i]), 2));
                        $i++;
                    }
                    ?>
                    <div class="flex gap-2.5 rounded-xl border border-[#fbdcc1] bg-[#fffaf5] px-3 py-2.5">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-[#fff0e4] text-[#c2410c]"><?= ikon('chat', 'h-3.5 w-3.5') ?></span>
                        <div class="min-w-0 space-y-0.5 text-[11px] leading-relaxed text-[#9a3412]">
                            <?= implode('<br>', $kutipan) ?>
                        </div>
                    </div>
                    <?php
                    continue;
                endif;

                if (str_starts_with($baris, '* ')):
                    ?>
                    <div class="flex gap-2.5 rounded-xl border border-[#eef1f6] bg-[#fbfcfe] px-3 py-2.5">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-[#eef2f7] text-[#64748b]"><?= ikon(ikon_poin($baris), 'h-3.5 w-3.5') ?></span>
                        <p><?= format_inline(substr($baris, 2)) ?></p>
                    </div>
                    <?php
                    $i++;
                    continue;
                endif;
                ?>
                <p class="text-[11px] leading-relaxed text-[#64748b]"><?= format_inline($baris) ?></p>
                <?php
                $i++;
            endwhile;
            ?>
        </div>
    </div>
</div>
