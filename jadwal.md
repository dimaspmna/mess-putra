Lakukan refactor dan update aplikasi web PHP Native (tanpa database) jadwal **"Mess Putra"** dengan tampilan Mobile-First Minimalist & Modern (Light Mode) sesuai spesifikasi terbaru berikut:

### 1. Identitas & Aturan Desain UI (Minimalist Light Mode)
- **Nama Aplikasi:** Gunakan judul **"Mess Putra"** saja pada header aplikasi dan `<title>` halaman. Hapus seluruh logo, gambar merek, dan tagline/embel-embel nama sebelumnya.
- **Zero Emoji Policy:** DILARANG KERAS menggunakan emoji di seluruh elemen HTML, JS, maupun teks. Gunakan ikon flat stroke minimalis (**Lucide Icons** via CDN atau inline SVG).
- **Palet Warna Clean & Netral (Light Mode):**
  - Background luar (Desktop): `#EEF2F6`
  - Container Mobile (`max-w-[440px] mx-auto min-h-screen bg-[#F8FAFC]`): `#F8FAFC`
  - Surface / Card: `#FFFFFF` dengan border halus `1px solid #E2E8F0`
  - Warna Primer (Header, Teks Utama, Tab Aktif): Slate Gelap `#0F172A`
  - Warna Status Berlangsung (Aktif): **Hijau** (`#16A34A` / Emerald `#059669` dengan latar soft `#ECFDF5` dan border `#10B981`)
  - Warna Status Berlalu / Selesai: **Abu-abu** (`#64748B` dengan latar `#F1F5F9` dan border `#E2E8F0`)
  - Tipografi: Google Fonts **Poppins**

### 2. Layout, Filter Hari & Bottom Navigation Bar
- **Header Ringkas:** Judul **"Mess Putra"**, tanggal hari ini format Indonesia, dan **Live Clock** (Jam:Menit:Detik WIB berjalan real-time). Tanpa tombol pengaturan/edit di layar utama.
- **Horizontal Day Filter:** Pill menu hari (**Senin, Selasa, Rabu, Kamis, Jumat, Sabtu, Minggu**) di bagian atas untuk memfilter jadwal per hari (default otomatis memilih hari ini).
- **Fixed Bottom Navigation Bar (4 Menu Utama dengan urutan wajib berikut):**
  1. **Semua** (Rute `/`) -> Menampilkan seluruh jadwal hari terpilih secara kronologis dari pagi hingga malam.
  2. **Piket** (Rute `/piket`) -> Menampilkan jadwal Piket Kebersihan Mess Putra.
  3. **Sholat** (Rute `/sholat`) -> Menampilkan jadwal gabungan Imam & Adzan (5 waktu sholat).
  4. **Masak** (Rute `/masak`) -> Menampilkan jadwal Masak Harian & Masak Nasi (Sesi 1 & Sesi 2).

### 3. Clean Routing & Autentikasi Admin (`/login`)
- Konfigurasi `.htaccess` + Front Controller di `index.php` agar URL bersih tanpa ekstensi `.php` dan mencegah directory listing (`Options -Indexes`):
  - `/` -> Menu Semua (Timeline Hari Ini)
  - `/piket` -> Menu Piket
  - `/sholat` -> Menu Sholat
  - `/masak` -> Menu Masak
  - `/login` -> Halaman login admin (diakses manual lewat URL, **JANGAN** tampilkan tombol atau link menuju `/login` di layar utama).
- **Autentikasi Admin (`username` & `password`):**
  - Gunakan PHP `session_start()` pada rute `/login`.
  - Form login meminta **Username** dan **Password** (simpan kredensial ter-hash menggunakan `password_hash` atau konfigurasi di file terpisah/config PHP, misal default username: `admin`, password: `password123`).
  - Setelah berhasil login, arahkan ke halaman dashboard edit jadwal (misal `/admin` atau tetap di `/login` dalam state terautentikasi) untuk mengubah isi `jadwal.json` dan menyediakan tombol **Logout**. Jika `/admin` diakses tanpa sesi login, otomatis redirect ke `/login`.

### 4. Logika Waktu & Status Badge Otomatis (`Asia/Jakarta` / WIB)
Gunakan aturan waktu berikut sebagai acuan otomatis untuk menampilkan status pada setiap card jadwal:

1. **Jadwal Sholat (Imam & Adzan digabung dalam 1 Card per waktu sholat):**
   - Ambil jam sholat harian secara otomatis dari API Kemenag Ciamis (`https://api.myquran.com/v2/sholat/jadwal/1207/{tahun}/{bulan}/{tanggal}` — Kabupaten Ciamis / Kec. Panjalu) dengan **local file cache** (`cache_sholat.json`) agar cepat dan memiliki fallback jam default jika offline.
   - Setiap waktu sholat (`Subuh`, `Dzuhur`, `Ashar`, `Maghrib`, `Isya`) ditampilkan dalam **1 Card terpadu** yang memuat: Jam Sholat dari API, nama **Muadzin (Adzan)**, dan nama **Imam**.
   - **Rentang status `BERLANGSUNG`:** Dimulai tepat pada jam adzan dari API hingga +30 menit setelahnya.
2. **Jadwal Piket Kebersihan Mess Putra:**
   - **Waktu:** `05:00 - 08:30 WIB` setiap hari.
3. **Jadwal Masak Harian + Masak Nasi (Digabung dalam 1 Card per sesi):**
   - Gabungkan informasi kelompok masak (Ketua & Anggota) dengan petugas **Masak Nasi** hari tersebut ke dalam satu card aktivitas masak.
   - **Sesi 1 (Pagi):** `05:00 - 08:00 WIB`
   - **Sesi 2 (Sore):** `16:00 - 17:00 WIB`

**Aturan Tampilan Status Badge (Tanpa Emoji):**
- **Banner "Jadwal Selanjutnya":** Highlight card di bagian atas halaman utama yang menampilkan jadwal terdekat berikutnya beserta jam mulainya.
- **Sedang Berlangsung (Warna Hijau):** Card diberi aksen hijau (border `#10B981`, latar soft `#ECFDF5`) dengan badge hijau **`BERLANGSUNG`** jika jam sekarang berada di dalam rentang waktu jadwal tersebut.
- **Sudah Berlalu / Terlewati (Warna Abu-abu):** Card diberi warna netral abu-abu (latar `#F1F5F9`, teks `#64748B`, opacity sedikit redup) dengan badge abu-abu **`SELESAI`** (atau **`TERLEWATI`**) jika waktu jadwal sudah lewat pada hari ini.
- **Belum Dimulai (Akan Datang):** Card putih bersih (`#FFFFFF`) dengan badge status **`AKAN DATANG`**.

### 5. Data Jadwal Awal (`jadwal.json`)
Simpan persis seluruh data terbaru berikut ke dalam `jadwal.json`:

**A. Jadwal Adzan (Muadzin):**
- Senin: Subuh (Arya), Dhuhur (Belum ada), Ashar (Belum ada), Magrib (Gani), Isya (Zaka)
- Selasa: Subuh (Arva), Dhuhur (Belum ada), Ashar (Belum ada), Magrib (Arvan), Isya (Rizki)
- Rabu: Subuh (Lutfi), Dhuhur (Belum ada), Ashar (Belum ada), Magrib (Angga), Isya (Faishal)
- Kamis: Subuh (Gani), Dhuhur (Belum ada), Ashar (Belum ada), Magrib (Fadhly), Isya (Gifar)
- Jumat: Subuh (Arvan), Dhuhur (Belum ada), Ashar (Belum ada), Magrib (Zaka), Isya (Arya)
- Sabtu: Subuh (Angga), Dhuhur (Belum ada), Ashar (Belum ada), Magrib (Rizki), Isya (Arva)
- Minggu: Subuh (Fadhly), Dhuhur (Belum ada), Ashar (Belum ada), Magrib (Faishal), Isya (Lutfi)

**B. Jadwal Imam:**
- Senin: Subuh (Dimas), Dzuhur (Azmi), Ashar (Albar), Magrib (Sandi), Isya (Dimas)
- Selasa: Subuh (Dimas), Dzuhur (Dimas), Ashar (Albar), Magrib (Azmi), Isya (Albar)
- Rabu: Subuh (Dimas), Dzuhur (Albar), Ashar (Dimas), Magrib (Azmi), Isya (Sandi)
- Kamis: Subuh (Dimas), Dzuhur (Dimas), Ashar (Dimas), Magrib (Sandi), Isya (Dafi)
- Jumat: Subuh (Dimas), Dzuhur (-), Ashar (Albar), Magrib (Dafi), Isya (Billy)
- Sabtu: Subuh (Dimas), Dzuhur (Azmi), Ashar (Dimas), Magrib (Sandi), Isya (Azmi)
- Minggu: Subuh (Dimas), Dzuhur (Albar), Ashar (Azmi), Magrib (Dimas), Isya (Sandi)

**C. Jadwal Piket Kebersihan Mess Putra (05.00 - 08.30 WIB):**
- Senin: Dimas, Gani, Zaka
- Selasa: Albar, Arya, Arvan
- Rabu: Azmi, Rizki, Arva
- Kamis: Sandi, Angga, Faishal
- Jumat: Billy, Lutfi, Fadlhy
- Sabtu: Dafi, Dimas, Sandi, Siswa PKL yg tidak libur
- Minggu: Albar, Azmi, Billy, Siswa PKL yg tidak libur

**D. Jadwal Masak Harian (Sesi 1: 05.00 - 08.00 WIB & Sesi 2: 16.00 - 17.00 WIB):**
- Senin: Kelompok 1 | Ketua: Zaka | Anggota: Gani, Arya, Arvan, Rizki
- Selasa: Kelompok 2 | Ketua: Angga | Anggota: Arva, Faishal, Lutfi, Fadhly
- Rabu: Kelompok 1 | Ketua: Zaka | Anggota: Gani, Arya, Arvan, Rizki
- Kamis: Kelompok 2 | Ketua: Angga | Anggota: Arva, Faishal, Lutfi, Fadhly
- Jumat: Kelompok 1 | Ketua: Zaka | Anggota: Gani, Arya, Arvan, Rizki
- Sabtu: Kelompok 2 | Ketua: Angga | Anggota: Arva, Faishal, Lutfi, Fadhly
- Minggu: Kelompok 1 | Ketua: Zaka | Anggota: Gani, Arya, Arvan, Rizki

**E. Jadwal Masak Nasi (Digabung dengan waktu Jadwal Masak):**
- Senin: Gani, Zaka
- Selasa: Arya, Arvan
- Rabu: Rizki, Arva
- Kamis: Angga, Faishal
- Jumat: Lutfi, Fadhly
- Sabtu: Rizki, Gani
- Minggu: Zaka, Arya

Berikan seluruh file lengkap yang dibutuhkan (`.htaccess`, `index.php`, `jadwal.json`) siap pakai tanpa error.