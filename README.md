# DiKostan — Rumah kedua penuh cerita

Aplikasi web PHP Native (tanpa database) untuk jadwal harian kost/mess dengan tampilan mobile app shell. Sudah direfactor memakai front controller, rute bersih, dan nol emoji.

## Struktur file

```
.htaccess              Front controller Apache, Options -Indexes, blokir file internal
index.php              Router untuk semua halaman
dikostan.jpeg          Logo aplikasi
jadwal.json            Seluruh data jadwal, rentang jam, durasi sholat, pengaturan
cache_sholat.json      Cache jadwal sholat Kemenag per bulan (dibuat otomatis)
assets/app.css         Gaya tambahan minimalis
assets/app.js          Logika UI & status real-time
src/bootstrap.php      Inisialisasi umum
src/helpers.php        Fungsi helper & ikon SVG (Lucide-style)
src/sholat.php         Layanan API MyQuran/Kemenag + cache lokal + fallback
src/data.php           Payload data untuk halaman klien
src/kelola.php         Controller halaman kelola (PIN & penyimpanan)
src/views/layout.php   Shell aplikasi + bottom navigation
src/views/*.php        Tampilan halaman
```

## Rute bersih

- `/` — Jadwal Hari Ini (timeline sholat + piket)
- `/sholat` — Jadwal lengkap Imam & Muadzin
- `/piket` — Jadwal Masak, Cuci Baju, Piket & Nasi
- `/kelola` — Editor jadwal & pekan aktif (PIN awal `1234`)

Tidak ada URL `.php` dan direktori tidak bisa dibuka (`Options -Indexes`).

## Menjalankan

Butuh PHP 8+ dan koneksi internet untuk Tailwind CDN, Google Fonts, dan pengambilan awal jadwal sholat.

```bash
cd /home/dimas/projects/dikostan

# PHP built-in server (router disertakan)
php -S localhost:8000 index.php
# atau: php -S localhost:8000 -t . index.php
```

Buka `http://localhost:8000/`. Untuk Apache, aktifkan `mod_rewrite` dan arahkan DocumentRoot ke folder ini; `.htaccess` sudah disertakan.

## Catatan penting

- Zona waktu `Asia/Jakarta` (WIB) dipakai di PHP dan browser.
- Jam sholat diambil dari Kemenag via `https://api.myquran.com/v2/sholat/jadwal/{id}/{tahun}/{bulan}` dengan `id = 1205` (Kab. Ciamis). Requirements menulis `1207`, tetapi API saat ini mengembalikan Cirebon untuk kode tersebut, sehingga dipakai `1205` sesuai lokasi yang dimaksud. ID bisa diubah lewat editor JSON di `/kelola`; cache sholat otomatis dihapus saat ID berubah.
- Jika API offline, aplikasi memakai jam cadangan dari `fallback_jam_sholat` di `jadwal.json`.
- Status `BERLANGSUNG` / `SELESAI` dihitung ulang setiap menit; jam live diperbarui setiap detik.
- Semua ikon berupa SVG stroke; tidak ada emoji di HTML, CSS, maupun JavaScript.
