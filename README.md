# Nexora — Jurnal PKL Diskominfo

Aplikasi web internal untuk pencatatan presensi harian, logbook kegiatan, catatan kolaboratif tim (Notes PKL), dan kalender aktivitas peserta Praktik Kerja Lapangan (PKL) di **Bidang Aplikasi Informatika (APTIKA)**, Dinas Komunikasi dan Informatika Kabupaten Banyumas (periode Desember 2026 – April 2027).

## Teknologi

- **Backend:** PHP ^8.3, Laravel Framework ^13.17, Laravel Socialite ^5.33
- **Frontend:** Blade Templates, Tailwind CSS v4, Alpine.js ^3.17.6, Vite ^8.0
- **Database & Queue:** MySQL 8.4 (produksi) / SQLite (pengembangan & testing), Laravel Database Queue & Scheduler
- **Containerization:** Docker multi-stage (`node:22-alpine`, `php:8.3-fpm-alpine`, `nginx:1.27-alpine`)

## Fitur Utama

- **Autentikasi Hybrid & Whitelist Anggota**
  - Mendukung login manual (email atau username + password) dan Google OAuth (`/auth/google`).
  - Akses dibatasi ketat hanya untuk akun aktif yang terdaftar di database (registrasi publik ditutup).
  - Pembagian peran `peserta` dan `admin` (seluruh anggota setara pada aktivitas harian; `admin` dapat mengatur jam kerja, status aktif/reset password anggota, serta menghapus entri presensi jika diperlukan).

- **Presensi Harian & Dokumentasi Foto**
  - Pencatatan Check-in dan Check-out beserta deteksi keterlambatan otomatis (default jam masuk `07:15`, jam pulang `14:00`, toleransi `0` menit) serta input status `Izin` dan `Sakit`.
  - Pengambilan foto langsung melalui kamera browser (depan/belakang) maupun upload file dengan kompresi gambar otomatis di sisi klien (`public/js/image-compressor.js`) dan lightbox preview.

- **Logbook Kegiatan & Cetak Laporan**
  - Pencatatan jurnal kegiatan harian yang terkunci pada `Bidang Aplikasi Informatika`.
  - Mendukung lampiran foto dokumentasi kegiatan (opsional) dengan pembersihan file lama otomatis saat diperbarui atau dihapus.
  - Halaman cetak laporan (`/logbooks/cetak`) yang dioptimalkan untuk print / Save PDF beserta opsi menampilkan atau menyembunyikan foto dokumentasi.

- **Notes PKL Bersama (`/notes`)**
  - Papan catatan bersama untuk informasi pembimbing, tugas, maupun pengumuman tim dengan filter kategori, pencarian, pin catatan, dan lampiran foto.

- **Kalender Terintegrasi (`/kalender`)**
  - Tampilan kalender bulanan interaktif yang menampilkan ringkasan presensi, logbook, dan notes per tanggal secara transparan untuk seluruh anggota.

- **Notifikasi Email & Pengingat Terjadwal**
  - Email antrean (`ShouldQueue`) otomatis ke anggota aktif lain ketika ada note baru atau pengajuan status `Izin`/`Sakit`.
  - Jadwal otomatis pada hari kerja (`routes/console.php`):
    - `07:05` — `pkl:ingatkan-masuk` (pengingat presensi masuk bagi yang belum presensi).
    - `15:30` — `pkl:ingatkan-pulang` (pengingat check-out dan pengisian logbook).
    - `23:55` — `presensi:tandai-tanpa-keterangan` (penandaan otomatis anggota yang belum presensi).

- **Antarmuka Nexora**
  - Mendukung tema Light Mode dan Dark Mode yang tersimpan di browser (`localStorage`), desain responsif desktop/mobile, serta komponen form kustom berbasis Alpine.js.

## Instalasi Lokal

### Prasyarat

- PHP >= 8.3 (beserta ekstensi `mbstring`, `xml`, `curl`, `zip`, `gd`, `bcmath`, `intl`, `pdo_mysql`/`pdo_sqlite`)
- Composer
- Node.js & npm

### Langkah Setup

1. Clone repository lalu masuk ke direktori project:

   ```bash
   git clone <url-repository-anda>
   cd PKL-KOMINFOO
   ```

2. Install dependency PHP dan JavaScript:

   ```bash
   composer install
   npm install
   ```

3. Salin file konfigurasi environment dan buat `APP_KEY`:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. Sesuaikan variabel di `.env` (database, Google OAuth, dan SMTP Gmail), kemudian jalankan migrasi, seeder, dan link storage:

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

   Seeder awal mengisi data bidang default (`Bidang Aplikasi Informatika`), pengaturan jam kerja default, dan 5 akun anggota whitelist dengan password awal dari `config/pkl.php` (`PKL_SEED_PASSWORD`).

5. Build aset frontend atau jalankan mode development:

   ```bash
   npm run build
   # atau untuk development dengan hot reload:
   npm run dev
   ```

6. Jalankan server aplikasi, queue worker, dan scheduler (di terminal terpisah bila diperlukan):

   ```bash
   php artisan serve
   php artisan queue:work database
   php artisan schedule:work
   ```

## Variabel Environment Utama

Berikut variabel penting pada `.env` (lihat `.env.example` untuk daftar lengkap):

| Variabel | Keterangan |
| --- | --- |
| `APP_LOCALE` | Bahasa aplikasi (`id`) |
| `DB_CONNECTION` | Koneksi database (`sqlite` atau `mysql`) |
| `QUEUE_CONNECTION` | Driver antrean notifikasi (`database`) |
| `GOOGLE_CLIENT_ID` | Client ID dari Google Cloud Console |
| `GOOGLE_CLIENT_SECRET` | Client Secret dari Google Cloud Console |
| `GOOGLE_REDIRECT_URI` | URL callback OAuth, misal `http://localhost:8000/auth/google/callback` |
| `MAIL_MAILER` | `smtp` untuk pengiriman email nyata, atau `log` untuk pengujian lokal |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION` | Konfigurasi SMTP Gmail (`smtp.gmail.com`, `587`, `tls`) |
| `MAIL_USERNAME`, `MAIL_PASSWORD` | Alamat email dan App Password Gmail |

## Deployment Produksi (Docker)

Project menyediakan `Dockerfile` dan `docker-compose.yml` dengan lima layanan utama:

- `app`: PHP 8.3 FPM dengan ekstensi lengkap + OPcache
- `web`: Nginx serving `public/` dan meneruskan request PHP ke `app:9000`
- `db`: MySQL 8.4 dengan volume persisten `db-data`
- `queue`: Worker `php artisan queue:work database --sleep=3 --tries=3 --max-time=3600`
- `scheduler`: Menjalankan `php artisan schedule:work`

Pada `docker-compose.yml`, service `web` terhubung ke network eksternal `proxy-net` untuk integrasi dengan reverse proxy SSL di host.

Langkah ringkas menjalankan stack produksi:

```bash
cp .env.example .env
# Lengkapi variabel produksi: APP_ENV=production, APP_DEBUG=false, APP_URL,
# DB_*, DB_ROOT_PASSWORD, SESSION_SECURE_COOKIE=true, GOOGLE_*, MAIL_*

php artisan key:generate --force # atau isi APP_KEY secara manual di .env
docker network create proxy-net   # jika belum ada
docker compose up -d --build
docker compose exec app php artisan migrate --force --seed
```

Pastikan file `.env` tidak di-commit ke dalam Git; seluruh container membaca `.env` langsung melalui mount volume dan `env_file`.

## Pengujian & Formatting

Jalankan seluruh unit test dan feature test (menggunakan SQLite `:memory:` sesuai `phpunit.xml`):

```bash
php artisan test
```

Rapikan gaya penulisan kode PHP menggunakan Laravel Pint:

```bash
./vendor/bin/pint --dirty
```
