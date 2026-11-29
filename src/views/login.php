<?php
declare(strict_types=1);

if (!defined('DIKOSTAN')) {
    http_response_code(403);
    exit;
}

$jsonMentah = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<?php if (!$auth): ?>
    <div class="mx-auto mt-4 max-w-[360px] rounded-2xl border border-[#E2E8F0] bg-[#FFFFFF] p-6 shadow-sm">
        <div class="mb-5">
            <p class="text-[18px] font-semibold tracking-tight text-[#0F172A]">Login Admin</p>
            <p class="mt-1 text-[12px] leading-relaxed text-[#64748B]">Masuk untuk mengubah jadwal Mess Putra.</p>
        </div>
        <?php if ($notifikasi['jenis'] === 'gagal'): ?>
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-3 py-2.5 text-[12px] text-red-700">
                <?= e($notifikasi['pesan']) ?>
            </div>
        <?php endif; ?>
        <form method="post" action="/login" class="space-y-3">
            <label class="block">
                <span class="mb-1 block text-[12px] font-medium text-[#0F172A]">Username</span>
                <input type="text" name="username" autocomplete="username" required
                       class="w-full rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2.5 text-[13px] text-[#0F172A] outline-none transition focus:border-[#0F172A] focus:bg-[#FFFFFF]"
                       placeholder="Masukkan username">
            </label>
            <label class="block">
                <span class="mb-1 block text-[12px] font-medium text-[#0F172A]">Password</span>
                <input type="password" name="password" autocomplete="current-password" required
                       class="w-full rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2.5 text-[13px] text-[#0F172A] outline-none transition focus:border-[#0F172A] focus:bg-[#FFFFFF]"
                       placeholder="Masukkan password">
            </label>
            <button type="submit" class="w-full rounded-xl bg-[#0F172A] px-4 py-2.5 text-[13px] font-medium text-white transition hover:bg-[#1E293B]">
                Masuk
            </button>
        </form>
    </div>
<?php else: ?>
    <div class="space-y-4 pb-6">
        <div class="flex items-start justify-between gap-3 rounded-2xl border border-[#E2E8F0] bg-[#FFFFFF] p-4">
            <div>
                <p class="text-[16px] font-semibold text-[#0F172A]">Dashboard Admin</p>
                <p class="mt-0.5 text-[12px] text-[#64748B]">Edit isi <span class="font-medium text-[#0F172A]">jadwal.json</span> langsung dari sini.</p>
            </div>
            <form method="post" action="/login">
                <button type="submit" name="keluar" value="1" class="inline-flex items-center gap-1.5 rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 text-[12px] font-medium text-[#64748B] hover:text-[#0F172A]">
                    <?= ikon('keluar', 'h-4 w-4') ?>
                    <span>Logout</span>
                </button>
            </form>
        </div>

        <?php if ($notifikasi['jenis'] !== ''): ?>
            <div class="rounded-xl border px-3 py-2.5 text-[12px] <?= $notifikasi['jenis'] === 'berhasil' ? 'border-emerald-200 bg-[#ECFDF5] text-[#059669]' : 'border-red-200 bg-red-50 text-red-700' ?>">
                <?= e($notifikasi['pesan']) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="/login" class="rounded-2xl border border-[#E2E8F0] bg-[#FFFFFF] p-4">
            <div class="mb-3 flex items-center justify-between gap-2">
                <div>
                    <p class="text-[13px] font-semibold text-[#0F172A]">Editor jadwal.json</p>
                    <p class="mt-0.5 text-[11px] text-[#64748B]">Pastikan format JSON valid sebelum menyimpan.</p>
                </div>
            </div>
            <textarea name="json_mentah" rows="24" spellcheck="false"
                      class="w-full rounded-xl border border-[#E2E8F0] bg-[#0F172A] p-3 font-mono text-[11px] leading-relaxed text-[#E2E8F0] outline-none focus:border-[#64748B]"><?= e($jsonMentah) ?></textarea>
            <div class="mt-3 flex items-center justify-between gap-3">
                <p class="text-[11px] text-[#64748B]">Perubahan langsung tersimpan ke file.</p>
                <button type="submit" name="simpan_json" value="1" class="inline-flex items-center gap-2 rounded-xl bg-[#0F172A] px-4 py-2.5 text-[12px] font-medium text-white transition hover:bg-[#1E293B]">
                    <?= ikon('simpan', 'h-4 w-4') ?>
                    <span>Simpan</span>
                </button>
            </div>
        </form>
    </div>
<?php endif; ?>
