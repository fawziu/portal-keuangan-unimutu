# Panduan Hosting Permanen 24/7 — Portal Keuangan UNIMUTU

Aplikasi ini sudah dilengkapi konfigurasi Docker (`Dockerfile`, `docker/start.sh`) dan blueprint `render.yaml` sehingga tetap **online 24/7 walaupun laptop Anda dimatikan**.

---

## Opsi 1 (Gratis & Tercepat): Deploy ke Render.com

### Langkah 1 — Upload Proyek ke GitHub
1. Buat repository baru di GitHub (misalnya `portal-keuangan-unimutu`, pilih **Private** atau Public).
2. Buka PowerShell di folder `d:\laragon\www\keuangan`, lalu jalankan:
   ```powershell
   git remote add origin https://github.com/USERNAME_ANDA/portal-keuangan-unimutu.git
   git push -u origin main
   ```

### Langkah 2 — Deploy Otomatis 1-Klik di Render
1. Daftar / masuk ke [https://render.com](https://render.com) menggunakan akun GitHub Anda.
2. Klik **New +** → **Blueprint**.
3. Pilih repository `portal-keuangan-unimutu`.
4. Render akan otomatis membaca `render.yaml`, membuat **PostgreSQL Database** gratis + **Web Service Docker**, menjalankan `php artisan migrate --force` dan `php artisan db:seed --force`.
5. Setelah status menjadi **Live**, buka URL `https://portal-keuangan-unimutu.onrender.com` (atau URL yang diberikan Render).
6. Masuk dengan akun Bendahara:
   - Email: `bendahara@umtb.ac.id`
   - Kata sandi: `password` *(segera ganti kata sandi melalui menu Manajemen Akun Bendahara atau ubah password setelah online)*.

> **Catatan Paket Gratis Render**: Layanan gratis Render tidur (*sleep*) jika 15 menit tidak ada pengunjung dan butuh ~30 detik untuk bangun saat dibuka kembali. Untuk aktif tanpa jeda bangun, gunakan paket berbayar Render/Railway atau VPS.

---

## Opsi 2: Railway.app (MySQL + Laravel, Tanpa Sleep)
1. Daftar / login ke [https://railway.app](https://railway.app) via GitHub.
2. Klik **New Project** → **Deploy from GitHub repo** → pilih `portal-keuangan-unimutu`.
3. Tambahkan service **MySQL** di dalam project yang sama.
4. Di tab **Variables** pada service Laravel, hubungkan variable MySQL (`DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) serta:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_LOCALE=id`
   - `APP_TIMEZONE=Asia/Jayapura`
   - `SESSION_DRIVER=database`
   - `CACHE_STORE=database`
5. Railway otomatis build menggunakan `Dockerfile` dan menjalankan migrasi + seeder.

---

## Opsi 3: Hosting cPanel / VPS Kampus UNIMUTU
1. Upload seluruh file proyek (kecuali `tools/`, `.git/`, dan `tests/`) ke folder di server/hosting, arahkan **DocumentRoot** domain/subdomain ke folder `public/`.
2. Buat database MySQL di cPanel, lalu isi `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`, `DB_*`).
3. Jalankan:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force
   php artisan storage:link
   php artisan optimize
   ```
