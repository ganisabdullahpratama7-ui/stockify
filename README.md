# Stockify — Inventory Management System

Stockify adalah aplikasi manajemen inventaris berbasis web yang dikembangkan menggunakan PHP Native dan MySQL. Aplikasi ini membantu administrator mengelola data barang, kategori, transaksi stok, serta laporan inventaris secara terstruktur.

## Fitur Utama

### 1. Authentication
- Login administrator.
- Session management.
- Logout.
- Proteksi halaman menggunakan authentication check.

### 2. Manajemen Kategori
- Tambah kategori.
- Lihat kategori.
- Edit kategori.
- Hapus kategori.

### 3. Manajemen Barang
- Tambah barang.
- Lihat daftar barang.
- Edit barang.
- Hapus barang.
- Pencarian dan filter barang.
- Pagination.
- Notifikasi stok menipis.

### 4. Manajemen Stok
- Pencatatan barang masuk.
- Pencatatan barang keluar.
- Validasi jumlah stok.
- Pembaruan stok otomatis.

### 5. Dashboard
- Statistik inventaris.
- Grafik barang masuk dan keluar.
- Grafik jumlah barang per kategori.
- Ringkasan kondisi inventaris.
- Riwayat transaksi terbaru.
- Aktivitas administrator terbaru.

### 6. Laporan Inventaris
- Filter berdasarkan kategori.
- Filter berdasarkan status stok.
- Export laporan ke Excel.
- Export laporan ke PDF.

### 7. Activity Log
- Pencatatan aktivitas administrator.
- Riwayat aktivitas sistem.

## Teknologi yang Digunakan

- PHP Native
- MySQL
- HTML5
- CSS3
- JavaScript
- Chart.js
- PhpSpreadsheet
- Dompdf
- Composer

## Struktur Project

```text
stockify/
├── assets/
│   ├── css/
│   ├── images/
│   └── js/
├── auth/
├── config/
├── includes/
├── pages/
│   ├── categories/
│   ├── products/
│   ├── reports/
│   ├── stock-in/
│   ├── stock-out/
│   ├── transactions/
│   └── dashboard.php
├── vendor/
├── composer.json
├── composer.lock
├── index.php
└── README.md
```

## Persyaratan Sistem

- PHP 8.2 atau lebih baru.
- MySQL atau MariaDB.
- Apache Web Server.
- Composer.
- Browser modern.

## Instalasi

1. Install XAMPP.
2. Salin folder project ke direktori `htdocs`.
3. Jalankan Apache dan MySQL.
4. Buat database bernama `stockify_db`.
5. Import database Stockify melalui phpMyAdmin.
6. Sesuaikan konfigurasi database pada `config/koneksi.php`.
7. Jalankan perintah berikut di terminal project jika dependency belum tersedia:

```bash
composer install
```

8. Buka browser dan akses:

```text
http://localhost/stockify/
```

## Database

Nama database:

`stockify_db`

Database digunakan untuk menyimpan:
- Data administrator.
- Data kategori.
- Data barang.
- Transaksi barang masuk.
- Transaksi barang keluar.
- Riwayat aktivitas administrator.

## Catatan Keamanan

- Jangan mengunggah password database ke repository publik.
- Jangan mengunggah file konfigurasi yang berisi kredensial asli.
- Gunakan prepared statements untuk query yang menerima input pengguna.
- Pastikan session authentication aktif pada halaman internal.

## Developer

**Stockify — Inventory Management System**

Dikembangkan sebagai project pembelajaran dan portofolio web development menggunakan PHP Native dan MySQL.