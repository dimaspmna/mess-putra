<?php
declare(strict_types=1);

if (!defined('DIKOSTAN')) {
    http_response_code(403);
    exit;
}

$halamanApp = in_array($page, ['home', 'sholat', 'piket', 'masak'], true);
$halamanNav = in_array($page, ['home', 'sholat', 'piket', 'masak', 'rules'], true);
$payload = $halamanApp ? data_halaman($page, jadwal_data()) : null;
$tanggalTampil = $payload['tanggalIndonesia'] ?? tanggal_indonesia(new DateTimeImmutable('now'));

$menu = [
    ['kunci' => 'home',   'label' => 'Semua',  'url' => '/',       'ikon' => 'semua'],
    ['kunci' => 'piket',  'label' => 'Piket',  'url' => '/piket',  'ikon' => 'piket'],
    ['kunci' => 'sholat', 'label' => 'Sholat', 'url' => '/sholat', 'ikon' => 'sholat'],
    ['kunci' => 'masak',  'label' => 'Masak',  'url' => '/masak',  'ikon' => 'masak'],
    ['kunci' => 'rules',  'label' => 'Rules',  'url' => '/rules',  'ikon' => 'rules'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ffffff">
    <meta name="description" content="Jadwal Mess Putra 2026/2027 - Preview Only">
    <title>Jadwal Mess Putra 2026/2027 - Preview Only</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Poppins', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
                    colors: { accent: '#ff5900' }
                }
            }
        };
    </script>
    <link rel="stylesheet" href="/assets/app.css?v=<?= filemtime(__DIR__ . '/../../assets/app.css') ?: '1' ?>">
</head>
<body class="min-h-screen bg-[#eef1f6] text-[#0f172a] antialiased">
    <main class="app-shell mx-auto min-h-screen w-full max-w-[440px] pb-24 shadow-[0_0_60px_-30px_rgba(15,23,42,.35)]">
        <header class="relative overflow-hidden rounded-b-[26px] bg-gradient-to-br from-[#ff7a2f] via-[#ff5900] to-[#ea4a00] px-4 py-4 text-white shadow-[0_12px_30px_-18px_rgba(255,89,0,.9)]">
            <div class="pointer-events-none absolute -right-12 -top-16 h-40 w-40 rounded-full border border-white/15"></div>
            <div class="pointer-events-none absolute right-8 -top-16 h-28 w-28 rounded-full bg-white/10 blur-xl"></div>
            <div class="relative flex items-center justify-between gap-3">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-white/80">Jadwal Harian</p>
                    <p class="mt-0.5 text-[17px] font-semibold leading-tight text-white">Mess Putra</p>
                </div>
                <p id="jam-live" class="rounded-xl bg-white/15 px-2.5 py-1.5 text-[18px] font-bold leading-none tabular-nums text-white backdrop-blur-sm">--:--:--</p>
            </div>
            <p class="relative mt-2 inline-flex items-center gap-1.5 text-[11px] text-white/90">
                <?= ikon('kalender', 'h-3.5 w-3.5') ?>
                <?= e($tanggalTampil) ?>
            </p>
        </header>

        <section class="px-4 pt-4">
            <?php if ($halamanApp): ?>
                <div id="app"></div>
            <?php elseif ($page === 'rules'): ?>
                <?php require __DIR__ . '/rules.php'; ?>
            <?php elseif ($page === 'login'): ?>
                <?php require __DIR__ . '/login.php'; ?>
            <?php else: ?>
                <?php require __DIR__ . '/notfound.php'; ?>
            <?php endif; ?>
        </section>

        <?php if (in_array($page, ['home', 'sholat'], true)): ?>
            <p class="px-4 pt-5 text-center text-[11px] text-[#64748B]">
                Panjalu, Ciamis ·
                <?= in_array($payload['sumberSholat'], ['api', 'api-harian'], true) ? 'Jadwal sholat Kemenag' : 'Jam sholat cadangan' ?>
            </p>
        <?php endif; ?>
    </main>

    <?php if ($halamanNav): ?>
    <nav class="fixed bottom-0 left-1/2 z-30 w-full max-w-[440px] -translate-x-1/2 border-t border-[#e8edf3] bg-white/90 shadow-[0_-10px_30px_-24px_rgba(15,23,42,.6)] backdrop-blur-md">
        <div class="grid grid-cols-5 px-1.5 pb-1 pt-1.5">
            <?php foreach ($menu as $item): ?>
                <?php $aktif = $page === $item['kunci']; ?>
                <a href="<?= e($item['url']) ?>"
                   class="flex flex-col items-center gap-0.5 rounded-xl px-1 py-1.5 transition <?= $aktif ? 'bg-[#fff1e8] text-[#ff5900]' : 'text-[#64748b] hover:bg-[#f8fafc] hover:text-[#0f172a]' ?>">
                    <?= ikon($item['ikon'], 'h-[19px] w-[19px]') ?>
                    <span class="text-[10px] font-medium"><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>
    <?php endif; ?>

    <?php if ($halamanApp): ?>
        <script>window.MESS_PUTRA = <?= json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
    <?php endif; ?>
    <script src="/assets/app.js?v=<?= filemtime(__DIR__ . '/../../assets/app.js') ?: '1' ?>" defer></script>
</body>
</html>
