# SORAIWEB Internal Hub

Sistem manajemen internal perusahaan **SORAIWEB** berbasis **Laravel 12**, **Blade**, **Tailwind CSS v4**, **Alpine.js**, dan **MySQL 8.0+** (`soraiweb_erd`, 53 tabel). Antarmuka mengikuti spesifikasi **Soraistudio `DESIGN.md` v1.1** (Warm Ivory `#F2EFE8` default + toggle Obsidian `#171717`, self-hosted `.woff2` fonts).

## Modul Utama (8 Modul)
1. **Dashboard:** 3-column bento (Skor Fokus, Fokus Utama, Kesehatan Proyek, KPI 2x2, Heatmap Aktivitas 15 Minggu, Timeline Mendatang, Preview Proyek), saldo kas, dan grafik arus kas bulanan.
2. **Keuangan & Pembukuan** *(khusus `super_admin`, `founder`, `admin`)*: Pemasukan, pengeluaran, jurnal transaksi + koreksi jurnal pembalik, invoice multi-item + cetak PDF, pembayaran otomatis ke buku besar, tagihan vendor, realisasi anggaran, keuangan proyek, modal founder, dana cadangan, aset, dan laba rugi.
3. **Proyek & Operasional:** Kanban Board + Inspector Drawer, daftar proyek, anggota proyek, tugas & subtask, komentar, revisi, file dokumentasi (RBAC-checked download), dan evaluasi proyek.
4. **Layanan Klien & CRM:** Daftar klien + detail 360° drawer, kontak, komunikasi & jadwal follow-up, permintaan layanan, katalog & paket, proposal multi-item + cetak PDF, kontrak, dan feedback/komplain.
5. **Founder & Payroll** *(khusus `super_admin`, `founder`)*: Data founder, karyawan, divisi & jabatan, pembagian tugas, kepemilikan & modal, bagi hasil 1/3 dengan approval & re-draft, serta penggajian (bonus/potongan & pembayaran slip).
6. **Wiki Legal:** Repositori dokumen & kategori dengan kontrol `access_level`.
7. **Brand:** Identitas perusahaan, logo & variasi, palet warna, tipografi, brand guideline, dan arsip template/aset.
8. **Pengaturan:** Profil perusahaan, akun & ganti kata sandi, manajemen pengguna, matriks RBAC (`roles`/`permissions`/`role_permissions`), dan riwayat notifikasi.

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
C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe artisan serve
```
Buka `http://127.0.0.1:8000` di browser.

## Pengujian
```bat
C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe artisan test --filter=SoraiwebHubTest
```
Test suite menggunakan `DatabaseTransactions` terhadap `soraiweb_erd` (tidak pernah menjalankan `RefreshDatabase` / menghapus data).
