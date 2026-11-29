<?php
declare(strict_types=1);

if (!defined('DIKOSTAN')) {
    http_response_code(403);
    exit;
}

$rulesFile = dirname(__DIR__, 2) . '/rules.md';
$rulesText = is_file($rulesFile) ? (string)file_get_contents($rulesFile) : 'Rules tidak ditemukan.';
$lines = preg_split('/\r\n|\r|\n/', $rulesText);
?>
<div class="space-y-4 pb-4">
    <div>
        <h1 class="text-[20px] font-semibold tracking-tight text-[#0F172A]">Rules</h1>
        <p class="mt-0.5 text-[12px] text-[#64748B]">Tata tertib dan kebersihan Mess Putra</p>
    </div>

    <div class="rounded-xl border border-[#e2e8f0] bg-[#ffffff] p-4">
        <div class="space-y-2 text-[13px] leading-relaxed text-[#334155]">
            <?php foreach ($lines as $line): ?>
                <?php
                $t = trim($line);
                if ($t === '') {
                    echo '<div class="h-1"></div>';
                    continue;
                }
                $isHeading = preg_match('/^\d+\.\s+/', $t) || $t === 'TATA TERTIB & KEBERSIHAN MESS PUTRA';
                $isSub = preg_match('/^(Waktu Pelaksanaan:|Area Tanggung Jawab Piket \(Area Bersama\):|Tanggung Jawab Kamar Pribadi:|Contoh format chat di grup:|List Mesin Cuci Hari Ini:)/', $t);
                $isList = str_starts_with($t, '- ');
                $isSession = preg_match('/^Sesi \d+/', $t);
                ?>
                <?php if ($isHeading): ?>
                    <p class="pt-2 text-[14px] font-semibold text-[#0f172a]"><?= e($t) ?></p>
                <?php elseif ($isSub): ?>
                    <p class="font-medium text-[#0f172a]"><?= e($t) ?></p>
                <?php elseif ($isList): ?>
                    <div class="flex gap-2 pl-1">
                        <span class="mt-[7px] h-1.5 w-1.5 shrink-0 rounded-full bg-[#ff5900]"></span>
                        <p><?= e(mb_substr($t, 2)) ?></p>
                    </div>
                <?php elseif ($isSession): ?>
                    <p class="pl-3 font-medium text-[#475569]"><?= e($t) ?></p>
                <?php else: ?>
                    <p><?= e($t) ?></p>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</div>
