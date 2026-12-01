# Desain Database Final

Status: **Final** — 1 Desember 2026

Issue: **#46 — [DOCS] Produce ERD and database documentation**

Target: MySQL 8.4, Laravel 13 migration + Eloquent.

Sumber kebenaran: seluruh migration di `database/migrations/` dan output `SHOW CREATE TABLE` pada database `kantin_kita` (MySQL 8.4). Dokumen ini menggantikan ERD/kamus data pada laporan awal (Tabel 14–19) dan menjelaskan setiap perbedaan.

## 1. Ringkasan

- **7 tabel domain:** `users`, `menu_items`, `orders`, `order_items`, `payments`, `order_status_logs`, dan `payment_events`.
- Enam tabel pertama adalah tabel domain pada laporan awal. `payment_events` ditambahkan untuk audit pembayaran Midtrans.
- Tabel framework Laravel (`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`) tidak termasuk ERD domain.
- Konvensi: PK `BIGINT UNSIGNED AUTO_INCREMENT`, timestamps Laravel, InnoDB, `utf8mb4_unicode_ci`.
- `menu_items.status_ketersediaan` **tidak disimpan**; nilainya diturunkan dari `aktif` dan `stok` (accessor).
- Uang memakai `DECIMAL`, bukan `FLOAT`. `stok`, `jumlah`, `harga`, `subtotal`, dan `total_harga` unsigned.
- Log status dan event pembayaran bersifat append-only (`created_at` saja, tanpa `updated_at`).

## 2. ERD Final (Mermaid)

```mermaid
erDiagram
    USERS ||--o{ ORDERS : "membuat sebagai pemesan"
    USERS ||--o{ ORDERS : "melayani sebagai kasir"
    USERS ||--o{ ORDER_STATUS_LOGS : "menjadi aktor perubahan"
    MENU_ITEMS ||--o{ ORDER_ITEMS : "dipesan"
    ORDERS ||--|{ ORDER_ITEMS : "memiliki detail"
    ORDERS ||--|| PAYMENTS : "memiliki pembayaran"
    ORDERS ||--o{ ORDER_STATUS_LOGS : "memiliki riwayat"
    PAYMENTS ||--o{ PAYMENT_EVENTS : "memiliki event audit"

    USERS {
        bigint id PK
        varchar nama_lengkap
        varchar username UK
        varchar email "nullable, UK"
        varchar google_id "nullable, UK"
        varchar password "nullable"
        varchar role "pemesan / kasir / dapur / admin"
        boolean aktif
        varchar no_kontak "nullable"
        varchar remember_token "nullable"
        timestamp created_at
        timestamp updated_at
    }

    MENU_ITEMS {
        bigint id PK
        varchar nama_menu
        varchar kategori "makanan_utama / camilan / minuman"
        decimal harga "10,2 unsigned"
        int stok "unsigned"
        boolean aktif
        timestamp created_at
        timestamp updated_at
    }

    ORDERS {
        bigint id PK
        varchar kode_pesanan UK
        bigint user_id FK "nullable, walk-in"
        bigint kasir_id FK "nullable"
        varchar nama_pemesan
        varchar tipe_pesanan "online / walk_in"
        decimal total_harga "12,2 unsigned"
        varchar status_pesanan
        text catatan_pesanan "nullable"
        timestamp created_at
        timestamp updated_at
    }

    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK
        bigint menu_id FK
        int jumlah "unsigned, CHECK > 0"
        decimal harga_satuan "10,2 snapshot"
        decimal subtotal "12,2"
        timestamp created_at
        timestamp updated_at
    }

    PAYMENTS {
        bigint id PK
        bigint order_id FK "UK"
        varchar metode_bayar "tunai / midtrans"
        varchar status_bayar "menunggu / lunas / dibatalkan"
        timestamp waktu_bayar "nullable"
        varchar midtrans_order_id "nullable, UK"
        varchar midtrans_transaction_id "nullable"
        varchar midtrans_payment_type "nullable"
        varchar midtrans_transaction_status "nullable"
        varchar midtrans_fraud_status "nullable"
        varchar midtrans_status_code "nullable"
        varchar snap_token "nullable"
        varchar snap_redirect_url "nullable"
        timestamp snap_expires_at "nullable"
        timestamp created_at
        timestamp updated_at
    }

    ORDER_STATUS_LOGS {
        bigint id PK
        bigint order_id FK
        bigint user_id FK "nullable, sistem"
        varchar actor_type "user / system"
        varchar status_lama "nullable"
        varchar status_baru
        timestamp created_at
    }

    PAYMENT_EVENTS {
        bigint id PK
        bigint payment_id FK
        varchar source
        varchar event
        varchar transaction_status "nullable"
        varchar status_code "nullable"
        varchar gross_amount "nullable"
        boolean signature_valid "nullable"
        json payload "nullable"
        timestamp created_at
    }
```

![ERD final Kantin Kita](images/erd-final.png)

*Gambar 1. ERD final hasil render Mermaid (7 tabel domain).*

## 3. Kamus Data Aktual

### 3.1 `users`

| Kolom | Tipe | Null | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | tidak | AUTO_INCREMENT | PK | Identitas pengguna |
| `nama_lengkap` | VARCHAR(100) | tidak | — | | Nama tampil |
| `username` | VARCHAR(50) | tidak | — | UK | Login |
| `email` | VARCHAR(255) | ya | NULL | UK | Email Google atau email profil |
| `google_id` | VARCHAR(255) | ya | NULL | UK | ID Google; NULL untuk akun non-Google |
| `password` | VARCHAR(255) | ya | NULL | | Hash bcrypt; NULL untuk akun Google-only |
| `role` | VARCHAR(20) | tidak | `pemesan` | | `pemesan`, `kasir`, `dapur`, `admin` |
| `aktif` | TINYINT(1) | tidak | `1` | | Status akun; akun nonaktif tidak dapat login |
| `no_kontak` | VARCHAR(20) | ya | NULL | | Nomor kontak opsional |
| `remember_token` | VARCHAR(100) | ya | NULL | | Token "remember me" Laravel |
| `created_at` | TIMESTAMP | ya | NULL | | |
| `updated_at` | TIMESTAMP | ya | NULL | | |

Index: `PRIMARY (id)`, `users_username_unique`, `users_email_unique`, `users_google_id_unique`.

### 3.2 `menu_items`

| Kolom | Tipe | Null | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | tidak | AUTO_INCREMENT | PK | Identitas menu |
| `nama_menu` | VARCHAR(100) | tidak | — | | Nama menu |
| `kategori` | VARCHAR(30) | tidak | — | | `makanan_utama`, `camilan`, `minuman` |
| `harga` | DECIMAL(10,2) UNSIGNED | tidak | — | | Harga satuan (Rupiah) |
| `stok` | INT UNSIGNED | tidak | `0` | | Porsi tersedia; tidak boleh negatif |
| `aktif` | TINYINT(1) | tidak | `1` | | Nonaktif = tidak tampil di katalog, data tetap ada |
| `created_at` | TIMESTAMP | ya | NULL | | |
| `updated_at` | TIMESTAMP | ya | NULL | | |

Index: `PRIMARY (id)`, `menu_items_aktif_kategori_index (aktif, kategori)`, `menu_items_nama_menu_index (nama_menu)`.

Catatan: `status_ketersediaan` (Tersedia/Habis) adalah accessor, bukan kolom database.

### 3.3 `orders`

| Kolom | Tipe | Null | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | tidak | AUTO_INCREMENT | PK | Identitas pesanan |
| `kode_pesanan` | VARCHAR(30) | tidak | — | UK | Format `KNT-YYYYMMDD-NNN` |
| `user_id` | BIGINT UNSIGNED | ya | NULL | FK | Pemesan; NULL untuk walk-in |
| `kasir_id` | BIGINT UNSIGNED | ya | NULL | FK | Kasir untuk walk-in; NULL untuk pesanan online |
| `nama_pemesan` | VARCHAR(100) | tidak | — | | Snapshot nama pemesan |
| `tipe_pesanan` | VARCHAR(10) | tidak | `online` | | `online` atau `walk_in` |
| `total_harga` | DECIMAL(12,2) UNSIGNED | tidak | `0.00` | | Jumlah seluruh subtotal |
| `status_pesanan` | VARCHAR(25) | tidak | `menunggu_konfirmasi` | | Lihat daftar status di bawah |
| `catatan_pesanan` | TEXT | ya | NULL | | Catatan pemesan |
| `created_at` | TIMESTAMP | ya | NULL | | Tanggal pesanan dibuat (UTC) |
| `updated_at` | TIMESTAMP | ya | NULL | | |

Status pesanan: `menunggu_konfirmasi`, `diproses`, `siap_diambil`, `selesai`, `dibatalkan`.

Index: `PRIMARY (id)`, `orders_kode_pesanan_unique`, `orders_user_id_created_at_index (user_id, created_at)`, `orders_status_pesanan_created_at_index (status_pesanan, created_at)`, `orders_created_at_index`, `orders_kasir_id_index`.

FK: `user_id → users.id` (`ON DELETE SET NULL`), `kasir_id → users.id` (`ON DELETE SET NULL`).

### 3.4 `order_items`

| Kolom | Tipe | Null | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | tidak | AUTO_INCREMENT | PK | Identitas baris item |
| `order_id` | BIGINT UNSIGNED | tidak | — | FK | Induk pesanan |
| `menu_id` | BIGINT UNSIGNED | tidak | — | FK | Menu yang dipesan |
| `jumlah` | INT UNSIGNED | tidak | — | | Porsi; `CHECK (jumlah > 0)` |
| `harga_satuan` | DECIMAL(10,2) UNSIGNED | tidak | — | | Snapshot harga saat transaksi |
| `subtotal` | DECIMAL(12,2) UNSIGNED | tidak | — | | `jumlah × harga_satuan` |
| `created_at` | TIMESTAMP | ya | NULL | | |
| `updated_at` | TIMESTAMP | ya | NULL | | |

Index: `PRIMARY (id)`, `order_items_order_id_menu_id_unique (order_id, menu_id)`, `order_items_menu_id_index`.

Constraint: `chk_order_items_jumlah_positive CHECK (jumlah > 0)` (MySQL).

FK: `order_id → orders.id` (`ON DELETE CASCADE`), `menu_id → menu_items.id` (`ON DELETE RESTRICT`).

### 3.5 `payments`

| Kolom | Tipe | Null | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | tidak | AUTO_INCREMENT | PK | Identitas pembayaran |
| `order_id` | BIGINT UNSIGNED | tidak | — | FK, UK | Relasi 1:1 dengan pesanan |
| `metode_bayar` | VARCHAR(20) | tidak | — | | `tunai` atau `midtrans`; `qris`/`transfer` hanya data historis |
| `status_bayar` | VARCHAR(20) | tidak | `menunggu` | | `menunggu`, `lunas`, `dibatalkan` |
| `waktu_bayar` | TIMESTAMP | ya | NULL | | Diisi saat pembayaran lunas |
| `midtrans_order_id` | VARCHAR(50) | ya | NULL | UK | ID order Midtrans |
| `midtrans_transaction_id` | VARCHAR(50) | ya | NULL | | ID transaksi Midtrans |
| `midtrans_payment_type` | VARCHAR(30) | ya | NULL | | Kanal pembayaran Midtrans |
| `midtrans_transaction_status` | VARCHAR(30) | ya | NULL | | Status transaksi terakhir |
| `midtrans_fraud_status` | VARCHAR(20) | ya | NULL | | Status fraud |
| `midtrans_status_code` | VARCHAR(10) | ya | NULL | | Status code Midtrans |
| `snap_token` | VARCHAR(100) | ya | NULL | | Token Snap |
| `snap_redirect_url` | VARCHAR(255) | ya | NULL | | URL redirect Snap |
| `snap_expires_at` | TIMESTAMP | ya | NULL | | Kedaluwarsa sesi Snap |
| `created_at` | TIMESTAMP | ya | NULL | | |
| `updated_at` | TIMESTAMP | ya | NULL | | |

Index: `PRIMARY (id)`, `payments_order_id_unique`, `payments_midtrans_order_id_unique`, `payments_metode_bayar_status_bayar_index`, `payments_midtrans_transaction_id_index`.

FK: `order_id → orders.id` (`ON DELETE CASCADE`).

### 3.6 `order_status_logs`

| Kolom | Tipe | Null | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | tidak | AUTO_INCREMENT | PK | Identitas log |
| `order_id` | BIGINT UNSIGNED | tidak | — | FK | Pesanan yang berubah |
| `user_id` | BIGINT UNSIGNED | ya | NULL | FK | Aktor; NULL untuk aktor sistem |
| `actor_type` | VARCHAR(20) | tidak | `user` | | `user` atau `system` |
| `status_lama` | VARCHAR(25) | ya | NULL | | NULL untuk status awal |
| `status_baru` | VARCHAR(25) | tidak | — | | Status setelah perubahan |
| `created_at` | TIMESTAMP | tidak | `CURRENT_TIMESTAMP` | | Append-only |

Index: `PRIMARY (id)`, `order_status_logs_order_id_created_at_index (order_id, created_at)`, `order_status_logs_user_id_index`.

FK: `order_id → orders.id` (`ON DELETE CASCADE`), `user_id → users.id` (`ON DELETE RESTRICT`).

### 3.7 `payment_events`

| Kolom | Tipe | Null | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | tidak | AUTO_INCREMENT | PK | Identitas event |
| `payment_id` | BIGINT UNSIGNED | tidak | — | FK | Pembayaran terkait |
| `source` | VARCHAR(30) | tidak | — | | `midtrans_notification`, `midtrans_status_api`, atau `system_expiry` |
| `event` | VARCHAR(50) | tidak | — | | Contoh: `paid`, `pending`, `cancelled`, `review`, `invalid_signature`, `settlement_after_cancel` |
| `transaction_status` | VARCHAR(30) | ya | NULL | | Status transaksi saat event |
| `status_code` | VARCHAR(10) | ya | NULL | | Status code |
| `gross_amount` | VARCHAR(20) | ya | NULL | | Nominal dari payload |
| `signature_valid` | TINYINT(1) | ya | NULL | | Validitas signature |
| `payload` | JSON | ya | NULL | | Payload mentah untuk audit |
| `created_at` | TIMESTAMP | tidak | `CURRENT_TIMESTAMP` | | Append-only |

Index: `PRIMARY (id)`, `payment_events_payment_id_created_at_index (payment_id, created_at)`.

FK: `payment_id → payments.id` (`ON DELETE CASCADE`).

## 4. Foreign Key dan Aturan ON DELETE

| Tabel anak | Kolom | Referensi | Null | ON DELETE | ON UPDATE |
|---|---|---|---|---|---|
| `orders` | `user_id` | `users.id` | ya | `SET NULL` | `RESTRICT` |
| `orders` | `kasir_id` | `users.id` | ya | `SET NULL` | `RESTRICT` |
| `order_items` | `order_id` | `orders.id` | tidak | `CASCADE` | `RESTRICT` |
| `order_items` | `menu_id` | `menu_items.id` | tidak | `RESTRICT` | `RESTRICT` |
| `payments` | `order_id` | `orders.id` | tidak | `CASCADE` | `RESTRICT` |
| `order_status_logs` | `order_id` | `orders.id` | tidak | `CASCADE` | `RESTRICT` |
| `order_status_logs` | `user_id` | `users.id` | ya | `RESTRICT` | `RESTRICT` |
| `payment_events` | `payment_id` | `payments.id` | tidak | `CASCADE` | `RESTRICT` |

`ON UPDATE RESTRICT` adalah default MySQL dan tidak diubah karena PK auto-increment tidak pernah diperbarui.

## 5. Index

| Tabel | Nama index | Kolom | Unique | Kegunaan |
|---|---|---|---|---|
| `users` | `users_username_unique` | `username` | ya | Login dan cek duplikat |
| `users` | `users_email_unique` | `email` | ya | Penautan akun Google |
| `users` | `users_google_id_unique` | `google_id` | ya | Login Google berulang |
| `menu_items` | `menu_items_aktif_kategori_index` | `aktif, kategori` | tidak | Katalog dan filter kategori |
| `menu_items` | `menu_items_nama_menu_index` | `nama_menu` | tidak | Pencarian nama dan pengurutan |
| `orders` | `orders_kode_pesanan_unique` | `kode_pesanan` | ya | Lookup detail dan anti-duplikat |
| `orders` | `orders_user_id_created_at_index` | `user_id, created_at` | tidak | Riwayat pemesan |
| `orders` | `orders_status_pesanan_created_at_index` | `status_pesanan, created_at` | tidak | Antrean dan laporan |
| `orders` | `orders_created_at_index` | `created_at` | tidak | Filter tanggal |
| `orders` | `orders_kasir_id_index` | `kasir_id` | tidak | Jejak kasir dan FK |
| `order_items` | `order_items_order_id_menu_id_unique` | `order_id, menu_id` | ya | Satu baris per menu per pesanan |
| `order_items` | `order_items_menu_id_index` | `menu_id` | tidak | Agregasi menu terlaris dan FK |
| `payments` | `payments_order_id_unique` | `order_id` | ya | Relasi 1:1 dan FK |
| `payments` | `payments_midtrans_order_id_unique` | `midtrans_order_id` | ya | Idempotensi webhook Midtrans |
| `payments` | `payments_metode_bayar_status_bayar_index` | `metode_bayar, status_bayar` | tidak | Filter pembayaran |
| `payments` | `payments_midtrans_transaction_id_index` | `midtrans_transaction_id` | tidak | Lookup transaksi Midtrans |
| `order_status_logs` | `order_status_logs_order_id_created_at_index` | `order_id, created_at` | tidak | Timeline pesanan dan FK |
| `order_status_logs` | `order_status_logs_user_id_index` | `user_id` | tidak | Jejak aktor dan FK |
| `payment_events` | `payment_events_payment_id_created_at_index` | `payment_id, created_at` | tidak | Riwayat event dan FK |

Catatan: pencarian katalog memakai `LIKE '%kata%'` sehingga tidak memakai index `nama_menu`; pada volume kantin (≤ 100 menu) ini masih aman.

## 6. Constraint dan Aturan Integritas

**Database-level:**

- Primary key `BIGINT UNSIGNED AUTO_INCREMENT` pada 7 tabel domain.
- Unique: `users.username`, `users.email`, `users.google_id`, `orders.kode_pesanan`, `order_items (order_id, menu_id)`, `payments.order_id`, `payments.midtrans_order_id`.
- Foreign key: 8 relasi pada tabel 4.
- `CHECK (jumlah > 0)` pada `order_items` (MySQL 8.4).
- `UNSIGNED` pada kolom uang, stok, dan jumlah.
- `status_ketersediaan` tidak disimpan; dihitung dari `aktif` dan `stok`.

**Application-level (divalidasi FormRequest/enum/service):**

- Nilai enum: role, kategori, tipe pesanan, status pesanan, metode bayar, status bayar.
- `tipe_pesanan = walk_in` harus memiliki `kasir_id` dan `nama_pemesan`.
- `total_harga = Σ subtotal`; `subtotal = jumlah × harga_satuan`.
- Satu pesanan hanya memiliki satu pembayaran.
- Transisi status mengikuti matriks BR-032; pembayaran lunas wajib sebelum `diproses`.
- Pembatalan hanya untuk `menunggu_konfirmasi` dan restock tepat satu kali.
- Menu yang sudah dipakai pesanan tidak boleh dihapus (FK restrict).

## 7. Perbedaan dari Laporan Asli

| # | Laporan awal (Tabel 14–19) | Implementasi final | Alasan |
|---|---|---|---|
| 1 | 6 entitas | 7 tabel domain: tambah `payment_events` | Audit webhook/sinkronisasi Midtrans |
| 2 | `USERS.user_id` INT | `users.id` BIGINT UNSIGNED | Konvensi Eloquent; PK auto-increment |
| 3 | `password_hash` | `password` nullable | Nama kolom Laravel; akun Google-only tidak punya password |
| 4 | Role `pemesan/kasir/dapur` | Tambah `admin` dan kolom `aktif` | Kebutuhan pengelolaan akun oleh admin |
| 5 | Tidak ada email/Google | `email` dan `google_id` unik nullable | Login Google (D-029) |
| 6 | `MENU_ITEMS.menu_id` | `menu_items.id` | Konvensi Eloquent |
| 7 | `status_ketersediaan` | Tidak disimpan | Turunan dari `aktif` + `stok` (D-012) |
| 8 | `ORDERS.order_id` dan `tanggal_pesan` | `orders.id` dan `created_at` | Konvensi Eloquent; tidak ada kolom tanggal duplikat |
| 9 | `ORDERS` tanpa nama/tipe | Tambah `nama_pemesan` dan `tipe_pesanan` | Mendukung walk-in dan pembedaan jalur pesanan |
| 10 | `ORDERS_ITEMS` | `order_items` | Konsistensi penamaan ERD (D-019) |
| 11 | `PAYMENTS` tanpa kolom Midtrans | Tambah 9 kolom Midtrans/Snap | Integrasi pembayaran otomatis |
| 12 | `metode_bayar` Tunai/QRIS/Transfer | `tunai`/`midtrans`; `qris`/`transfer` legacy | QRIS dan transfer kini melalui Midtrans |
| 13 | `ORDER_STATUS_LOGS.user_id` wajib | `user_id` nullable + `actor_type` | Aktor sistem (webhook) tidak terikat akun |
| 14 | `waktu_perubahan` | `created_at` | Konvensi timestamp Laravel; append-only |

Laporan UTS masih menampilkan ERD 6 entitas. ERD final pada dokumen ini dan `images/erd-final.png` menjadi acuan untuk pembaruan laporan pada issue #47.

## 8. Verifikasi

**Struktur tabel dari database:**

```bash
docker compose exec mysql mysql -usail -ppassword kantin_kita \
  -e "SHOW CREATE TABLE users\G SHOW CREATE TABLE menu_items\G ..."
```

Output lengkap 7 tabel tersedia pada gambar berikut.

![Struktur tabel MySQL 8.4](images/database-schema.png)

*Gambar 2. Screenshot struktur tabel hasil `SHOW CREATE TABLE` pada MySQL 8.4 (data demo).*

**ERD:**

- Mermaid dirender dengan `@mermaid-js/mermaid-cli` 11.4.2 tanpa error.
- Hasil render: `images/erd-final.png` (1784 × 2512 px).

**Test dan kualitas kode:**

```bash
docker compose exec -u sail laravel.test php artisan test
docker compose exec -u sail laravel.test vendor/bin/pint --test
docker compose exec -u sail laravel.test vendor/bin/phpstan analyse --no-progress --memory-limit=1G
```

Hasil: 432 test lulus (2.503 assertion), Pint PASS (171 file), PHPStan tanpa error.

Test yang relevan:

- `TransactionSchemaTest` — kolom, index, unique, FK, cascade/restrict, dan CHECK.
- `NfrDataIntegrityTest` — `SHOW CREATE TABLE`, unsigned, username unik, dan constraint database.
- `OrderConcurrencyTest` / `NfrConcurrencyTest` — stok tidak negatif dan tidak terjadi oversell.

## 9. Referensi

- Migration: `database/migrations/0001_01_01_000000_create_users_table.php`, `2026_11_29_000001_create_menu_items_table.php`, `2026_11_30_000000_create_orders_table.php`, `2026_11_30_000001_create_payments_table.php`, `2026_11_30_000002_create_order_items_table.php`, `2026_11_30_000003_create_order_status_logs_table.php`, `2026_11_30_000004_add_midtrans_fields_to_payments_table.php`, `2026_11_30_000005_create_payment_events_table.php`, `2026_11_30_000006_add_actor_type_to_order_status_logs_table.php`.
- `docs/architecture/schema-finalization.md` — keputusan skema, matriks FK, dan algoritma konkurensi.
- `docs/analysis/requirements-reconciliation.md` — keputusan D-004, D-006, D-012, D-019, D-029.
- Laporan UTS awal: Gambar 5 dan Tabel 14–19.
- Issue #18 (migration transaksi), #31 (pembatalan & restock), #46 (dokumentasi ERD).
