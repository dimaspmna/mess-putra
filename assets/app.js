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

function menitKe(menit) {
    const n = Math.max(0, Math.round(menit));
    return String(Math.floor(n / 60) % 24).padStart(2, '0') + ':' + String(n % 60).padStart(2, '0');
}

function itemPiket(hari) {
    const orang = ((((DATA.jadwal || {}).piket) || {})[hari]) || [];
    return [{
        id: 'piket',
        tipe: 'piket',
        judul: 'Piket Kebersihan',
        sub: 'Mess Putra',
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
    const hariIni = HAL.hariIni;
    const hariIniItems = semuaItem(hariIni);
    const berikutnyaHariIni = hariIniItems.find(item => {
        if (state.menit < item.menitMulai) return true;
        return false;
    });
    if (berikutnyaHariIni) return { hari: hariIni, id: berikutnyaHariIni.id, mulai: berikutnyaHariIni.menitMulai };

    const idxBesok = (indeksHari(hariIni) + 1) % 7;
    const hariBesok = HARI[idxBesok];
    const besokItems = semuaItem(hariBesok);
    if (besokItems.length > 0) return { hari: hariBesok, id: besokItems[0].id, mulai: besokItems[0].menitMulai };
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

function badge(status) {
    if (status === 'ongoing') {
        return '<span class="inline-flex items-center gap-1.5 rounded-full bg-[#1d4ed8] px-2.5 py-1 text-[11px] font-semibold text-white">'
            + '<span class="relative flex h-2 w-2"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-white opacity-75"></span><span class="relative inline-flex h-2 w-2 rounded-full bg-white"></span></span>'
            + 'Berlangsung</span>';
    }
    if (status === 'passed') {
        return '<span class="inline-flex items-center rounded-full bg-[#059669] px-2.5 py-1 text-[11px] font-semibold text-white">Selesai</span>';
    }
    if (status === 'akan_datang') {
        return '<span class="inline-flex items-center rounded-full bg-[#ea580c] px-2.5 py-1 text-[11px] font-semibold text-white">Akan datang</span>';
    }
    return '<span class="inline-flex items-center rounded-full bg-[#475569] px-2.5 py-1 text-[11px] font-semibold text-white">Belum mulai</span>';
}

function cardClass(status) {
    if (status === 'ongoing') return 'border-[#bfdbfe] bg-[#f8fbff]';
    if (status === 'passed') return 'border-[#e2e8f0] bg-[#ffffff]';
    if (status === 'akan_datang') return 'border-[#fed7aa] bg-[#fffaf5]';
    return 'border-[#e2e8f0] bg-[#ffffff]';
}

function teksClass(status, utama) {
    if (status === 'ongoing') return utama ? 'text-[#1e40af]' : 'text-[#2563eb]';
    if (status === 'passed') return utama ? 'text-[#334155]' : 'text-[#64748b]';
    if (status === 'akan_datang') return utama ? 'text-[#9a3412]' : 'text-[#c2410c]';
    return utama ? 'text-[#334155]' : 'text-[#64748b]';
}

function renderCard(item, hari, labelHari) {
    let status = statusItem(item, hari);
    if (status === 'belum_mulai' && labelHari) status = 'akan_datang';
    const cls = cardClass(status);
    const judul = labelHari ? item.judul + ' (' + labelHari + ')' : item.judul;
    const sisa = status === 'akan_datang' ? menitMenuju(item, hari) : 0;
    const hitungMundurTeks = status === 'akan_datang' && sisa > 0
        ? '<p class="mt-0.5 text-[12px] font-medium text-[#c2410c]">' + esc(hitungMundur(sisa)) + '</p>'
        : '';
    let isi = '';

    if (item.tipe === 'sholat') {
        isi = '<div class="space-y-1.5 text-[14px] leading-relaxed ' + teksClass(status, false) + '">'
            + '<p>Muadzin: <span class="font-semibold ' + teksClass(status, true) + '">' + esc(item.muadzin || '-') + '</span></p>'
            + '<p>Imam: <span class="font-semibold ' + teksClass(status, true) + '">' + esc(item.imam || '-') + '</span></p>'
            + '</div>';
    } else if (item.tipe === 'piket') {
        const orang = (item.orang || []).filter(Boolean);
        isi = '<div class="space-y-1.5 text-[14px] leading-relaxed ' + teksClass(status, false) + '">'
            + '<p><span class="font-semibold ' + teksClass(status, true) + '">' + esc(orang.length ? orang.join(', ') : '-') + '</span></p>'
            + '</div>';
    } else if (item.tipe === 'masak') {
        const anggota = (item.anggota || []).filter(Boolean);
        const nasi = (item.nasi || []).filter(Boolean);
        const ketua = item.ketua || '';
        const semuaAnggota = [ketua].concat(anggota).filter(Boolean);
        isi = '<div class="space-y-1.5 text-[14px] leading-relaxed ' + teksClass(status, false) + '">'
            + '<p class="font-semibold ' + teksClass(status, true) + '">' + esc(item.sub || 'Kelompok') + '</p>'
            + '<p>Anggota: <span class="font-semibold ' + teksClass(status, true) + '">' + esc(semuaAnggota.length ? semuaAnggota.join(', ') : '-') + '</span></p>'
            + '<p class="pt-1">Masak Nasi: <span class="font-semibold ' + teksClass(status, true) + '">' + esc(nasi.length ? nasi.join(' dan ') : '-') + '</span></p>'
            + '</div>';
    }

    return '<article class="rounded-xl border p-4 ' + cls + '">'
        + '<div class="mb-3 flex items-start justify-between gap-3">'
        + '<div class="min-w-0">'
        + '<p class="text-[15px] font-semibold ' + teksClass(status, true) + '">' + esc(judul) + '</p>'
        + '<p class="mt-1 text-[13px] font-medium ' + teksClass(status, false) + '">' + esc(item.mulai) + ' - ' + esc(item.akhir) + ' WIB</p>'
        + hitungMundurTeks
        + '</div>'
        + badge(status)
        + '</div>'
        + isi
        + '</article>';
}

function bannerJadwalBerikutnya(hari, items) {
    if (statusHari(hari) !== 'today') return '';
    const mendatang = items
        .map(item => ({ item, status: statusItem(item, hari) }))
        .filter(x => x.status === 'akan_datang')
        .sort((a, b) => a.item.menitMulai - b.item.menitMulai)[0];

    if (!mendatang) return '';

    const item = mendatang.item;
    const sisa = item.menitMulai - state.menit;
    return '<div class="mb-4 rounded-xl border-l-[3px] border-[#ff5900] bg-[#fff7ed] px-3 py-3 fade-up">'
        + '<p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#c2410c]">Jadwal Selanjutnya</p>'
        + '<div class="mt-2 flex items-start justify-between gap-3">'
        + '<div>'
        + '<p class="text-[14px] font-semibold text-[#0f172a]">' + esc(item.judul) + '</p>'
        + '<p class="mt-0.5 text-[12px] text-[#64748b]">' + esc(deskripsiSingkat(item)) + '</p>'
        + '</div>'
        + '<div class="shrink-0 text-right">'
        + '<p class="text-[13px] font-semibold tabular-nums text-[#0f172a]">' + esc(item.mulai) + ' WIB</p>'
        + '<p class="mt-0.5 text-[11px] text-[#c2410c]">' + esc(hitungMundur(sisa)) + '</p>'
        + '</div>'
        + '</div>'
        + '</div>';
}

function deskripsiSingkat(item) {
    if (item.tipe === 'sholat') return 'Imam: ' + (item.imam || '-') + ' · Muadzin: ' + (item.muadzin || '-');
    if (item.tipe === 'piket') return (item.orang || []).join(', ') || '-';
    if (item.tipe === 'masak') return 'Ketua: ' + (item.ketua || '-') + ' · Nasi: ' + ((item.nasi || []).join(', ') || '-');
    return '';
}

function pillHari() {
    return '<div class="no-scrollbar -mx-4 mb-4 flex gap-2 overflow-x-auto px-4 pb-1">'
        + HARI.map(hari => {
            const aktif = hari === state.hari;
            const cls = aktif
                ? 'bg-[#0f172a] text-white'
                : 'bg-[#f1f5f9] text-[#64748b] hover:bg-[#e2e8f0]';
            return '<button type="button" data-hari="' + esc(hari) + '" class="shrink-0 rounded-full px-4 py-2 text-[12px] font-medium transition ' + cls + '">'
                + esc(hari) + '</button>';
        }).join('')
        + '</div>';
}

function judulHalaman(judul, sub) {
    return '<div class="mb-3">'
        + '<h1 class="text-[20px] font-semibold tracking-tight text-[#0F172A]">' + esc(judul) + '</h1>'
        + (sub ? '<p class="mt-0.5 text-[12px] text-[#64748B]">' + esc(sub) + '</p>' : '')
        + '</div>';
}

function renderList(items, hari, kosongPesan) {
    if (!items.length) {
        return '<div class="rounded-xl border border-dashed border-[#e2e8f0] bg-[#f8fafc] px-4 py-8 text-center text-[12px] text-[#64748b]">' + esc(kosongPesan) + '</div>';
    }
    return '<div class="space-y-3">' + items.map(item => renderCard(item, hari)).join('') + '</div>';
}

function renderHome() {
    const items = semuaItem(state.hari);
    let html = judulHalaman('Semua Jadwal (' + state.hari + ')', '')
        + pillHari();

    if (statusHari(state.hari) === 'today') {
        const akanDatangHariIni = items.filter(item => statusItem(item, state.hari) === 'akan_datang');
        let berikutnya = [];

        if (akanDatangHariIni.length > 0) {
            berikutnya = [{ item: akanDatangHariIni[0], hari: state.hari }];
        } else {
            const idxBesok = (indeksHari(state.hari) + 1) % 7;
            const hariBesok = HARI[idxBesok];
            const itemsBesok = semuaItem(hariBesok);
            const akanDatangBesok = itemsBesok.filter(item => statusItem(item, hariBesok) !== 'passed');
            if (akanDatangBesok.length > 0) {
                berikutnya = [{ item: akanDatangBesok[0], hari: hariBesok }];
            }
        }

        if (berikutnya.length > 0 && berikutnya[0].hari !== state.hari) {
            html += '<div class="mb-4 space-y-3">'
                + berikutnya.map(x => renderCard(x.item, x.hari, x.hari)).join('')
                + '</div>';
        }

        html += '<div class="mb-2 flex items-center justify-between">'
            + '<p class="text-[13px] font-medium text-[#0f172a]">Jadwal Hari ' + esc(state.hari) + '</p>'
            + '<span class="text-[12px] text-[#64748b]">' + items.length + ' jadwal</span>'
            + '</div>'
            + renderList(items, state.hari, 'Tidak ada jadwal untuk hari ini.');
    } else {
        html += renderList(items, state.hari, 'Tidak ada jadwal untuk hari ini.');
    }

    return html;
}

function renderPiket() {
    const items = itemPiket(state.hari);
    return judulHalaman('Piket Kebersihan', 'Jadwal piket Mess Putra hari ' + state.hari)
        + pillHari()
        + bannerJadwalBerikutnya(state.hari, items)
        + renderList(items, state.hari, 'Tidak ada jadwal piket untuk hari ini.');
}

function renderSholat() {
    const items = itemSholat(state.hari);
    return judulHalaman('Jadwal Sholat', 'Imam dan muadzin hari ' + state.hari)
        + pillHari()
        + bannerJadwalBerikutnya(state.hari, items)
        + renderList(items, state.hari, 'Tidak ada jadwal sholat untuk hari ini.');
}

function renderMasak() {
    const items = itemMasak(state.hari);
    return judulHalaman('Jadwal Masak', 'Masak harian dan masak nasi hari ' + state.hari)
        + pillHari()
        + bannerJadwalBerikutnya(state.hari, items)
        + renderList(items, state.hari, 'Tidak ada jadwal masak untuk hari ini.');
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
        const btn = event.target.closest('[data-hari]');
        if (!btn) return;
        state.hari = btn.dataset.hari;
        render();
    });
}

tick();
setInterval(tick, 1000);
