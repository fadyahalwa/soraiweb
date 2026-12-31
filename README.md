# SORAIWEB Internal Hub

Sistem manajemen internal perusahaan **SORAIWEB** berbasis **Laravel 12**, **Blade**, **Tailwind CSS v4**, **Alpine.js**, dan **MySQL 8.0+** (`soraiweb_erd`, 53 tabel). Antarmuka mengikuti spesifikasi **Soraistudio `DESIGN.md` v1.1** (Warm Ivory `#F2EFE8` default + toggle Obsidian `#171717`, self-hosted `.woff2` fonts).

## Modul Utama (7 Menu Navigasi)
1. **Dashboard:** 3-column bento (Skor Fokus, Fokus Utama, Kesehatan Proyek, KPI 2x2, Heatmap Aktivitas 15 Minggu, Timeline Mendatang, Preview Proyek), saldo kas, dan grafik arus kas bulanan.
2. **Proyek:** Board Kanban + Daftar Proyek + Inspector detail (Anggota, Tugas & Subtask, Komentar, Revisi, File dokumentasi RBAC-checked, Evaluasi), serta halaman Semua Tugas lintas proyek.
3. **Klien & CRM:** Direktori Klien (+ detail 360° drawer, Kontak, Komunikasi, Feedback), Penawaran & Kontrak (Permintaan Layanan, Proposal multi-item + cetak PDF, Kontrak), dan Katalog Layanan.
4. **Keuangan** *(khusus `super_admin`, `founder`, `admin`)*: Buku Besar (transaksi, filter tipe, koreksi jurnal pembalik, kategori), Tagihan (invoice multi-item + cetak PDF, tagihan vendor, pembayaran), Anggaran & Aset (realisasi anggaran, keuangan proyek, dana cadangan, aset), dan Laba Rugi.
5. **Tim & Payroll** *(khusus `super_admin`, `founder`)*: Tim & Struktur (founder, karyawan, divisi & jabatan, beban tugas), Modal & Bagi Hasil (kepemilikan, setoran modal, bagi hasil 1/3 dual-approval), dan Penggajian (periode payroll, edit bonus/potongan, pembayaran slip).
6. **Wiki & Brand:** Wiki Legal (repositori dokumen & kategori dengan kontrol `access_level`) dan Brand Kit (identitas, variasi logo, palet warna, tipografi, panduan brand, dan template/aset dengan ubah/hapus/unduh).
7. **Pengaturan:** Profil perusahaan, akun & ganti kata sandi, manajemen pengguna (tambah, ubah role, aktif/nonaktif, reset sandi), matriks RBAC, dan riwayat notifikasi.

## Prasyarat Lokal (Windows / Laragon)
- PHP **8.3+** dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `intl`, `bcmath`, `zip`
- MySQL **8.0+** (Laragon default `127.0.0.1:3306`, DB `soraiweb_erd`)
- Composer & Node.js 18+

## Instalasi & Menjalankan (Command Prompt `cmd.exe`)
```bat
copy .env.example .env
composer install
npm install
npm run build
php artisan key:generate
mysql -u root < database\schema.sql
php artisan db:seed
php artisan sorai:create-user founder@soraiweb.com --name="Founder Utama" --role=founder
C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe artisan serve
```
Buka `http://127.0.0.1:8000` di browser.

Untuk reset kata sandi akun yang sudah ada:
```bat
php artisan sorai:create-user founder@soraiweb.com --reset-password
```

## Checklist Deploy Produksi
- Set `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda.com`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, dan `TRUSTED_PROXIES` (IP reverse proxy atau `*` bila di balik Nginx/Cloudflare).
- Pastikan folder upload bersifat persisten dan ikut dicadangkan bersama MySQL:
  - `storage/documents`
  - `storage/project_files`
  - `storage/brand_assets`
  - `public/uploads/avatars`
- Jalankan optimasi setelah deploy:
  ```bash
  composer install --no-dev --optimize-autoloader
  npm ci && npm run build
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache
  ```
- Aplikasi sudah menyertakan HTTP security headers (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, dan `Strict-Transport-Security` pada koneksi HTTPS).

## Pengujian
```bat
C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe artisan test --filter=SoraiwebHubTest
```
Test suite menggunakan `DatabaseTransactions` terhadap `soraiweb_erd` (tidak pernah menjalankan `RefreshDatabase` / menghapus data).
