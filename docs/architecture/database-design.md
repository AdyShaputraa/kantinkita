# Desain Database

Target: MySQL 8.4, Laravel 13 migration + Eloquent. Basis: ERD & kamus data laporan (Gambar 5, Tabel 14–19) dengan koreksi yang didokumentasikan (`requirements-reconciliation.md`).

Keputusan final (matriks FK, inventaris index, dependency migration, algoritma konkurensi) ada di `schema-finalization.md` dan menjadi acuan DDL pada #7, #13, #18.

## 1. Keputusan Skema

| # | Perubahan dari laporan | Alasan |
|---|---|---|
| 1 | `orders.user_id` **nullable** | Walk-in tidak punya akun (C-03, D-004) |
| 2 | Tambah `orders.nama_pemesan` | Nama pelanggan walk-in harus tercatat (wireframe "Rina (Walk)") |
| 3 | Tambah `orders.tipe_pesanan` (`online`/`walk_in`) | Membedakan jalur pesanan & memudahkan otorisasi/laporan |
| 4 | `orders.kasir_id` nullable | Pesanan online dibuat sendiri pemesan |
| 5 | `status_ketersediaan` **tidak disimpan** | Turunan dari `aktif` + `stok` (D-012) |
| 6 | `payments.order_id` **unique NOT NULL** | Relasi 1:1 wajib (C-05, D-006) |
| 7 | `order_status_logs.status_lama` nullable | Log awal tidak punya status sebelumnya (D-009) |
| 8 | Nama tabel `order_items` | Konsistensi ERD (D-019) |
| 9 | Nama kolom tetap bahasa Indonesia | Agar selaras dengan kamus data laporan |
| 10 | Kolom framework Laravel (`id`, `created_at`, `updated_at`) menggantikan `user_id`/`order_id` sebagai PK | Konvensi Eloquent; mapping tersedia di §5 |

Tidak ada tabel baru. Tidak ada tabel kategori (D-013).

## 2. ERD (Mermaid)

```mermaid
erDiagram
    USERS ||--o{ ORDERS : "membuat (pemesan)"
    USERS ||--o{ ORDERS : "melayani (kasir)"
    MENU_ITEMS ||--o{ ORDER_ITEMS : "terdapat dalam"
    ORDERS ||--|{ ORDER_ITEMS : "memiliki detail"
    ORDERS ||--|| PAYMENTS : "memiliki pembayaran"
    ORDERS ||--o{ ORDER_STATUS_LOGS : "memiliki riwayat"
    USERS ||--o{ ORDER_STATUS_LOGS : "melakukan perubahan"

    USERS {
        bigint id PK
        string nama_lengkap
        string username UK
        string email "nullable, UK"
        string google_id "nullable, UK"
        string password "nullable"
        string role "pemesan|kasir|dapur"
        string no_kontak "nullable"
        timestamp created_at
        timestamp updated_at
    }

    MENU_ITEMS {
        bigint id PK
        string nama_menu
        string kategori "makanan_utama|camilan|minuman"
        decimal harga "10,2 unsigned"
        int stok "unsigned"
        boolean aktif
        timestamp created_at
        timestamp updated_at
    }

    ORDERS {
        bigint id PK
        string kode_pesanan UK
        bigint user_id FK "nullable"
        bigint kasir_id FK "nullable"
        string nama_pemesan
        string tipe_pesanan "online|walk_in"
        decimal total_harga "12,2"
        string status_pesanan
        text catatan_pesanan "nullable"
        timestamp created_at
        timestamp updated_at
    }

    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK
        bigint menu_id FK
        int jumlah "unsigned"
        decimal harga_satuan "10,2 snapshot"
        decimal subtotal "12,2"
        timestamp created_at
        timestamp updated_at
    }

    PAYMENTS {
        bigint id PK
        bigint order_id FK "UK"
        string metode_bayar "tunai|qris|transfer"
        string status_bayar "menunggu|lunas|dibatalkan"
        timestamp waktu_bayar "nullable"
        timestamp created_at
        timestamp updated_at
    }

    ORDER_STATUS_LOGS {
        bigint id PK
        bigint order_id FK
        bigint user_id FK
        string status_lama "nullable"
        string status_baru
        timestamp created_at
    }
```

## 3. Spesifikasi Tabel

### 3.1 `users`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED PK AI | no | — | PK |
| `nama_lengkap` | VARCHAR(100) | no | — | Nama tampil |
| `username` | VARCHAR(50) UNIQUE | no | — | Login |
| `email` | VARCHAR(255) UNIQUE | yes | NULL | Dari Google; boleh NULL untuk akun staf |
| `google_id` | VARCHAR(255) UNIQUE | yes | NULL | ID Google; NULL untuk akun non-Google |
| `password` | VARCHAR(255) | **yes** | NULL | Hash; NULL untuk akun Google-only |
| `role` | VARCHAR(20) | no | `pemesan` | `pemesan`/`kasir`/`dapur` |
| `no_kontak` | VARCHAR(20) | yes | NULL | Opsional |
| `remember_token` | VARCHAR(100) | yes | NULL | Laravel |
| `created_at`/`updated_at` | TIMESTAMP | yes | NULL | Laravel |

Index: `username` unique, `email` unique, `google_id` unique. Tidak ada reset password mandiri (D-018, D-029).

### 3.2 `menu_items`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED PK AI | no | — | PK |
| `nama_menu` | VARCHAR(100) | no | — | Nama menu |
| `kategori` | VARCHAR(30) | no | — | Enum tetap |
| `harga` | DECIMAL(10,2) UNSIGNED | no | — | Rupiah |
| `stok` | INT UNSIGNED | no | 0 | Porsi tersedia |
| `aktif` | BOOLEAN (TINYINT 1) | no | 1 | Nonaktif ≠ hapus |
| `created_at`/`updated_at` | TIMESTAMP | yes | NULL | — |

Index: `(aktif, kategori)` untuk katalog; `nama_menu` untuk pencarian.

### 3.3 `orders`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED PK AI | no | — | PK |
| `kode_pesanan` | VARCHAR(30) UNIQUE | no | — | `KNT-YYYYMMDD-XXX` |
| `user_id` | BIGINT UNSIGNED FK → users.id | **yes** | NULL | NULL untuk walk-in |
| `kasir_id` | BIGINT UNSIGNED FK → users.id | yes | NULL | Wajib untuk walk-in |
| `nama_pemesan` | VARCHAR(100) | no | — | Snapshot nama |
| `tipe_pesanan` | VARCHAR(10) | no | `online` | `online`/`walk_in` |
| `total_harga` | DECIMAL(12,2) UNSIGNED | no | 0 | Σ subtotal |
| `status_pesanan` | VARCHAR(25) | no | `menunggu_konfirmasi` | D-008 |
| `catatan_pesanan` | TEXT | yes | NULL | Catatan pemesan |
| `created_at`/`updated_at` | TIMESTAMP | yes | NULL | `created_at` = tanggal pesanan |

Index: `(user_id, created_at)` untuk riwayat pemesan, `(status_pesanan, created_at)` untuk antrean & laporan, `created_at` untuk filter tanggal, `kasir_id`, unique `kode_pesanan`. Rincian lengkap di `schema-finalization.md` §3.
FK: `user_id` `nullOnDelete`, `kasir_id` `nullOnDelete`.

### 3.4 `order_items`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED PK AI | no | — | PK |
| `order_id` | BIGINT UNSIGNED FK → orders.id | no | — | Cascade |
| `menu_id` | BIGINT UNSIGNED FK → menu_items.id | no | — | Restrict |
| `jumlah` | INT UNSIGNED | no | — | Porsi |
| `harga_satuan` | DECIMAL(10,2) UNSIGNED | no | — | Snapshot (BR-017) |
| `subtotal` | DECIMAL(12,2) UNSIGNED | no | — | jumlah × harga_satuan |
| `created_at`/`updated_at` | TIMESTAMP | yes | NULL | — |

Index: unique `(order_id, menu_id)` (sekaligus index FK `order_id`), `menu_id` untuk agregasi menu terlaris.
FK: `order_id` `cascadeOnDelete`, `menu_id` `restrictOnDelete`.

### 3.5 `payments`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED PK AI | no | — | PK |
| `order_id` | BIGINT UNSIGNED FK → orders.id UNIQUE | no | — | 1:1 |
| `metode_bayar` | VARCHAR(20) | no | — | `tunai`/`qris`/`transfer` |
| `status_bayar` | VARCHAR(20) | no | `menunggu` | `menunggu`/`lunas`/`dibatalkan` |
| `waktu_bayar` | TIMESTAMP | yes | NULL | Diisi saat Lunas |
| `created_at`/`updated_at` | TIMESTAMP | yes | NULL | — |

FK: `order_id` `cascadeOnDelete` + unique.

### 3.6 `order_status_logs`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED PK AI | no | — | PK |
| `order_id` | BIGINT UNSIGNED FK → orders.id | no | — | Cascade |
| `user_id` | BIGINT UNSIGNED FK → users.id | no | — | Pelaku |
| `status_lama` | VARCHAR(25) | yes | NULL | NULL = status awal |
| `status_baru` | VARCHAR(25) | no | — | Status baru |
| `created_at` | TIMESTAMP | no | CURRENT | Waktu perubahan |

Tanpa `updated_at` (append-only, BR-045). FK: `order_id` cascade, `user_id` restrict.
Index: `(order_id, created_at)` untuk timeline, `user_id` untuk jejak pelaku.

## 4. Urutan Migration (Dependency)

```
0001_01_01_000000_create_users_table
0001_01_01_000001_create_cache_table
0001_01_01_000002_create_jobs_table
2026_xx_xx_000001_create_menu_items_table
2026_xx_xx_000002_create_orders_table          (butuh users)
2026_xx_xx_000003_create_payments_table        (butuh orders)
2026_xx_xx_000004_create_order_items_table     (butuh orders, menu_items)
2026_xx_xx_000005_create_order_status_logs_table (butuh orders, users)
```

Graf dependency, matriks FK, dan inventaris index final ada di `schema-finalization.md`.

Catatan: `orders` mereferensikan `users` dua kali sehingga relasi di model harus eksplisit (`pemesan()`, `kasir()`).

## 5. Mapping Kamus Data Laporan → Skema Aktual

| Laporan | Aktual | Catatan |
|---|---|---|
| `USERS.user_id` | `users.id` | Konvensi Laravel |
| `USERS.password_hash` | `users.password` | Hash bcrypt; **nullable** untuk akun Google |
| `USERS.email` (tidak ada) | `users.email` | Ditambah untuk login Google (D-029) |
| `USERS.google_id` (tidak ada) | `users.google_id` | Ditambah untuk login Google (D-029) |
| `MENU_ITEMS.menu_id` | `menu_items.id` | — |
| `MENU_ITEMS.status_ketersediaan` | *accessor* | D-012 |
| `ORDERS.order_id` | `orders.id` | — |
| `ORDERS.tanggal_pesan` | `orders.created_at` | Tidak diduplikasi |
| `ORDER_ITEMS.order_item_id` | `order_items.id` | — |
| `PAYMENTS.payment_id` | `payments.id` | — |
| `PAYMENTS.status_bayar` "Menunggu" | `menunggu` | D-005 |
| `ORDER_STATUS_LOGS.log_id` | `order_status_logs.id` | — |
| `ORDER_STATUS_LOGS.waktu_perubahan` | `order_status_logs.created_at` | — |

## 6. Integritas & Konkurensi

1. **Uang** memakai DECIMAL, bukan FLOAT.
2. **Unsigned** pada `stok`, `jumlah`, `harga`, `subtotal`, `total_harga` mencegah nilai negatif di level database (MySQL). Aplikasi tetap memvalidasi.
3. **Stok** diubah dengan pola:
   ```php
   DB::transaction(function () use ($items) {
       $menus = MenuItem::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
       // validasi stok per item (aktif + stok >= jumlah)
       // insert order, items, payment, log awal
       // decrement stok
   });
   ```
   Urutkan `whereIn('id', $ids)->orderBy('id')` untuk mencegah deadlock.
4. **Pembatalan** mengunci baris order (`lockForUpdate`), memeriksa status, lalu increment stok; status terminal mencegah restock ganda (BR-037).
5. **Kode pesanan** unik di database; generator menangani retry (D-015).
6. **Tidak ada hapus** order dari UI; koreksi dilakukan via status.
7. **Waktu** disimpan UTC (`APP_TIMEZONE=UTC`). Tampilan memakai `local_time()` (Asia/Jakarta). Filter laporan mengonversi awal/akhir hari Asia/Jakarta ke UTC sebelum query, agar transaksi 00:00–07:00 WIB tidak masuk ke tanggal yang salah.
8. **Kode pesanan** memakai tanggal Asia/Jakarta (`now('Asia/Jakarta')`), bukan `created_at` UTC.

## 7. Data Seed

| Seeder | Isi | Catatan |
|---|---|---|
| `UserSeeder` | 1 kasir, 1 dapur, 2 pemesan | Password terdokumentasi di README (contoh: `password`) |
| `MenuItemSeeder` | ±12 menu (3 kategori, campuran stok 0 & >0) | Data contoh, bukan data riil |
| `DemoOrderSeeder` | 5–10 pesanan lintas status (menunggu, diproses, siap, selesai, batal) + pembayaran | Untuk demo laporan & antrean |

Semua data seed wajib idempoten (`updateOrCreate`) agar `migrate:fresh --seed` dapat diulang.

## 8. Estimasi Volume (untuk NFR-001)

| Tabel | Baris demo | Baris uji performa |
|---|---|---|
| `users` | 4 | 50 |
| `menu_items` | 12 | 100 |
| `orders` | 10 | 500 |
| `order_items` | ~25 | 1.500 |
| `payments` | 10 | 500 |
| `order_status_logs` | ~20 | 1.500 |
