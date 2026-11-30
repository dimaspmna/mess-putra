const HAL = window.MESS_PUTRA || {
    page: '', hariIni: '', tanggalHariIni: '', minggu: [], sholat: {}, data: {}
};
const DATA = HAL.data || {};
const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
const SHOLAT = [
    { kunci: 'subuh', label: 'Subuh', dataKunci: 'Subuh' },
    { kunci: 'dzuhur', label: 'Dzuhur', dataKunci: 'Dzuhur' },
    { kunci: 'ashar', label: 'Ashar', dataKunci: 'Ashar' },
    { kunci: 'maghrib', label: 'Maghrib', dataKunci: 'Magrib' },
    { kunci: 'isya', label: 'Isya', dataKunci: 'Isya' }
];

const IKON = {
    sholat: '<path d="M3 21h18"/><path d="M7 21v-9h10v9"/><path d="M8 12c0-2.8 1.8-5 4-5s4 2.2 4 5"/><path d="M12 7V5M11 5h2"/><path d="M10 21v-4a2 2 0 0 1 4 0v4"/><path d="M4 21V10h2v11M5 10V7M4.3 7h1.4"/><path d="M18 21V10h2v11M19 10V7M18.3 7h1.4"/>',
    piket: '<path d="M12 3v2"/><path d="M7 5h10"/><rect x="5" y="5" width="14" height="16" rx="2"/><path d="m9 11 2 2 4-4"/>',
    masak: '<path d="M3 11h18"/><path d="M5 11v5a4 4 0 0 0 4 4h6a4 4 0 0 0 4-4v-5"/><path d="M8 8V6M12 8V5M16 8V6"/>',
    jam: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    kalender: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/>'
};

// Warna kartu dan teks mengikuti status, bukan jenis jadwal.
const STATUS_TEMA = {
    belum_mulai: {
        ikon: 'bg-[#f1f5f9] text-[#64748b]',
        card: 'border-[#e2e8f0] bg-[#f8fafc]',
        judul: 'text-[#475569]',
        nilai: 'text-[#64748b]',
        pemisah: 'border-[#e8edf3]'
    },
    ongoing: {
        ikon: 'bg-[#dbeafe] text-[#1d4ed8]',
        card: 'border-[#bfdbfe] bg-[#f5f9ff]',
        judul: 'text-[#1e40af]',
        nilai: 'text-[#2563eb]',
        pemisah: 'border-[#dbeafe]'
    },
    akan_datang: {
        ikon: 'bg-[#ffedd5] text-[#c2410c]',
        card: 'border-[#fed7aa] bg-[#fffaf5]',
        judul: 'text-[#9a3412]',
        nilai: 'text-[#ea580c]',
        pemisah: 'border-[#ffedd5]'
    },
    passed: {
        ikon: 'bg-[#d1fae5] text-[#047857]',
        card: 'border-[#a7f3d0] bg-[#f6fefb]',
        judul: 'text-[#065f46]',
        nilai: 'text-[#059669]',
        pemisah: 'border-[#d1fae5]'
    }
};

function ikon(nama, kelas) {
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" '
        + 'stroke-linecap="round" stroke-linejoin="round" class="' + kelas + '" aria-hidden="true">'
        + (IKON[nama] || IKON.kalender) + '</svg>';
}

function tema(status) {
    return STATUS_TEMA[status] || STATUS_TEMA.belum_mulai;
}

function esc(nilai) {
    return String(nilai ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
}

function menitDari(jam) {
    const bagian = String(jam || '00:00').split(':');
    return (Number(bagian[0]) || 0) * 60 + (Number(bagian[1]) || 0);
}

function waktuWIB() {
    const format = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit',
        hour12: false, hourCycle: 'h23'
    });
    const bagian = {};
    format.formatToParts(new Date()).forEach(p => { if (p.type !== 'literal') bagian[p.type] = p.value; });
    return { jam: bagian.hour, menit: bagian.minute, detik: bagian.second };
}

function hitungMundur(menit) {
    if (menit <= 1) return 'Sebentar lagi';
    if (menit < 60) return menit + ' menit lagi';
    const jam = Math.floor(menit / 60);
    const sisa = menit % 60;
    return sisa ? jam + ' jam ' + sisa + ' menit lagi' : jam + ' jam lagi';
}

function tanggalDariHari(hari) {
    const item = (HAL.minggu || []).find(h => h.hari === hari);
    return item ? item.tanggal : HAL.tanggalHariIni;
}

function indeksHari(hari) {
    const i = HARI.indexOf(hari);
    return i === -1 ? 0 : i;
}

function hariBesok() {
    return HARI[(indeksHari(HAL.hariIni) + 1) % 7];
}

function statusHari(hari) {
    const a = indeksHari(hari);
    const b = indeksHari(HAL.hariIni);
    if (a < b) return 'past';
    if (a > b) return 'future';
    return 'today';
}

const state = {
    hari: HAL.hariIni || 'Senin',
    menit: 0,
    menitTerakhir: -1
};

const wadah = document.getElementById('app');

function menitKe(menit) {
    const n = Math.max(0, Math.round(menit));
    return String(Math.floor(n / 60) % 24).padStart(2, '0') + ':' + String(n % 60).padStart(2, '0');
}

function itemSholat(hari) {
    const tanggal = tanggalDariHari(hari);
    const waktu = (HAL.sholat || {})[tanggal] || {};
    const imamMap = (((DATA.jadwal || {}).imam) || {})[hari] || {};
    const adzanMap = (((DATA.jadwal || {}).adzan) || {})[hari] || {};
    const fallback = DATA.fallback_jam_sholat || {};

    return SHOLAT.map(s => {
        const mulai = waktu[s.kunci] || fallback[s.kunci] || '00:00';
        const menitMulai = menitDari(mulai);
        const menitAkhir = menitMulai + 30; // berlangsung: adzan sampai +30 menit
        return {
            id: 'sholat-' + s.kunci,
            tipe: 'sholat',
            judul: 'Sholat ' + s.label,
            mulai,
            akhir: menitKe(menitAkhir),
            menitMulai,
            menitAkhir,
            imam: imamMap[s.dataKunci] || '-',
            muadzin: adzanMap[s.dataKunci] || '-'
        };
    });
}

function itemPiket(hari) {
    const orang = ((((DATA.jadwal || {}).piket) || {})[hari]) || [];
    return [{
        id: 'piket',
        tipe: 'piket',
        judul: 'Piket Kebersihan',
        mulai: '05:00',
        akhir: '08:00',
        menitMulai: menitDari('05:00'),
        menitAkhir: menitDari('08:00'),
        orang: Array.isArray(orang) ? orang : []
    }];
}

function itemMasak(hari) {
    const masak = (((DATA.jadwal || {}).masak) || {})[hari] || {};
    const nasi = (((DATA.jadwal || {}).masak_nasi) || {})[hari] || [];
    const ketua = masak.ketua || '-';
    const anggota = Array.isArray(masak.anggota) ? masak.anggota : [];
    const kelompok = masak.kelompok ? 'Kelompok ' + masak.kelompok : 'Kelompok';

    const sesi = [
        { id: 'masak-1', judul: 'Masak Sesi 1', mulai: '05:00', akhir: '08:00' },
        { id: 'masak-2', judul: 'Masak Sesi 2', mulai: '16:00', akhir: '17:00' }
    ];

    return sesi.map(s => ({
        id: s.id,
        tipe: 'masak',
        judul: s.judul,
        sub: kelompok,
        mulai: s.mulai,
        akhir: s.akhir,
        menitMulai: menitDari(s.mulai),
        menitAkhir: menitDari(s.akhir),
        ketua,
        anggota,
        nasi: Array.isArray(nasi) ? nasi : []
    }));
}

function semuaItem(hari) {
    const gabung = [].concat(itemSholat(hari), itemPiket(hari), itemMasak(hari));
    return gabung.sort((a, b) => a.menitMulai - b.menitMulai || a.judul.localeCompare(b.judul));
}

function jadwalBerikutnyaGlobal() {
    const hariIniItems = semuaItem(HAL.hariIni);
    const berikutnyaHariIni = hariIniItems.find(item => state.menit < item.menitMulai);
    if (berikutnyaHariIni) return { hari: HAL.hariIni, id: berikutnyaHariIni.id, mulai: berikutnyaHariIni.menitMulai };

    const besokItems = semuaItem(hariBesok());
    if (besokItems.length > 0) return { hari: hariBesok(), id: besokItems[0].id, mulai: besokItems[0].menitMulai };
    return null;
}

function statusItem(item, hari) {
    const sh = statusHari(hari);
    if (sh === 'today') {
        if (state.menit >= item.menitMulai && state.menit < item.menitAkhir) return 'ongoing';
        if (state.menit >= item.menitAkhir) return 'passed';
        const next = jadwalBerikutnyaGlobal();
        if (next && next.hari === hari && next.id === item.id && next.mulai === item.menitMulai) return 'akan_datang';
        return 'belum_mulai';
    }

    const next = jadwalBerikutnyaGlobal();
    if (next && next.hari === hari && next.id === item.id && next.mulai === item.menitMulai) return 'akan_datang';
    return 'belum_mulai';
}

function menitMenuju(item, hari) {
    const selisihHari = (indeksHari(hari) - indeksHari(HAL.hariIni) + 7) % 7;
    return (selisihHari * 1440) + item.menitMulai - state.menit;
}

/**
 * Jadwal aktif = sedang berlangsung hari ini + satu jadwal berikutnya.
 * Secara default jadwal besok hanya dipakai bila hari ini sudah habis.
 * Opsi besokSetelahMenit dipakai piket: besok baru diberitahu setelah jam tersebut.
 */
function jadwalAktif(itemsHariIni, itemsBesok, opsi = {}) {
    // Saat ada jadwal yang sedang berlangsung, hanya jadwal-jadwal itulah yang
    // ditampilkan. Jadwal berikutnya muncul setelah semuanya selesai.
    const berlangsung = itemsHariIni
        .filter(item => state.menit >= item.menitMulai && state.menit < item.menitAkhir)
        .map(item => ({ item, hari: HAL.hariIni, status: 'ongoing', sisa: 0 }));
    if (berlangsung.length > 0) {
        return berlangsung;
    }

    const berikutnyaHariIni = itemsHariIni.find(item => item.menitMulai > state.menit);
    if (berikutnyaHariIni) {
        return [{
            item: berikutnyaHariIni,
            hari: HAL.hariIni,
            status: 'akan_datang',
            sisa: berikutnyaHariIni.menitMulai - state.menit
        }];
    }

    const ambilBesok = state.menit >= (opsi.besokSetelahMenit ?? 0);
    if (ambilBesok && itemsBesok.length > 0) {
        return [{
            item: itemsBesok[0],
            hari: hariBesok(),
            status: 'akan_datang',
            sisa: menitMenuju(itemsBesok[0], hariBesok())
        }];
    }

    return [];
}

function badge(status) {
    const dasar = 'inline-flex shrink-0 items-center gap-1.5 rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1';
    if (status === 'ongoing') {
        return '<span class="' + dasar + ' bg-[#dbeafe] text-[#1d4ed8] ring-[#bfdbfe]">'
            + '<span class="relative flex h-1.5 w-1.5">'
            + '<span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[#3b82f6] opacity-60"></span>'
            + '<span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-[#3b82f6]"></span>'
            + '</span>Berlangsung</span>';
    }
    if (status === 'passed') {
        return '<span class="' + dasar + ' bg-[#d1fae5] text-[#047857] ring-[#a7f3d0]">Selesai</span>';
    }
    if (status === 'akan_datang') {
        return '<span class="' + dasar + ' bg-[#ffedd5] text-[#c2410c] ring-[#fed7aa]">Akan datang</span>';
    }
    return '<span class="' + dasar + ' bg-[#f1f5f9] text-[#64748b] ring-[#e2e8f0]">Belum mulai</span>';
}

function renderCard(item, hari, paksaStatus = null) {
    const status = paksaStatus || statusItem(item, hari);
    const t = tema(status);
    const sisa = status === 'akan_datang' ? menitMenuju(item, hari) : 0;
    const mundur = status === 'akan_datang' && sisa > 0
        ? '<p class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-[#ffedd5] px-2 py-1 text-[11px] font-medium text-[#c2410c]">'
            + ikon('jam', 'h-3 w-3') + esc(hitungMundur(sisa)) + '</p>'
        : '';
    let isi = '';

    if (item.tipe === 'sholat') {
        isi = '<div class="grid grid-cols-2 gap-2 text-[12px] leading-relaxed">'
            + '<p class="text-[#64748b]">Muadzin <span class="mt-0.5 block font-semibold ' + t.nilai + '">' + esc(item.muadzin || '-') + '</span></p>'
            + '<p class="text-[#64748b]">Imam <span class="mt-0.5 block font-semibold ' + t.nilai + '">' + esc(item.imam || '-') + '</span></p>'
            + '</div>';
    } else if (item.tipe === 'piket') {
        const orang = (item.orang || []).filter(Boolean);
        isi = '<p class="text-[12px] leading-relaxed text-[#64748b]">Petugas '
            + '<span class="font-semibold ' + t.nilai + '">' + esc(orang.length ? orang.join(', ') : '-') + '</span></p>';
    } else if (item.tipe === 'masak') {
        const anggota = (item.anggota || []).filter(Boolean);
        const nasi = (item.nasi || []).filter(Boolean);
        const semuaAnggota = [item.ketua || ''].concat(anggota).filter(Boolean);
        isi = '<div class="space-y-1.5 text-[12px] leading-relaxed text-[#64748b]">'
            + '<p class="font-semibold ' + t.nilai + '">' + esc(item.sub || 'Kelompok') + '</p>'
            + '<p>Anggota <span class="font-semibold ' + t.nilai + '">' + esc(semuaAnggota.length ? semuaAnggota.join(', ') : '-') + '</span></p>'
            + '<p>Masak nasi <span class="font-semibold ' + t.nilai + '">' + esc(nasi.length ? nasi.join(' dan ') : '-') + '</span></p>'
            + '</div>';
    }

    return '<article class="rounded-2xl border p-3.5 card-shadow ' + t.card
        + (status === 'ongoing' ? ' ring-1 ring-[#bfdbfe]' : '') + '">'
        + '<div class="flex items-start gap-3">'
        + '<span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl ' + t.ikon + '">' + ikon(item.tipe, 'h-[18px] w-[18px]') + '</span>'
        + '<div class="min-w-0 flex-1">'
        + '<div class="flex items-start justify-between gap-2">'
        + '<div class="min-w-0">'
        + '<p class="text-[14px] font-semibold leading-snug ' + t.judul + '">' + esc(item.judul) + '</p>'
        + '<p class="mt-1 inline-flex items-center gap-1.5 rounded-md bg-white/80 px-1.5 py-0.5 text-[12px] font-medium text-[#475569] ring-1 ring-black/[0.04]">'
        + ikon('jam', 'h-3 w-3') + esc(item.mulai) + ' - ' + esc(item.akhir) + ' WIB</p>'
        + '</div>'
        + badge(status)
        + '</div>'
        + mundur
        + '</div>'
        + '</div>'
        + (isi ? '<div class="mt-3 border-t pt-2.5 ' + t.pemisah + '">' + isi + '</div>' : '')
        + '</article>';
}

function renderAktif(entries) {
    const utama = entries[0];
    const statusTeks = utama ? (utama.status === 'ongoing' ? 'Berlangsung' : 'Akan Datang') : '';
    const judul = utama ? 'Jadwal ' + statusTeks + ' (' + utama.hari + ')' : 'Jadwal Aktif';
    const warnaDot = utama && utama.status === 'ongoing' ? 'bg-[#3b82f6]' : 'bg-[#f97316]';
    const kartu = entries.map(entry => renderCard(entry.item, entry.hari, entry.status));

    let isi = '';
    if (!kartu.length) {
        isi = '<div class="rounded-2xl border border-dashed border-[#dfe5ec] bg-white/70 px-4 py-6 text-center text-[12px] text-[#64748b]">Belum ada jadwal aktif hari ini.</div>';
    } else if (kartu.length > 1) {
        isi = '<div class="no-scrollbar -mx-1 flex snap-x snap-mandatory gap-3 overflow-x-auto px-1 pb-1" data-slider="aktif" data-dot-warna="' + warnaDot + '">'
            + kartu.map(html => '<div class="w-full shrink-0 snap-center" data-slide-item>' + html + '</div>').join('')
            + '</div>'
            + '<div class="mt-2.5 flex items-center justify-center gap-1.5" data-dots="aktif">'
            + kartu.map((_, i) => '<button type="button" data-dot="' + i + '" aria-label="Slide ' + (i + 1) + '" class="h-1.5 rounded-full transition-all '
                + (i === 0 ? 'w-4 ' + warnaDot : 'w-1.5 bg-[#cbd5e1]') + '"></button>').join('')
            + '</div>';
    } else {
        isi = kartu[0];
    }

    return '<div class="mb-5">'
        + '<h2 class="mb-2.5 text-[13px] font-semibold tracking-tight text-[#334155]">' + esc(judul) + '</h2>'
        + isi
        + '</div>';
}

function perbaruiDot(slider, indeks) {
    const warna = slider.dataset.dotWarna || 'bg-[#f97316]';
    wadah.querySelectorAll('[data-dot]').forEach((dot, i) => {
        dot.className = 'h-1.5 rounded-full transition-all ' + (i === indeks ? 'w-4 ' + warna : 'w-1.5 bg-[#cbd5e1]');
    });
}

function langkahSlide(slider) {
    const slides = slider.querySelectorAll('[data-slide-item]');
    if (slides.length < 2) return slider.clientWidth;
    return slides[1].offsetLeft - slides[0].offsetLeft;
}

function pillHari() {
    return '<div class="no-scrollbar -mx-4 mb-4 flex gap-2 overflow-x-auto px-4 pb-1">'
        + HARI.map(hari => {
            const aktif = hari === state.hari;
            const cls = aktif
                ? 'border-transparent bg-gradient-to-br from-[#ff7a2f] to-[#ff5900] text-white shadow-[0_8px_16px_-8px_rgba(255,89,0,.85)]'
                : 'border-[#e6eaf0] bg-white text-[#64748b] hover:border-[#ffc9ac] hover:text-[#c2410c]';
            return '<button type="button" data-hari="' + esc(hari) + '" class="shrink-0 rounded-xl border px-3.5 py-2 text-[12px] font-medium transition-all ' + cls + '">'
                + esc(hari)
                + '</button>';
        }).join('')
        + '</div>';
}

function judulHalaman(judul, sub) {
    return '<div class="mb-4">'
        + '<h1 class="text-[20px] font-semibold tracking-tight text-[#0F172A]">' + esc(judul) + '</h1>'
        + (sub ? '<p class="mt-0.5 text-[12px] text-[#64748B]">' + esc(sub) + '</p>' : '')
        + '</div>';
}

function renderList(items, hari, kosongPesan) {
    if (!items.length) {
        return '<div class="rounded-2xl border border-dashed border-[#dfe5ec] bg-white/70 px-4 py-8 text-center">'
            + '<span class="mx-auto mb-2 flex h-9 w-9 items-center justify-center rounded-xl bg-[#f1f5f9] text-[#94a3b8]">' + ikon('kalender', 'h-4 w-4') + '</span>'
            + '<p class="text-[12px] text-[#64748b]">' + esc(kosongPesan) + '</p>'
            + '</div>';
    }
    return '<div class="space-y-3">' + items.map(item => renderCard(item, hari)).join('') + '</div>';
}

function renderHome() {
    const items = semuaItem(state.hari);
    const besok = hariBesok();

    return judulHalaman('Semua Jadwal', 'Pantau jadwal terdekat, lalu pilih hari di bawah')
        + renderAktif(jadwalAktif(semuaItem(HAL.hariIni), semuaItem(besok)))
        + pillHari()
        + '<div class="mb-2.5 flex items-center justify-between">'
        + '<p class="text-[13px] font-semibold text-[#0f172a]">Jadwal Hari ' + esc(state.hari) + '</p>'
        + '<span class="rounded-full bg-white px-2 py-0.5 text-[11px] font-medium text-[#64748b] ring-1 ring-[#e6eaf0]">' + items.length + ' jadwal</span>'
        + '</div>'
        + renderList(items, state.hari, 'Tidak ada jadwal untuk hari ini.');
}

function renderPiket() {
    const besok = hariBesok();
    return judulHalaman('Piket Kebersihan', 'Jadwal piket harian')
        + renderAktif(jadwalAktif(itemPiket(HAL.hariIni), itemPiket(besok), { besokSetelahMenit: 19 * 60 + 30 }))
        + pillHari()
        + renderList(itemPiket(state.hari), state.hari, 'Tidak ada jadwal piket untuk hari ini.');
}

function renderSholat() {
    const besok = hariBesok();
    return judulHalaman('Jadwal Sholat', 'Imam dan muadzin setiap hari')
        + renderAktif(jadwalAktif(itemSholat(HAL.hariIni), itemSholat(besok)))
        + pillHari()
        + renderList(itemSholat(state.hari), state.hari, 'Tidak ada jadwal sholat untuk hari ini.');
}

function renderMasak() {
    const besok = hariBesok();
    return judulHalaman('Jadwal Masak', 'Masak harian dan masak nasi')
        + renderAktif(jadwalAktif(itemMasak(HAL.hariIni), itemMasak(besok)))
        + pillHari()
        + renderList(itemMasak(state.hari), state.hari, 'Tidak ada jadwal masak untuk hari ini.');
}

function render() {
    if (!wadah) return;
    let html = '';
    if (HAL.page === 'piket') html = renderPiket();
    else if (HAL.page === 'sholat') html = renderSholat();
    else if (HAL.page === 'masak') html = renderMasak();
    else html = renderHome();
    wadah.innerHTML = html;
}

function tick() {
    const w = waktuWIB();
    const jamEl = document.getElementById('jam-live');
    if (jamEl) jamEl.textContent = w.jam + ':' + w.menit + ':' + w.detik;
    const menitSekarang = Number(w.jam) * 60 + Number(w.menit);
    if (menitSekarang !== state.menitTerakhir && wadah) {
        state.menitTerakhir = menitSekarang;
        state.menit = menitSekarang;
        render();
    }
}

if (wadah) {
    wadah.addEventListener('click', event => {
        const dot = event.target.closest('[data-dot]');
        if (dot) {
            const slider = wadah.querySelector('[data-slider="aktif"]');
            if (slider) {
                const slide = slider.querySelectorAll('[data-slide-item]')[Number(dot.dataset.dot)];
                if (slide) slide.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                perbaruiDot(slider, Number(dot.dataset.dot));
            }
            return;
        }

        const btn = event.target.closest('[data-hari]');
        if (!btn) return;
        state.hari = btn.dataset.hari;
        render();
    });

    wadah.addEventListener('scroll', event => {
        const slider = event.target.closest?.('[data-slider="aktif"]');
        if (!slider) return;
        const jumlah = slider.querySelectorAll('[data-slide-item]').length;
        if (!jumlah) return;
        const indeks = Math.max(0, Math.min(jumlah - 1, Math.round(slider.scrollLeft / langkahSlide(slider))));
        perbaruiDot(slider, indeks);
    }, true);
}

tick();
setInterval(tick, 1000);
