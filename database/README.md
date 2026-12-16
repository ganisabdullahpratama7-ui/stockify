# Dokumentasi Database Stockify

## 1. Informasi Database

- Nama database: `stockify_db`
- DBMS: MySQL / MariaDB
- Engine: InnoDB
- Character Set: utf8mb4

## 2. Daftar Tabel

| No. | Tabel         | Fungsi                  |
| --- | ------------- | ----------------------- |
| 1   | users         | Data administrator      |
| 2   | categories    | Data kategori barang    |
| 3   | products      | Data barang             |
| 4   | stock_in      | Transaksi barang masuk  |
| 5   | stock_out     | Transaksi barang keluar |
| 6   | activity_logs | Riwayat aktivitas admin |

## 3. Struktur Tabel

### A. users

| Kolom      | Tipe Data     | Keterangan                  |
| ---------- | ------------- | --------------------------- |
| id         | INT(11)       | Primary Key, Auto Increment |
| username   | VARCHAR(50)   | Username, Unique            |
| password   | VARCHAR(255)  | Password Hash               |
| full_name  | VARCHAR(100)  | Nama lengkap                |
| role       | ENUM('admin') | Role administrator          |
| created_at | TIMESTAMP     | Waktu pembuatan             |

### B. categories

| Kolom         | Tipe Data    | Keterangan                  |
| ------------- | ------------ | --------------------------- |
| id            | INT(11)      | Primary Key, Auto Increment |
| category_name | VARCHAR(100) | Nama kategori               |
| description   | TEXT         | Deskripsi kategori          |
| created_at    | TIMESTAMP    | Waktu pembuatan             |

### C. products

| Kolom         | Tipe Data    | Keterangan                  |
| ------------- | ------------ | --------------------------- |
| id            | INT(11)      | Primary Key, Auto Increment |
| category_id   | INT(11)      | Foreign Key                 |
| product_code  | VARCHAR(30)  | Kode barang, Unique         |
| product_name  | VARCHAR(150) | Nama barang                 |
| stock         | INT(11)      | Jumlah stok                 |
| unit          | VARCHAR(30)  | Satuan barang               |
| minimum_stock | INT(11)      | Batas stok minimum          |
| created_at    | TIMESTAMP    | Waktu pembuatan             |

### D. stock_in

| Kolom            | Tipe Data | Keterangan                  |
| ---------------- | --------- | --------------------------- |
| id               | INT(11)   | Primary Key, Auto Increment |
| product_id       | INT(11)   | Foreign Key                 |
| user_id          | INT(11)   | Foreign Key                 |
| quantity         | INT(11)   | Jumlah barang masuk         |
| description      | TEXT      | Keterangan transaksi        |
| transaction_date | TIMESTAMP | Tanggal transaksi           |

### E. stock_out

| Kolom            | Tipe Data | Keterangan                  |
| ---------------- | --------- | --------------------------- |
| id               | INT(11)   | Primary Key, Auto Increment |
| product_id       | INT(11)   | Foreign Key                 |
| user_id          | INT(11)   | Foreign Key                 |
| quantity         | INT(11)   | Jumlah barang keluar        |
| description      | TEXT      | Keterangan transaksi        |
| transaction_date | TIMESTAMP | Tanggal transaksi           |

### F. activity_logs

| Kolom      | Tipe Data | Keterangan                  |
| ---------- | --------- | --------------------------- |
| id         | INT(11)   | Primary Key, Auto Increment |
| user_id    | INT(11)   | Foreign Key                 |
| activity   | TEXT      | Deskripsi aktivitas         |
| created_at | TIMESTAMP | Waktu aktivitas             |

## 4. Relasi Antar Tabel

1. categories memiliki relasi One-to-Many dengan products.
2. products memiliki relasi One-to-Many dengan stock_in.
3. products memiliki relasi One-to-Many dengan stock_out.
4. users memiliki relasi One-to-Many dengan stock_in.
5. users memiliki relasi One-to-Many dengan stock_out.
6. users memiliki relasi One-to-Many dengan activity_logs.

## 5. Aturan Database

- Setiap barang harus terhubung dengan kategori.
- Kode barang tidak boleh duplikat.
- Setiap transaksi barang masuk terhubung dengan barang dan administrator.
- Setiap transaksi barang keluar terhubung dengan barang dan administrator.
- Setiap aktivitas admin terhubung dengan akun administrator.
- Penghapusan data yang masih direferensikan oleh foreign key dapat ditolak oleh database.

## 6. ERD

```mermaid
erDiagram
    USERS ||--o{ STOCK_IN : records
    USERS ||--o{ STOCK_OUT : records
    USERS ||--o{ ACTIVITY_LOGS : performs
    CATEGORIES ||--o{ PRODUCTS : contains
    PRODUCTS ||--o{ STOCK_IN : receives
    PRODUCTS ||--o{ STOCK_OUT : releases

    USERS {
        int id PK
        varchar username
        varchar password
        varchar full_name
        enum role
        timestamp created_at
    }

    CATEGORIES {
        int id PK
        varchar category_name
        text description
        timestamp created_at
    }

    PRODUCTS {
        int id PK
        int category_id FK
        varchar product_code UK
        varchar product_name
        int stock
        varchar unit
        int minimum_stock
        timestamp created_at
    }

    STOCK_IN {
        int id PK
        int product_id FK
        int user_id FK
        int quantity
        text description
        timestamp transaction_date
    }

    STOCK_OUT {
        int id PK
        int product_id FK
        int user_id FK
        int quantity
        text description
        timestamp transaction_date
    }

    ACTIVITY_LOGS {
        int id PK
        int user_id FK
        text activity
        timestamp created_at
    }
```

## 7. Kesimpulan

Database Stockify terdiri dari enam tabel yang saling terhubung menggunakan Primary Key dan Foreign Key untuk mendukung pengelolaan inventaris, transaksi stok, akun administrator, dan pencatatan aktivitas.
