# Deploy Gratis Laundry Amalina (GitHub + Render + TiDB Cloud Starter)

Panduan ini untuk menaruh Laundry Amalina online gratisan dengan kode dari repo GitHub:

- **Aplikasi**: [Render](https://render.com) Free Web Service (Docker)
- **Database**: [TiDB Cloud Starter](https://tidbcloud.com) (gratis, kompatibel MySQL)
- **Repo**: GitHub (`Navora127/laundry_amalina`, branch `main`)

Repo sudah dilengkapi `Dockerfile`, `docker/nginx.conf`, `docker/php.ini`, `docker/entrypoint.sh`, `.dockerignore`, dan perintah `app:deploy-init`. Saat container pertama kali jalan, aplikasi otomatis:

1. menjalankan migrasi database,
2. mengisi data awal (pengaturan, katalog, template WA, akun admin) jika tabel masih kosong,
3. membuat `public/storage` dan cache Laravel,
4. menjalankan Nginx + PHP-FPM di port yang diberikan Render.

> Ini cocok untuk demo/tugas/proyek pribadi. Untuk produksi serius, baca bagian **Batasan Free Tier** di bawah.

---

## 0. Soal keamanan data

- GitHub hanya menyimpan **kode**. File `.env` ada di `.gitignore`, jadi password lokal tidak ikut ter-push.
- Database lokal di laptop **tidak otomatis pindah**. Aplikasi online memakai database baru di TiDB Cloud.
- Semua rahasia (password DB, `APP_KEY`, password admin) diisi di **Environment Variables Render**, bukan di repo.
- Data yang diinput di aplikasi online tersimpan di TiDB Cloud, bukan di database lokal.
- Jangan pernah commit `.env`, password, atau `APP_KEY` ke GitHub.

---

## 1. Push kode ke GitHub

Dari PowerShell di folder project:

```powershell
cd C:\Projects\LaundryKu
git status
git add .
git commit -m "chore: siapkan deploy gratis (Docker + Render + TiDB)"
git push origin main
```

Pastikan `.env` tidak muncul di daftar file yang di-commit. Tunggu GitHub Actions (CI) selesai; kalau merah, cek tab **Actions** sebelum lanjut deploy.

---

## 2. Buat database gratis di TiDB Cloud Starter

1. Buka <https://tidbcloud.com> lalu sign up / login (tidak perlu kartu kredit).
2. Klik **Create Instance** / **Starter**, pilih region terdekat: **Singapore** (atau Tokyo).
3. Simpan **root password** yang kamu buat (gunakan password kuat).
4. Setelah instance aktif, buat database `laundryku`. Buka **SQL Editor** / **Chat2Query** di console lalu jalankan:

   ```sql
   CREATE DATABASE laundryku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

   Kalau kesulitan membuat database baru, boleh pakai database bawaan `test` (isi `DB_DATABASE=test`).
5. Klik **Connect** → pilih **Public Endpoint**, lalu catat:
   - **Host** (contoh: `gateway01.ap-southeast-1.prod.aws.tidbcloud.com`)
   - **Port**: `4000`
   - **Username**: `<prefix>.root`
   - **Password**: root password tadi
6. Buka menu **Networking / Firewall / IP Access List**, izinkan akses publik: tambahkan `0.0.0.0/0`.
   - Render free memakai IP keluar yang berubah-ubah, jadi allowlist `0.0.0.0/0` adalah pilihan paling gampang.
   - Koneksi dari aplikasi wajib TLS; kita atur lewat `MYSQL_ATTR_SSL_CA`.

---

## 3. Buat APP_KEY baru

Jalankan di folder project (pakai PHP 8.4):

```powershell
& 'C:\Users\user\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe' artisan key:generate --show
```

Salin hasilnya (diawali `base64:...`). Ini dipakai untuk `APP_KEY` di Render. Jangan pakai/ganti `APP_KEY` setelah aplikasi online berisi data.

---

## 4. Deploy ke Render

1. Buka <https://dashboard.render.com>, sign up/login pakai **GitHub**.
2. Klik **New +** → **Web Service** → pilih/authorize repo `Navora127/laundry_amalina`.
3. Isi konfigurasi:
   - **Name**: misal `laundryku` (URL jadi `https://laundryku.onrender.com`; kalau sudah dipakai, Render menambah akhiran acak, catat URL finalnya)
   - **Region**: **Singapore**
   - **Branch**: `main`
   - **Root Directory**: kosongkan
   - **Runtime/Language**: **Docker** (Render mendeteksi otomatis dari `Dockerfile`)
   - **Instance Type**: **Free**
   - **Health Check Path**: `/up` (ada di bagian Advanced)
   - **Auto-Deploy**: Yes / On Commit
4. Tambahkan **Environment Variables**. Klik **Add from .env** lalu tempel template berikut dan isi bagian `...`:

```env
APP_NAME="Laundry Amalina"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...
APP_URL=https://laundryku.onrender.com
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_CURRENCY=IDR
LOG_CHANNEL=stderr
LOG_LEVEL=warning
DB_CONNECTION=mysql
DB_HOST=...
DB_PORT=4000
DB_DATABASE=laundryku
DB_USERNAME=...
DB_PASSWORD=...
MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
TRUSTED_PROXIES=*
ADMIN_NAME="Admin Laundry Amalina"
ADMIN_EMAIL=...
ADMIN_PASSWORD=...
```

Catatan:
- `APP_URL` harus sama dengan URL Render final dan memakai `https://`.
- `ADMIN_EMAIL` dan `ADMIN_PASSWORD` menentukan akun admin awal. Password harus kuat (minimal 12 karakter, campur huruf besar/kecil, angka, simbol). Jangan pakai password lokal.
- `DB_USERNAME` harus lengkap dengan prefix, contoh `3pTAoNNegb47Uc8.root`.
- `MYSQL_ATTR_SSL_CA` sudah benar untuk container Linux kita.

5. Klik **Create Web Service**. Build pertama sekitar 5–10 menit (compile ekstensi PHP + frontend Vite). Pantau tab **Logs**.
6. Setelah status **Live**, buka:
   - `https://<url-render-kamu>/up` → harus muncul sehat (HTTP 200)
   - `https://<url-render-kamu>/login` → login admin dengan `ADMIN_EMAIL` + `ADMIN_PASSWORD`
   - Setelah login, buka `/admin/dashboard`.

Kalau nama service/URL ternyata berbeda dari `APP_URL`, ubah `APP_URL` di tab **Environment**, simpan, lalu klik **Manual Deploy → Deploy latest commit**.

### Lupa / mau reset password admin

Tambahkan env `RESET_ADMIN_ON_DEPLOY=true`, lalu **Manual Deploy**. Saat boot, `AdminSeeder` akan menyamakan admin sesuai `ADMIN_EMAIL`/`ADMIN_PASSWORD`. Setelah berhasil login, hapus lagi env `RESET_ADMIN_ON_DEPLOY` (atau set `false`) supaya password tidak di-reset setiap restart.

---

## 5. Update kode berikutnya

```powershell
git add .
git commit -m "update fitur"
git push origin main
```

Render otomatis build & deploy ulang. Database tetap; migrasi baru dijalankan otomatis saat container start. Jangan ubah `APP_KEY` sembarangan.

---

## 6. Batasan Free Tier (penting)

- **Render Free**: service tidur (spin down) setelah ±15 menit tanpa trafik. Request pertama setelah tidur bisa lambat ±30–60 detik. Cocok untuk demo, bukan untuk produksi ramai.
- **Upload file tidak permanen**: bukti pembayaran/foto yang diupload tersimpan di disk container Render Free yang bersifat sementara dan bisa hilang saat restart/redeploy. Untuk permanen perlu object storage (S3/Cloudflare R2/Supabase Storage) — bisa ditambahkan nanti.
- **Database**: TiDB Starter gratis (kuota ±5 GiB). Backup terbatas; untuk data penting lakukan export manual sesekali. TiDB kompatibel MySQL, tapi bukan MySQL asli.
- **Email**: belum ada email keluar (`MAIL_MAILER=log`), jadi verifikasi email pelanggan tidak terkirim. Akun admin hasil seeder sudah terverifikasi.
- **Queue/scheduler**: `QUEUE_CONNECTION=sync`; aplikasi saat ini tidak butuh worker/background job.
- **Tidak ada SSH/shell** di Render Free. Karena itu migrasi + seed awal dilakukan otomatis oleh `entrypoint` (`app:deploy-init`).
- Kalau nanti mau serius produksi: pindah ke layanan berbayar, pasang object storage, email, backup rutin, dan monitoring.

---

## 7. Troubleshooting

| Masalah | Penyebab & solusi |
|---|---|
| Deploy gagal di tahap build | Cek **Logs**. Pastikan `Dockerfile`, `docker/`, `.dockerignore`, `routes/console.php` sudah ter-push. |
| Log: `APP_KEY belum diatur` | Isi `APP_KEY` di Environment Variables Render (bagian 3), lalu redeploy. |
| Error koneksi database / timeout | Cek `DB_HOST`, `DB_PORT=4000`, username `<prefix>.root`, password, database sudah dibuat, IP allowlist `0.0.0.0/0`, dan instance TiDB statusnya Active. |
| Halaman 500 | Buka **Logs** Render (channel `stderr`). Biasanya karena env belum lengkap atau kredensial DB salah. |
| Login admin gagal | Cek `ADMIN_EMAIL`/`ADMIN_PASSWORD`. Set `RESET_ADMIN_ON_DEPLOY=true` → Manual Deploy → login → hapus flag tersebut. |
| Perubahan kode tidak muncul | Pastikan sudah `git push origin main`, cek deploy terbaru di Render, lalu hard refresh/clear site data PWA di browser. |
| URL aset / redirect salah | Pastikan `APP_URL` sama persis dengan URL `https://...onrender.com` final. |
