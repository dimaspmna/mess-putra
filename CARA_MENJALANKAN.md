# Cara Menjalankan DiKostan di Local

Dokumen ini menjelaskan langkah menjalankan proyek **DiKostan** di lingkungan lokal.

## Prasyarat

- **PHP 8+** terpasang (proyek ini sudah diuji pada PHP 8.x).
- **Ekstensi PHP yang umum aktif**: `curl`, `json`, `mbstring`, dan `session` (biasanya sudah aktif bawaan PHP).
- Koneksi internet saat pertama kali dibuka (untuk Tailwind CDN, Google Fonts, dan pengambilan jadwal sholat dari API MyQuran/Kemenag). Jika API tidak tersedia, aplikasi memakai `fallback_jam_sholat` dari `jadwal.json` dan/atau `cache_sholat.json`.

Cek versi PHP:

```bash
php -v
```

## Struktur Penting

```text
.
├── index.php           # Front controller / router
├── .htaccess           # Konfigurasi Apache (rewrite + proteksi)
├── jadwal.json         # Data jadwal
├── cache_sholat.json   # Cache jadwal sholat (dibuat/diperbarui otomatis)
├── assets/             # CSS & JS
└── src/                # Bootstrap, helper, controller, view
```

## Cara 1: PHP Built-in Server (Disarankan untuk Local)

1. Buka terminal dan masuk ke direktori proyek:

   ```bash
   cd /home/dimas/projects/dikostan
   ```

2. Jalankan server bawaan PHP dengan router `index.php`:

   ```bash
   php -S localhost:8000 index.php
   ```

   > Penting: sertakan `index.php` di akhir perintah agar rute bersih seperti `/sholat`, `/piket`, dan `/kelola` ditangani dengan benar.

3. Buka browser dan akses:

   ```text
   http://localhost:8000/
   ```

4. Untuk menghentikan server, tekan `Ctrl + C` di terminal.

## Cara 2: Apache

1. Arahkan **DocumentRoot** Apache ke folder proyek ini.
2. Pastikan modul `mod_rewrite` aktif:

   ```bash
   sudo a2enmod rewrite
   sudo systemctl restart apache2
   ```

3. Pastikan konfigurasi Apache mengizinkan `.htaccess` pada direktori proyek (`AllowOverride All`).
4. Akses aplikasi melalui host/port Apache yang Anda konfigurasi, misalnya:

   ```text
   http://localhost/
   ```

File `.htaccess` sudah disertakan untuk menangani front controller, memblokir akses direktori (`Options -Indexes`), dan melindungi file internal.

## Rute Aplikasi

| URL | Keterangan |
|---|---|
| `/` | Jadwal Hari Ini |
| `/sholat` | Jadwal Imam & Muadzin |
| `/piket` | Jadwal Masak, Cuci Baju, Piket & Nasi |
| `/kelola` | Kelola jadwal & pekan aktif (PIN awal: `1234`) |

## Catatan

- **Zona waktu**: aplikasi menggunakan `Asia/Jakarta` (WIB).
- **Jadwal sholat**: diambil dari API MyQuran/Kemenag berdasarkan ID kota di `jadwal.json` (`pengaturan.id_kota_kemenag`). Cache disimpan di `cache_sholat.json`.
- **Perubahan data**: edit jadwal melalui halaman `/kelola`, atau langsung ubah `jadwal.json` dengan format JSON yang valid.
- **Izin tulis**: pastikan proses PHP memiliki izin tulis ke `cache_sholat.json` dan `jadwal.json` jika ingin cache/update tersimpan.

## Troubleshooting

- **Halaman `/sholat` atau `/piket` 404 saat pakai PHP built-in server**  
  Pastikan server dijalankan dengan `php -S localhost:8000 index.php` (bukan tanpa `index.php`).

- **Tampilan tanpa style / ikon tidak muncul**  
  Periksa koneksi internet karena Tailwind CSS dan Google Fonts dimuat dari CDN.

- **Jadwal sholat tidak ter-update dari API**  
  Cek koneksi internet dan pastikan ekstensi `curl` aktif. Aplikasi akan memakai cache/fallback jika API gagal.

- **Perubahan di `/kelola` tidak tersimpan**  
  Periksa izin tulis file `jadwal.json` dan `cache_sholat.json` pada direktori proyek.
