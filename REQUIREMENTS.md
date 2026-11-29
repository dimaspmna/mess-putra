Lakukan refactor dan perbaikan menyeluruh pada aplikasi web PHP Native jadwal **"DiKostan — Rumah kedua penuh cerita"** dengan standar kode bersih, arsitektur routing rapi, serta UI/UX minimalis modern ala mobile app.

### 1. Aturan Desain UI & Larangan "AI Slop"
- **Zero Emoji Policy:** DILARANG KERAS menggunakan emoji dalam bentuk apa pun di seluruh kode HTML, JS, maupun teks. Ganti seluruh ikon menggunakan library ikon flat vektor bersih (**Lucide Icons** via CDN atau inline SVG stroke minimalis).
- **Minimalist & Modern Light Mode:** Gunakan hierarki tipografi yang tegas (font **Poppins**), whitespace yang lega, border tipis (`1px solid #E2E8F0`), dan hindari gradasi berlebihan atau dekorasi tidak perlu.
- **Palet Warna DiKostan:**
  - Background luar: `#EEF2F6` | Container Mobile (`max-w-[440px] mx-auto min-h-screen bg-[#F8FAFC]`): `#F8FAFC`
  - Surface / Card: `#FFFFFF`
  - Primary (Deep Navy): `#0A2656`
  - Accent (Warm Gold): `#D99B16` (soft tint `#FEF3C7`)
- **Mobile App Bottom Navigation Bar (Fixed Bottom Shell):**
  - Sederhanakan layout dengan menghilangkan menu bertumpuk di atas.
  - Buat **Fixed Bottom Navbar** di bagian bawah layar berisi 4 menu utama dengan ikon flat + label singkat:
    1. **Hari Ini** (Timeline kronologis aktivitas & sholat hari terpilih)
    2. **Sholat** (Jadwal lengkap Imam & Adzan)
    3. **Piket** (Jadwal Masak, Cuci Baju, Piket & Nasi)
    4. **Kelola** (Halaman edit jadwal & ganti pekan aktif ber-PIN)

### 2. Clean Routing (URL Bersih Tanpa Ekstensi `.php` atau Directory Listing)
- Konfigurasi **Front Controller** menggunakan file `.htaccess` (untuk Apache) dan router PHP sederhana di `index.php` (juga kompatibel dengan PHP built-in server / Nginx) sehingga URL bersih dan tidak mengekspos struktur folder/file:
  - `/` -> Halaman utama (Hari Ini)
  - `/sholat` -> Halaman khusus jadwal Sholat (Imam & Adzan)
  - `/piket` -> Halaman khusus jadwal Piket, Masak, & Cuci
  - `/kelola` -> Halaman edit jadwal (`jadwal.json`)
- Tambahkan `Options -Indexes` di `.htaccess` dan proteksi akses langsung ke file internal jika perlu agar direktori tidak pernah terbuka.

### 3. Filter Per Hari (Senin – Minggu)
- Ganti filter nama anggota menjadi **Horizontal Day Pill Selector (Senin, Selasa, Rabu, Kamis, Jumat, Sabtu, Minggu)** di bagian atas halaman jadwal.
- Secara default otomatis memilih **hari ini**, namun pengguna bisa mengetuk hari lain (misal: Kamis atau Sabtu) untuk melihat seluruh agenda pada hari tersebut.
- Pada menu **Piket**, sertakan selector/indikator **Pekan 1 – 6** untuk melihat jadwal piket akhir pekan (Sabtu & Minggu).

### 4. Penyatuan Card Imam & Adzan + Integrasi API Waktu Sholat Kemenag Ciamis
- **Satu Card Terpadu per Waktu Sholat:** Gabungkan informasi **Adzan** dan **Imam** ke dalam **1 Card tunggal** untuk setiap waktu sholat (`Subuh`, `Dzuhur`, `Ashar`, `Maghrib`, `Isya`), lengkap dengan jam sholatnya.
  - Contoh isi 1 card: Nama Waktu Sholat & Jam (misal: *Maghrib • 17:52 WIB*), lalu di dalamnya terbagi rapi 2 kolom/baris: **Muadzin (Adzan)** dan **Imam**. (Untuk Dzuhur & Ashar yang tidak ada jadwal muadzin di tabel, tampilkan `-` atau keterangan kondisional).
- **Integrasi API Waktu Sholat (Kecamatan Panjalu, Kab. Ciamis - Kemenag):**
  - Ambil jadwal sholat harian secara dinamis menggunakan API Kemenag / MyQuran (`https://api.myquran.com/v2/sholat/jadwal/1207/{tahun}/{bulan}/{tanggal}` — kode `1207` adalah Kabupaten Ciamis, Jawa Barat).
  - Buat mekanisme **Local JSON Cache** (misal disimpan di `cache_sholat.json` per bulan/hari) di sisi PHP agar aplikasi tetap super cepat, tidak memanggil API berulang-ulang setiap refresh, dan memiliki *fallback* jam default jika server sedang offline.
  - Gunakan jam sholat asli dari API tersebut (Subuh, Dzuhur, Ashar, Maghrib, Isya) sebagai acuan otomatis untuk menghitung status **Sedang Berlangsung**, **Selanjutnya**, dan **Selesai**.

### 5. Logika Status Real-Time & Live Clock
- **Header Ringkas:** Logo `dikostan.jpeg` + nama **DiKostan**, tanggal hari ini format Indonesia, dan **Live Clock** (Jam:Menit:Detik WIB berjalan real-time).
- **Status Badge (Tanpa Emoji):**
  - **Banner "Jadwal Selanjutnya"** di paling atas yang menyorot agenda/sholat terdekat berikutnya beserta hitung mundur waktu atau jam mulainya.
  - **Badge `BERLANGSUNG`** (aksen Gold `#D99B16`) pada card yang waktunya sedang aktif saat ini.
  - **Badge `SELESAI`** (abu-abu netral `#64748B`, card sedikit redup) untuk jadwal yang waktunya sudah terlewati pada hari ini.

### 6. Data Jadwal Awal (`jadwal.json`)
Pastikan seluruh data jadwal berikut tersimpan lengkap di `jadwal.json`:
- **Masak Harian:**
  - Senin, Rabu, Jumat, Minggu: Kelompok 1 (Ketua: Zaka | Anggota: Gani, Arya, Arvan, Rizki)
  - Selasa, Kamis, Sabtu: Kelompok 2 (Ketua: Angga | Anggota: Arva, Faishal, Lutfi, Fadhly, Gifar)
- **Cuci Baju:**
  - Senin: Dimas, Angga, Arva | Selasa: Azmi, Lutfi | Rabu: Albar, Faishal, Gani | Kamis: Dafi, Arya | Jumat: Billy, Fadhly | Sabtu: Arvan, Rizki | Minggu: Sandi, Gifar
- **Piket & Masak Nasi Harian:**
  - Senin: Gani, Zaka | Selasa: Arya, Arvan | Rabu: Rizki, Arva | Kamis: Angga, Faishal | Jumat: Lutfi, Fadhly | Sabtu: Gifar, Gani | Minggu: Zaka, Arya
- **Piket Sabtu & Minggu (Pekan 1 - 6, dengan setting `pekan_aktif`):**
  - Pekan 1: Sabtu (Dimas & Albar), Minggu (Azmi & Billy)
  - Pekan 2: Sabtu (Dafi & Sandi), Minggu (Dimas & Albar)
  - Pekan 3: Sabtu (Azmi & Billy), Minggu (Dafi & Sandi)
  - Pekan 4: Sabtu (Dimas & Azmi), Minggu (Azmi & Sandi)
  - Pekan 5: Sabtu (Billy & Dafi), Minggu (Dimas & Albar)
  - Pekan 6: Sabtu (Dafi & Sandi), Minggu (Albar & Billy)
- **Imam Sholat:**
  - Senin: Subuh (Dimas), Dzuhur (Azmi), Ashar (Albar), Magrib (Dafi), Isya (Billy)
  - Selasa: Subuh (Dimas), Dzuhur (Billy), Ashar (Albar), Magrib (Sandi), Isya (Dafi)
  - Rabu: Subuh (Dimas), Dzuhur (Albar), Ashar (Azmi), Magrib (Billy), Isya (Sandi)
  - Kamis: Subuh (Dimas), Dzuhur (Sandi), Ashar (Albar), Magrib (Dafi), Isya (Billy)
  - Jumat: Subuh (Dimas), Dzuhur (Azmi), Ashar (Albar), Magrib (Dafi), Isya (Billy)
  - Sabtu: Subuh (Dimas), Dzuhur (Azmi), Ashar (Albar), Magrib (Sandi), Isya (Dafi)
  - Minggu: Subuh (Dimas), Dzuhur (Albar), Ashar (Azmi), Magrib (Billy), Isya (Sandi)
- **Adzan (Muadzin):**
  - Senin: Magrib (Gani), Isya (Zaka), Subuh (Arya)
  - Selasa: Magrib (Arvan), Isya (Rizki), Subuh (Arva)
  - Rabu: Magrib (Angga), Isya (Faishal), Subuh (Lutfi)
  - Kamis: Magrib (Fadhly), Isya (Gifar), Subuh (Gani)
  - Jumat: Magrib (Zaka), Isya (Arya), Subuh (Arvan)
  - Sabtu: Magrib (Rizki), Isya (Arva), Subuh (Angga)
  - Minggu: Magrib (Faishal), Isya (Lutfi), Subuh (Fadhly)

Berikan seluruh file yang dibutuhkan secara lengkap (`.htaccess`, `index.php`, `jadwal.json`, dan struktur folder yang rapi) agar siap langsung dijalankan tanpa error.