# Finalisasi Skema Database

Issue: **#2 — [DATABASE] Finalize database schema and migration dependency plan**
Status: **APPROVED** — 29 November 2026
Ruang lingkup: keputusan desain. DDL aktual dibuat pada #13 (`menu_items`), #18 (transaksi), #7 (users).

## 1. Ringkasan Keputusan

| # | Keputusan | Rujukan |
|---|---|---|
| 1 | 6 tabel domain: `users`, `menu_items`, `orders`, `order_items`, `payments`, `order_status_logs` | ERD laporan |
| 2 | `orders.user_id` nullable + `nama_pemesan` + `tipe_pesanan` | D-004 |
| 3 | `payments.order_id` unique NOT NULL (1:1 wajib) | D-006 |
| 4 | `status_ketersediaan` tidak disimpan (accessor) | D-012 |
| 5 | `order_items` (bukan `ORDERS_ITEMS`) | D-019 |
| 6 | Nama kolom domain berbahasa Indonesia; kolom framework mengikuti Laravel | — |
| 7 | Uang DECIMAL, stok/jumlah unsigned | NFR-007 |
| 8 | Menu tidak dihapus; FK `restrictOnDelete` | D-014 |
| 9 | Log status append-only (`created_at` saja) | BR-045 |
| 10 | Tidak ada tabel kategori/sequence baru | D-013, D-015 |

Tidak ada tabel baru. Tidak ada relasi melingkar.

## 2. Matriks Foreign Key

| Tabel anak | Kolom | Referensi | Null | ON DELETE | ON UPDATE |
|---|---|---|---|---|---|
| `orders` | `user_id` | `users.id` | ya | `SET NULL` | `RESTRICT` |
| `orders` | `kasir_id` | `users.id` | ya | `SET NULL` | `RESTRICT` |
| `order_items` | `order_id` | `orders.id` | tidak | `CASCADE` | `RESTRICT` |
| `order_items` | `menu_id` | `menu_items.id` | tidak | `RESTRICT` | `RESTRICT` |
| `payments` | `order_id` | `orders.id` | tidak | `CASCADE` | `RESTRICT` |
| `order_status_logs` | `order_id` | `orders.id` | tidak | `CASCADE` | `RESTRICT` |
| `order_status_logs` | `user_id` | `users.id` | tidak | `RESTRICT` | `RESTRICT` |

Catatan:
- `ON UPDATE RESTRICT` dipakai karena PK auto-increment tidak pernah diubah.
- `order_status_logs.user_id` memakai RESTRICT (bukan SET NULL) agar aktor audit tidak hilang, berbeda dari `orders.user_id` yang boleh NULL karena `nama_pemesan` sudah menjadi snapshot.
- Tidak ada fitur hapus user/order di UI; aturan ini pengaman integritas, bukan alur bisnis.

## 3. Inventaris Index

| Tabel | Nama index | Kolom | Unique | Melayani query |
|---|---|---|---|---|
| `users` | `users_username_unique` | `username` | ya | Login, cek duplikat registrasi |
| `users` | `users_email_unique` | `email` | ya | Penautan akun Google (D-029) |
| `users` | `users_google_id_unique` | `google_id` | ya | Login Google berulang (D-029) |
| `menu_items` | `menu_items_aktif_kategori_index` | `aktif, kategori` | tidak | Katalog + filter kategori |
| `menu_items` | `menu_items_nama_menu_index` | `nama_menu` | tidak | Pencarian berawalan & pengurutan nama |
| `orders` | `orders_kode_pesanan_unique` | `kode_pesanan` | ya | Lookup detail, anti-duplikat kode |
| `orders` | `orders_user_id_created_at_index` | `user_id, created_at` | tidak | Riwayat pesanan pemesan (urut terbaru) |
| `orders` | `orders_status_pesanan_created_at_index` | `status_pesanan, created_at` | tidak | Antrean kasir/dapur, laporan `completedPaid` |
| `orders` | `orders_created_at_index` | `created_at` | tidak | Filter tanggal tanpa filter status |
| `orders` | `orders_kasir_id_index` | `kasir_id` | tidak | Jejak kasir + FK |
| `order_items` | `order_items_order_id_menu_id_unique` | `order_id, menu_id` | ya | Satu baris per menu; sekaligus index FK `order_id` |
| `order_items` | `order_items_menu_id_index` | `menu_id` | tidak | Agregasi menu terlaris + FK |
| `payments` | `payments_order_id_unique` | `order_id` | ya | Join 1:1 + FK |
| `order_status_logs` | `order_status_logs_order_id_created_at_index` | `order_id, created_at` | tidak | Timeline pesanan (urut waktu) + FK |
| `order_status_logs` | `order_status_logs_user_id_index` | `user_id` | tidak | Jejak pelaku + FK |

Prinsip: index komposit menaruh kolom kesetaraan lebih dulu, lalu kolom rentang/urut. Tidak ada index duplikat: `order_items.order_id` tidak dibuat terpisah karena sudah menjadi kolom kiri pada unique komposit.

Batas yang diketahui: pencarian `LIKE '%kata%'` tidak memakai index; pada volume kantin (≤ 100 menu) ini masih aman dan tidak perlu full-text.

## 4. Dependency Migration

```mermaid
flowchart LR
    users[users] --> orders[orders]
    users --> logs[order_status_logs]
    menu[menu_items] --> items[order_items]
    orders --> items
    orders --> payments[payments]
    orders --> logs
```

Urutan eksekusi final:

| # | Migration | Bergantung pada |
|---|---|---|
| 1 | `0001_01_01_000000_create_users_table` | — |
| 2 | `0001_01_01_000001_create_cache_table` | — |
| 3 | `0001_01_01_000002_create_jobs_table` | — |
| 4 | `..._create_menu_items_table` | — |
| 5 | `..._create_orders_table` | `users` |
| 6 | `..._create_payments_table` | `orders` |
| 7 | `..._create_order_items_table` | `orders`, `menu_items` |
| 8 | `..._create_order_status_logs_table` | `orders`, `users` |

**Bukti tidak ada circular FK:** graf di atas adalah DAG. Topological order `users → menu_items → orders → payments/order_items → order_status_logs`. Satu-satunya tabel dengan dua FK ke tabel yang sama adalah `orders` (ke `users`), yang bukan siklus.

## 5. Tipe Data & Constraint

| Aturan | Implementasi | Catatan |
|---|---|---|
| Uang | `DECIMAL(10,2)` / `DECIMAL(12,2)` unsigned | Tidak memakai FLOAT |
| Stok | `INT UNSIGNED` | Negatif ditolak database |
| Jumlah item | `INT UNSIGNED` + `CHECK (jumlah > 0)` | CHECK hanya MySQL; test wajib MySQL |
| Kode pesanan | `VARCHAR(30)` unique | Format `KNT-YYYYMMDD-XXX` |
| Status/role/kategori/tipe | `VARCHAR` + cast enum PHP | Nilai divalidasi FormRequest + enum |
| Waktu | `TIMESTAMP` disimpan UTC, tampil Asia/Jakarta | `created_at` = tanggal pesanan |
| Boolean | `TINYINT(1)` | `aktif` |
| Charset | `utf8mb4` / `utf8mb4_unicode_ci`, InnoDB | Default MySQL 8.4 |

CHECK `jumlah > 0` ditambahkan kondisional hanya untuk driver MySQL:

```php
if (DB::getDriverName() === 'mysql') {
    DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_order_items_jumlah_positive CHECK (jumlah > 0)');
}
```

Alasan: SQLite (jika dipakai) tidak mendukung `ALTER TABLE ... ADD CONSTRAINT`; pengujian locking tetap wajib berjalan di MySQL (#26).

Aturan yang **tidak** dijadikan CHECK database (divalidasi aplikasi): nilai enum status, `tipe_pesanan = walk_in ⇒ kasir_id NOT NULL`, `total_harga = Σ subtotal`.

## 6. Algoritma Konkurensi

### 6.1 Pembuatan Pesanan (FR-010)

```php
DB::transaction(function () use ($payload, $userId) {
    $ids = collect($payload['items'])->pluck('menu_id')->sort()->values()->all();

    $menus = MenuItem::whereIn('id', $ids)
        ->orderBy('id')              // urutan tetap -> hindari deadlock
        ->lockForUpdate()
        ->get()->keyBy('id');

    foreach ($payload['items'] as $item) {
        $menu = $menus[$item['menu_id']] ?? null;
        if (! $menu || ! $menu->aktif || $menu->stok < $item['jumlah']) {
            throw ValidationException::withMessages([
                'items' => "Stok {$menu?->nama_menu} tidak mencukupi (sisa {$menu?->stok}).",
            ]);
        }
    }

    $kode = app(OrderCodeGenerator::class)->generate();   // unique + retry

    $order = Order::create([... 'kode_pesanan' => $kode, ...]);

    foreach ($payload['items'] as $item) {
        OrderItem::create([
            'order_id' => $order->id,
            'menu_id' => $item['menu_id'],
            'jumlah' => $item['jumlah'],
            'harga_satuan' => $menus[$item['menu_id']]->harga, // snapshot
            'subtotal' => $item['jumlah'] * $menus[$item['menu_id']]->harga,
        ]);
    }

    Payment::create([... 'status_bayar' => 'menunggu']);
    OrderStatusLog::create([... 'status_lama' => null, 'status_baru' => 'menunggu_konfirmasi']);

    foreach ($payload['items'] as $item) {
        MenuItem::whereKey($item['menu_id'])
            ->where('stok', '>=', $item['jumlah'])   // defense in depth
            ->decrement('stok', $item['jumlah']);
    }
}, 3); // retry 3x pada deadlock
```

Jaminan: satu transaksi; gagal satu item = rollback semua; `stok` tidak mungkin negatif karena unsigned + lock + guard.

### 6.2 Generator Kode (FR-009)

```php
for ($attempt = 1; $attempt <= 3; $attempt++) {
    $prefix = now('Asia/Jakarta')->format('Ymd');
    $last = Order::where('kode_pesanan', 'like', "KNT-{$prefix}-%")
        ->orderByDesc('kode_pesanan')->value('kode_pesanan');

    $seq  = $last ? ((int) Str::afterLast($last, '-')) + 1 : 1;
    $kode = sprintf('KNT-%s-%03d', $prefix, $seq);

    if (! Order::where('kode_pesanan', $kode)->exists()) {
        return $kode;
    }
}

throw new RuntimeException('Gagal membuat kode pesanan unik.');
```

Pengaman akhir adalah unique index. Bila dua request menghasilkan kode sama, insert kedua gagal dengan SQLSTATE 23000 dan transaksi diulang (pemanggil menangkap duplicate key). `Str::afterLast` dipakai agar overflow 4 digit tetap terbaca.

### 6.3 Pembatalan (FR-014)

```php
DB::transaction(function () use ($orderId) {
    $order = Order::whereKey($orderId)->lockForUpdate()->firstOrFail();

    if ($order->status_pesanan !== OrderStatus::MenungguKonfirmasi) {
        throw ValidationException::withMessages([
            'status' => 'Pesanan hanya dapat dibatalkan saat Menunggu Konfirmasi.',
        ]);
    }

    foreach ($order->items as $item) {
        MenuItem::whereKey($item->menu_id)->increment('stok', $item->jumlah);
    }

    $order->update(['status_pesanan' => OrderStatus::Dibatalkan]);
    $order->payment->update(['status_bayar' => PaymentStatus::Dibatalkan]);
    OrderStatusLog::create([...]);
}, 3);
```

Lock pada baris order membuat percobaan kedua melihat status sudah `dibatalkan` → ditolak, sehingga restock tidak pernah dua kali.

### 6.4 Transisi Status (FR-013)

Lock order → validasi matriks transisi (BR-032) + role (D-011) + syarat pembayaran lunas (BR-031) → update status → tulis satu log. Semua dalam satu transaksi.

## 7. Checklist Acceptance Criteria

| AC | Bukti |
|---|---|
| Skema final disetujui & konsisten dengan kamus data | §1, §2, mapping di `database-design.md` §5 |
| Urutan dependency migration terdokumentasi, tanpa circular FK | §4 (DAG + topological order) |
| Setiap FK punya aturan onDelete eksplisit | §2 (7 FK, semuanya terisi) |
| Index untuk katalog, antrean, laporan tercantum | §3 (13 index relevan) |
| Tidak ada kolom redundan tanpa penjelasan | D-012 (`status_ketersediaan` accessor), `tanggal_pesan` → `created_at` |
| Strategi konkurensi stok & kode pesanan | §6.1–§6.2 |

## 8. Delegasi ke Issue Lain

| Pekerjaan | Issue |
|---|---|
| DDL `users` (role, username) | #7 |
| DDL `menu_items` + accessor | #13 |
| DDL transaksi + FK/index/CHECK | #18 |
| Model, relasi, enum | #19 |
| Uji konkurensi pada MySQL | #26 |
| Uji restock ganda | #33 |
| Dokumentasi ERD final + screenshot | #46 |

Issue #2 selesai pada level desain; DDL diverifikasi ulang saat #18 selesai.

## 9. Amendment — Google Login (D-028, D-029)

Ditambahkan 29 November 2026 atas permintaan produk. Tidak mengubah tabel transaksi.

| Tabel | Perubahan | Alasan |
|---|---|---|
| `users` | `email VARCHAR(255) NULL UNIQUE` | Identitas dari Google |
| `users` | `google_id VARCHAR(255) NULL UNIQUE` | Kunci login OAuth |
| `users` | `password` menjadi **NULL** | Akun Google-only tidak punya password |

Aturan:
- `email` dan `google_id` unik; MySQL mengizinkan banyak NULL pada unique index, sehingga akun staf tetap valid.
- Tidak ada FK baru.
- Index unik baru masuk inventaris §3.
- DDL `email` dan `google_id` dieksekusi pada #49 (berhubungan langsung dengan fitur OAuth).
- #7 membuat `password` nullable sejak awal, sehingga #49 tidak perlu mengubah nullability kolom.
