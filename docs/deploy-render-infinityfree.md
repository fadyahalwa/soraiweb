# Panduan Deploy SORAIWEB: Render Free (+ TiDB Cloud) & InfinityFree

Dokumen ini memandu langkah deploy **SORAIWEB Internal Hub** (Laravel 12 + MySQL 8.0+ / MariaDB / TiDB Cloud) ke dua target gratis: **Render Free** (direkomendasikan dari keduanya) dan **InfinityFree**.

---

## Opsi 1 (Direkomendasikan): Render Free (Docker) + TiDB Cloud Starter

Kombinasi ini paling rapi karena mendukung **auto-deploy dari GitHub**, PHP 8.3 penuh, document root aman di `public/`, serta database MySQL-compatible gratis **5 GiB** tanpa kartu kredit.

### Langkah 1: Siapkan Database di TiDB Cloud Starter
1. Daftar gratis di [TiDB Cloud](https://tidbcloud.com/) dan buat cluster **Starter (Serverless)**.
2. Pilih region terdekat (mis. Singapore `ap-southeast-1`).
3. Pada menu **Connect**, catat:
   - `DB_HOST` (host endpoint publik)
   - `DB_PORT` (umumnya `4000`)
   - `DB_USERNAME` (format prefix + `.root`)
   - `DB_PASSWORD` (klik *Generate Password* dan simpan aman)
4. Buka **SQL Editor** pada database yang dipilih (mis. `test` atau database baru `soraiweb`), lalu jalankan isi file [database/schema_hosting.sql](../database/schema_hosting.sql) (file ini sudah bersih dari `CREATE DATABASE` / `USE`).

### Langkah 2: Generate `APP_KEY` Lokal
Di terminal komputer Anda:
```bat
php artisan key:generate --show
```
Salin hasilnya (`base64:...`) untuk dimasukkan ke Environment Variables Render.

### Langkah 3: Deploy ke Render Free
1. Buka [Render Dashboard](https://dashboard.render.com/) -> **New +** -> **Blueprint** (membaca otomatis [render.yaml](../render.yaml)) atau **Web Service** -> pilih repo `fadyahalwa/soraiweb` dengan runtime **Docker** dan plan **Free**.
2. Isi seluruh Environment Variables berikut (yang bertanda `sync: false` di `render.yaml`):
   - `APP_KEY`: hasil `base64:...` dari Langkah 2
   - `APP_URL`: `https://<nama-service>.onrender.com`
   - `DB_HOST`: host TiDB Cloud Anda
   - `DB_PORT`: `4000`
   - `DB_DATABASE`: nama database di TiDB Cloud
   - `DB_USERNAME`: username TiDB Cloud
   - `DB_PASSWORD`: password TiDB Cloud
   - `MYSQL_ATTR_SSL_CA`: `/etc/ssl/certs/ca-certificates.crt` (sudah diset otomatis oleh `render.yaml`)
3. Klik **Create Web Service** dan tunggu proses build Docker selesai hingga status **Live** (health check `/up` hijau).

### Langkah 4: Isi Data Master & Buat Akun Founder Awal
Untuk menjalankan seeder master pertama kali secara otomatis, ubah sementara env var `RUN_SEED_ON_BOOT` menjadi `true`, lakukan **Manual Deploy**, lalu kembalikan ke `false` setelah sukses.

Untuk membuat akun founder/admin awal tanpa SSH, jalankan perintah CLI dari komputer lokal yang diarahkan sementara ke kredensial TiDB Cloud (menggunakan `.env` lokal atau variabel environment sementara, jangan commit ke Git):
```bat
php artisan sorai:create-user founder@domain-anda.com --name="Founder Utama" --role=founder
```
Atau buat `password_hash` bcrypt dari PHP lokal (`password_hash('KataSandiKuat', PASSWORD_BCRYPT)`) lalu jalankan `INSERT INTO users (...)` di SQL Editor TiDB.

### Catatan Batasan Render Free
- **Sleep otomatis:** setelah 15 menit tidak ada trafik, container tidur dan butuh sekitar 30 sampai 50 detik saat pertama dibuka lagi.
- **Disk sementara (ephemeral):** file upload di `storage/documents`, `storage/project_files`, `storage/brand_assets`, dan `public/uploads/avatars` akan hilang ketika service restart/redeploy. Jika butuh menyimpan dokumen permanen, pindahkan disk upload ke object storage seperti **Cloudflare R2** (10 GB gratis).
- **Session file:** pengguna perlu login ulang setiap container restart/redeploy.

---

## Opsi 2: InfinityFree (FTP ke `htdocs/`)

InfinityFree tidak menyediakan SSH dan mengunci document root di `htdocs/`. Gunakan opsi ini **hanya untuk demo/testing** atau jika benar-benar tidak memakai Render.

### Langkah 1: Build Produksi di Komputer Lokal
Di folder `c:\SoraiWeb` (backup dulu folder `vendor/` jika Anda masih sering menjalankan `php artisan test` di lokal):
```bat
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

### Langkah 2: Buat Database & Impor Skema di InfinityFree
1. Buka Control Panel InfinityFree -> **MySQL Databases** -> buat database baru.
2. Catat: `MySQL Hostname`, `MySQL Username`, `MySQL Password`, dan `MySQL Database Name`.
3. Buka **phpMyAdmin** pada database tersebut -> **Import** -> unggah [database/schema_hosting.sql](../database/schema_hosting.sql).
4. Pastikan tabel `roles` sudah terisi (bila belum, impor blok `INSERT` data master dari `database/schema.sql` atau jalankan `php artisan db:seed` via koneksi lokal bila diizinkan). Untuk akun founder awal, masukkan 1 baris ke tabel `users` dengan `password_hash` hasil `password_hash(..., PASSWORD_BCRYPT)`.

### Langkah 3: Siapkan `.env` Produksi
Salin `.env.example` menjadi `.env` (jangan pernah commit `.env` ke Git) lalu isi:
```env
APP_NAME="SORAIWEB Internal Hub"
APP_ENV=production
APP_KEY=base64:...
APP_DEBUG=false
APP_URL=https://domain-anda.infinityfreeapp.com
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=sqlXXX.infinityfree.com
DB_PORT=3306
DB_DATABASE=if0_XXXXXXXX_soraiweb
DB_USERNAME=if0_XXXXXXXX
DB_PASSWORD=password_db_anda

SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
CACHE_STORE=file
QUEUE_CONNECTION=sync
```
*(Jika domain masih `http://` tanpa SSL, set sementara `SESSION_SECURE_COOKIE=false` hingga SSL aktif.)*

### Langkah 4: Unggah ke `htdocs/` via FileZilla
1. Unggah seluruh file project **kecuali**: `node_modules/`, `.git/`, `.github/`, `tests/`, `legacy/`, `deploy/`, `docker/`, `soraiweb-internal-management-dashboard.zip`, dan `soraiweb_erd.sql`.
2. Pastikan folder `public/build/` dan `vendor/` ikut terunggah utuh.
3. Salin file [deploy/infinityfree/.htaccess](../deploy/infinityfree/.htaccess) menjadi file **`htdocs/.htaccess`** (sejajar dengan folder `public/`).
4. Pastikan folder `storage/framework/sessions`, `storage/framework/views`, `storage/framework/cache/data`, `storage/logs`, `storage/documents`, `storage/project_files`, `storage/brand_assets`, dan `public/uploads/avatars` ada di server dan writable (`755`).

### Langkah 5: Verifikasi Keamanan Wajib (Wajib!)
Setelah situs online, buka 2 URL ini di browser (mode incognito):
1. `https://domain-anda.infinityfreeapp.com/.env` -> **wajib 403 Forbidden atau 404 Not Found**.
2. `https://domain-anda.infinityfreeapp.com/storage/logs/laravel.log` -> **wajib 403 Forbidden atau 404 Not Found**.

Jika salah satu dari dua URL di atas menampilkan isi file, **segera hapus `.env` dari server** dan perbaiki aturan `htdocs/.htaccess` sebelum digunakan.

### Catatan Batasan InfinityFree
- Folder `vendor/` Laravel 12 memakan banyak inode (batas akun gratis sekitar 30.000 file) dan unggahan FTP membutuhkan waktu lama.
- Jangan menaruh dokumen legal/NDA sensitif perusahaan di hosting gratis tanpa isolasi root `public/` dan backup otomatis.
- Setelah selesai membuat paket FTP lokal, jalankan kembali `composer install` di lokal agar `phpunit` dan `faker` tersedia lagi untuk pengujian.
