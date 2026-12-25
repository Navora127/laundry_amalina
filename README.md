# Laundry Amalina

Aplikasi web manajemen laundry berbasis Laravel untuk katalog layanan, order pelanggan & walk-in, rentang harga & verifikasi harga final, tracking status, kasir/shift & cetak struk thermal, pembayaran, laporan PDF/Excel, dan PWA.

## Stack teknologi

- **Backend**: Laravel 13.49, PHP 8.4+, Laravel Fortify 1.45
- **Database**: MySQL 8.4 LTS (produksi), TiDB Cloud Starter kompatibel MySQL (deploy gratis), atau SQLite (dev lokal)
- **Frontend & PWA**: Blade, Alpine.js, Tailwind CSS 4, Vite 7, Workbox (`vite-plugin-pwa`)
- **Dokumen & Utilitas**: DomPDF 3.1 (dengan font DejaVuSans di `storage/fonts/`), Laravel Excel 4.0, `libphonenumber-for-php`
- **Lokalisasi**: Bahasa Indonesia default (`APP_LOCALE=id`, `APP_FALLBACK_LOCALE=id`, `lang/id/*`) dengan zona waktu `Asia/Jakarta`
- **Kualitas & Testing**: PHPUnit 12.5, Laravel Pint, GitHub Actions ([ci.yml](.github/workflows/ci.yml))
- **Deployment**: Docker (`Dockerfile`, `docker/nginx.conf`, `docker/php.ini`, `docker/entrypoint.sh`) dengan konfigurasi hemat memori (256 MB)

## Lokasi project

Source project berada di:

```text
C:\Projects\LaundryKu
```

Project sengaja tidak diletakkan di OneDrive agar `vendor`, `node_modules`, dan file cache tidak ikut tersinkronisasi.

## Pengembangan lokal

Project ini menggunakan **PHP 8.4** dan **MySQL 8.4 native** (atau **SQLite** untuk pengembangan awal di `.env` lokal).

MySQL 8.4 native dikonfigurasi berjalan di port `3307` (dipakai lewat `tools/mysql-start.ps1`). Setelah PC dinyalakan ulang, jalankan:

```powershell
.\tools\mysql-start.ps1
```

Konfigurasi lokal yang berisi password tidak di-commit. Salin `tools/mysql.ini.example` menjadi `tools/mysql.ini` jika project dipindahkan. Untuk produksi, daemon MySQL harus dijalankan sebagai service yang dikelola sistem, bukan melalui script ini.

```powershell
.\tools\composer84.ps1 install
npm ci
Copy-Item .env.example .env
.\tools\php84.ps1 artisan key:generate
.\tools\php84.ps1 artisan migrate --seed
npm run build
.\tools\php84.ps1 artisan serve
```

Buka `http://127.0.0.1:8000`.

Untuk menjalankan server, queue, log, dan Vite secara bersamaan:

```powershell
.\tools\composer84.ps1 run dev
```

Script `tools/php84.ps1` dan `tools/composer84.ps1` otomatis mengarahkan perintah project ke instalasi PHP 8.4 dari WinGet. Jika PHP 8.4 sudah menjadi default di `PATH`, Anda dapat menjalankan `php` dan `composer` secara langsung.

> **Akun admin lokal**: `AdminSeeder` hanya membuat akun admin jika `ADMIN_EMAIL` dan `ADMIN_PASSWORD` diisi di `.env`. Jangan pernah commit password tersebut.

## Pemeriksaan kualitas

Di Windows (menggunakan wrapper PHP 8.4):

```powershell
.\tools\composer84.ps1 run lint
.\tools\php84.ps1 artisan test
npm run build
.\tools\composer84.ps1 audit
npm audit
```

Atau jalankan format check dan test sekaligus dengan `.\tools\composer84.ps1 run check`.

Pipeline CI di [.github/workflows/ci.yml](.github/workflows/ci.yml) menjalankan Pint, `composer validate --strict`, `composer audit`, `npm audit`, `npm run build`, dan `php artisan test` pada PHP 8.4 dan Node 24 untuk setiap push/PR ke `main`.

## Fitur yang sudah diimplementasikan

### Pelanggan & publik
- Landing page dan katalog layanan publik dengan tampilan rentang harga per layanan.
- Registrasi pelanggan menggunakan nama, nomor telepon (dinormalisasi ke E.164), dan password; kolom email bersifat opsional (nullable).
- Login dengan nomor telepon atau email, logout, password reset, update profil/password, 2FA (dengan konfirmasi password), dan passkeys melalui Laravel Fortify.
- Manajemen alamat pelanggan dan checkout online dengan idempotency key untuk mencegah duplikasi pesanan.
- Tracking status pesanan dan persetujuan perubahan harga apabila melewati threshold (`PRICE_CHANGE_APPROVAL_THRESHOLD`, default 10%).

### Admin & kasir
- Role `admin`, `kasir`, dan `customer` dengan otorisasi berbasis policy/middleware serta manajemen staff (khusus `admin`).
- Input pesanan manual **walk-in** (`/admin/orders/walk-in/create`).
- **Pricing server-side & rentang harga**: dukungan layanan kilogram/pcs dengan batas harga minimum–maksimum; harga satuan final dapat disesuaikan dalam rentang layanan saat recalculation.
- State machine pesanan, audit log status & aktivitas, serta unggah lampiran pesanan.
- **Pembayaran & verifikasi**: pencatatan tunai (dengan perhitungan uang diterima dan kembalian), transfer, dan QRIS; mencegah nominal melebihi sisa tagihan atau pembayaran ulang pada pesanan lunas.
- **Modul Kasir & Shift** (`/admin/cashier`): buka/tutup sesi shift kasir (satu shift aktif pada satu waktu), ringkasan harian per metode bayar, ekspektasi kas, selisih kas otomatis, serta daftar transaksi per shift.
- **Cetak Struk Thermal** (`/admin/cashier/orders/{order}/receipt` & `/admin/cashier/settings`):
  - Pengaturan toko & printer khusus admin (lebar kertas 58mm/80mm, catatan header/footer, tampilkan nomor pelanggan/nama kasir, auto-print, nama printer, dan jumlah salinan 1–3).
  - Multi-kanal cetak: browser print, USB/Serial (ESC/POS via Web Serial), Bluetooth Android (RawBT), salin teks struk, unduh `.TXT`, preview ESC/POS, serta pencatatan riwayat cetak ulang.
- **Notifikasi WhatsApp manual**: draf pesan otomatis menyesuaikan metode pemenuhan (`Siap Diambil` vs `Siap Diantar`) dengan log status `prepared/opened/unknown`.
- Manajemen katalog kategori/layanan serta laporan PDF dan Excel dengan rate limiting export.
- **PWA**: cache allowlist melalui Workbox; data privat tidak di-cache.

## Deployment

Repo ini menyediakan dua jalur panduan deployment:

1. **Deploy Gratis (Demo / Tugas / Pribadi)** — lihat [docs/DEPLOY_GRATIS.md](docs/DEPLOY_GRATIS.md)
   - Menggunakan **Render Free Web Service (Docker)** + **TiDB Cloud Starter** (kompatibel MySQL).
   - `Dockerfile` membangun aset frontend Vite di multi-stage build, mengoptimalkan autoloader Composer, dan membatasi worker PHP-FPM (`pm.max_children = 2`, `start/min/max_spare_servers = 1`) agar aman di container **256 MB**.
   - Saat container start, `docker/entrypoint.sh` menjalankan `php artisan app:deploy-init` yang otomatis mengeksekusi migrasi dan seeder awal hanya jika tabel masih kosong (dukungan opsional `RESET_ADMIN_ON_DEPLOY=true` untuk menyamakan ulang akun admin), lalu melakukan caching konfigurasi/route/view dan menjalankan Nginx + PHP-FPM.

2. **Deploy Server Produksi** — lihat [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)
   - Menggunakan **MySQL 8.4 LTS**, reverse proxy HTTPS, Supervisor untuk queue worker, cron scheduler, dan user database non-root dengan hak minimum.

Contoh konfigurasi inti produksi (`.env`):

```dotenv
APP_NAME="Laundry Amalina"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://laundry.example.com
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_CURRENCY=IDR
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laundryku
DB_USERNAME=laundryku
DB_PASSWORD=secret-manager-value
SESSION_SECURE_COOKIE=true
```

> Jangan pernah mengubah `APP_DEBUG` menjadi `true` di produksi atau melakukan commit file `.env` / `APP_KEY` / password.

## Catatan pekerjaan produksi yang masih diperlukan

- Gunakan MySQL 8.4 LTS terkelola atau server produksi khusus (bukan instance free tier yang tidur otomatis).
- Konfigurasi object storage privat (S3/R2/dll.) agar file bukti pembayaran dan lampiran bersifat permanen.
- Konfigurasi SMTP jika ingin mengaktifkan pengiriman email keluar (reset password/notifikasi).
- Konfigurasi queue worker, scheduler, backup terjadwal + uji restore, dan monitoring (Sentry/Nightwatch).
- Tambahkan end-to-end browser test dan lakukan UAT bersama pemilik laundry sebelum go-live penuh.

## Screenshot

### Halaman utama
![Dashboard](docs/screenshot/dashboard.png)

### Katalog layanan
![Katalog layanan](docs/screenshot/katalog.png)

### Pendaftaran akun
![Pendaftaran akun](docs/screenshot/daftar.png)

### Login
![Masuk akun](docs/screenshot/login.png)

### Pesanan admin
![Pesanan admin](docs/screenshot/adm.png)

### Detail pesanan & verifikasi harga
![Detail pesanan dan verifikasi harga](docs/screenshot/detail_order.png)

### Pesanan walk-in
![Pesanan walk-in](docs/screenshot/walk_in.png)

### Kasir & shift
![Kasir dan shift](docs/screenshot/kasir.png)

### Struk thermal
![Struk thermal](docs/screenshot/struk.png)

### Pengaturan struk & printer
![Pengaturan struk dan printer](docs/screenshot/pengaturan_struk.png)

### Laporan
![Laporan](docs/screenshot/lap.png)

### Staff
![Staff](docs/screenshot/staff.png)

### Keamanan
![Antisipasi keamanan](docs/screenshot/antisipasi_keamanan.png)
