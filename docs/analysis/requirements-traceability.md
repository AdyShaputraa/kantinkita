# Traceability Matrix

Menghubungkan setiap kebutuhan dengan use case, entitas database, modul aplikasi, GitHub Issue, dan test case.

## 1. Functional Requirements

Kode test: `BB-xx` = skenario black box laporan (Tabel 21); `T-xx` = skenario tambahan analis.

| Req | Use Case | Entitas DB | Modul | GitHub Issue | Test |
|---|---|---|---|---|---|
| FR-001 Autentikasi | UC-01 | `users` | Auth | #8 (P1-05) | BB-06 |
| FR-002 Registrasi | — (UC baru) | `users` | Auth | #10 (P1-07) | Auth test (#12) |
| FR-003 Otorisasi role | UC-01, UC-07 | `users.role` | Auth / Access Control | #9 (P1-06) | BB-06, T-10 |
| FR-004 Manajemen menu | UC-02 | `menu_items` | Menu Management | #14 (P2-02) | #17 |
| FR-005 Stok & ketersediaan | UC-02, UC-03 | `menu_items` | Inventory | #15 (P2-03) | BB-02, #17 |
| FR-006 Katalog menu | UC-03 | `menu_items` | Catalog | #21 (P3-04) | BB-01 |
| FR-007 Keranjang & pesanan | UC-04 | `orders`, `order_items` | Ordering | #22 (P3-05), #23 (P3-06) | BB-01, BB-02 |
| FR-008 Walk-in | UC-05 | `orders`, `order_items` | Walk-in Management | #24 (P3-07) | T-11 |
| FR-009 Kode pesanan | UC-04, UC-05 | `orders.kode_pesanan` | Ordering | #20 (P3-03) | BB-01, #26 |
| FR-010 Validasi stok atomik | UC-04, UC-05 | `menu_items.stok` | Inventory / Ordering | #23 (P3-06) | BB-01, BB-02, T-07 |
| FR-011 Pencatatan pembayaran | UC-04, UC-06 | `payments` | Payment | #23 (P3-06) | BB-01 |
| FR-012 Verifikasi pembayaran | UC-06 | `payments` | Payment | #27 (P4-01) | BB-03 |
| FR-013 Antrean & status | UC-07 | `orders`, `order_status_logs` | Order Status | #28 (P4-02), #29 (P4-03), #30 (P4-04) | BB-03, T-09 |
| FR-014 Pembatalan & restock | UC-08 | `orders`, `order_items`, `menu_items`, `payments` | Order Status / Inventory | #31 (P4-05) | BB-04, T-08 |
| FR-015 Riwayat pemesan | UC-09 | `orders`, `payments` | Order History | #34 (P5-01) | T-10 |
| FR-016 Detail pesanan | UC-09 | `orders`, `order_items`, `order_status_logs` | Order History | #35 (P5-02) | BB-03, T-10 |
| FR-017 Pencarian & filter | UC-10 | `orders`, `payments` | Order Queue | #36 (P5-03) | T-12 |
| FR-018 Dashboard kasir | UC-07, UC-11 | `orders`, `payments` | Dashboard | #38 (P6-01) | BB-05 |
| FR-019 Laporan penjualan | UC-11 | `orders`, `order_items`, `payments` | Reporting | #39 (P6-02) | BB-05, T-13 |
| FR-020 Riwayat status | UC-07 | `order_status_logs` | Order Status | #29 (P4-03) | BB-03 |
| FR-021 Login Google | UC-01 | `users` (email, google_id) | Auth | #49 (P1-10) | #50 |

## 2. Non-Functional Requirements

| NFR | Target | Issue utama | Cara verifikasi |
|---|---|---|---|
| NFR-001 Performance | p95 ≤ 3 detik | #43 (P7-02) | Pengukuran 100 menu/500 order |
| NFR-002 Security | 0 akses lintas role | #9 (P1-06), #43 | Matriks otorisasi + BB-06 |
| NFR-003 Usability | Responsif 360–1366 px | #44 (P8-01), #43 | Uji viewport |
| NFR-004 Reliability | Atomik, rollback | #23 (P3-06), #31 (P4-05) | Uji injeksi kegagalan |
| NFR-005 Availability | ≥ 99% (operasional) | #43 (P7-02) | `/up` + prosedur restart; **bukan klaim** |
| NFR-006 Auditability | 100% transisi tercatat | #29 (P4-03) | Hitung log per transisi |
| NFR-007 Data integrity | FK/unique/check aktif | #18 (P3-01), #43 | `SHOW CREATE TABLE` |
| NFR-008 Concurrency | 0 oversell | #26 (P3-09) | 2–20 request paralel |
| NFR-009 Maintainability | Pint/Larastan bersih | #3 (P0-03), #43 | Quality gate |
| NFR-010 Validation | Semua input tervalidasi | Tersebar di FormRequest, #43 | Test validasi per form |
| NFR-011 Compatibility | Chrome/Edge/Firefox | #44 (P8-01) | Uji manual |
| NFR-012 Timezone/format | Asia/Jakarta, Rp | #5 (P1-02) | Test 23:59/00:01 |
| NFR-013 External identity security | State valid, email terverifikasi | #49 (P1-10), #50 (P1-11) | Mock Socialite + review diff |

## 3. Business Rules

| BR | Issue pelaksana | Test |
|---|---|---|
| BR-001–BR-006 | #8, #9, #10 | BB-06 |
| BR-007–BR-010 | #14, #15 | #17 |
| BR-011–BR-013 | #15 | #17 |
| BR-014–BR-018 | #22, #23 | BB-01, BB-02 |
| BR-019–BR-020 | #24 | T-11 |
| BR-021–BR-022 | #20 | #26 |
| BR-023–BR-025 | #23 | T-07 |
| BR-026–BR-030 | #23, #27 | BB-03 |
| BR-031–BR-035 | #29 | T-09 |
| BR-036–BR-039 | #31 | BB-04, T-08 |
| BR-040–BR-042 | #36, #38 | T-12 |
| BR-043–BR-044 | #39 | BB-05, T-13 |
| BR-045 | #29 | #32 |
| BR-046–BR-050 | #49 | #50 |

## 4. Use Case → Implementasi

| UC | Route/halaman | Controller | Issue |
|---|---|---|---|
| UC-01 Login/Logout | `/login`, `/logout`, `/auth/google/*` | `AuthController`, `GoogleAuthController` | #8, #49 |
| UC-02 Kelola Menu & Stok | `/kasir/menus`, `/kasir/menus/{id}/stok` | `Kasir\MenuController`, `StockController` | #14, #15 |
| UC-03 Lihat Katalog | `/katalog` | `CatalogController` | #21 |
| UC-04 Buat Pesanan | `POST /pesanan`, `/pesanan/{kode}` | `OrderController` | #23, #25 |
| UC-05 Input Walk-in | `/kasir/orders/walk-in` | `Kasir\WalkInOrderController` | #24 |
| UC-06 Kelola Pembayaran | `POST /kasir/payments/{order}/verify` | `Kasir\PaymentController` | #27 |
| UC-07 Perbarui Status | `/kasir/orders`, `/dapur/queue` | `OrderQueueController`, `KitchenQueueController` | #28, #29, #30 |
| UC-08 Batalkan Pesanan | `POST /kasir/orders/{kode}/cancel` | `Kasir\CancellationController` | #31 |
| UC-09 Lacak Status | `/pesanan-saya`, `/pesanan/{kode}` | `OrderHistoryController` | #34, #35 |
| UC-10 Cari & Filter | `/kasir/orders?filter...` | `OrderQueueController` | #36 |
| UC-11 Lihat Laporan | `/kasir/reports` | `Kasir\ReportController` | #39 |

## 5. Wireframe → Halaman → Issue

| Wireframe | Halaman | Issue |
|---|---|---|
| Gambar 6 Katalog & Pemesanan | `catalog/index` | #21, #22 |
| Gambar 7 Riwayat & Pelacakan | `orders/index`, `orders/show` | #34, #35 |
| Gambar 8 Dashboard Kasir & Laporan | `kasir/dashboard`, `kasir/reports` | #28, #38, #39 |
| (tanpa wireframe) Login | `auth/login` | #8 |
| (tanpa wireframe) Kelola Menu | `kasir/menus/*` | #14 |
| (tanpa wireframe) Walk-in | `kasir/orders/walk-in` | #24 |
| (tanpa wireframe) Antrean Dapur | `dapur/queue` | #30 |

## 6. Skenario Black Box

| Kode | Skenario (Tabel 21) | Issue | Hasil diharapkan |
|---|---|---|---|
| BB-01 | Pesanan stok cukup | #23 | Kode unik, status Menunggu Konfirmasi, stok 12→10 |
| BB-02 | Pesanan melebihi stok | #23 | Ditolak + pesan sisa stok |
| BB-03 | Verifikasi bayar & status | #27, #29 | Lunas, status berurutan, log tersimpan |
| BB-04 | Pembatalan & restock | #31 | Dibatalkan, stok kembali |
| BB-05 | Laporan periodik | #39 | Transaksi, pendapatan, rincian menu |
| BB-06 | Akses ditolak | #9 | 403/redirect |
| T-07 | Concurrent ordering | #26 | Hanya 1 berhasil, stok 0 |
| T-08 | Double restock | #33 | Stok tidak bertambah dua kali |
| T-09 | Transisi tidak sah | #32 | Ditolak dengan pesan validasi |
| T-10 | Kepemilikan pesanan | #37 | 403 untuk pesanan orang lain |
| T-11 | Walk-in order | #24 | Tersimpan tanpa akun + nama pelanggan |
| T-12 | Validasi rentang tanggal | #41 | Pesan kesalahan |
| T-13 | Akurasi laporan | #40 | Pesanan batal tidak dihitung |

## 7. Kepatuhan Ketentuan UTS

| Ketentuan | Bukti | Issue |
|---|---|---|
| Framework Laravel | `composer.json` `laravel/framework ^13` | #4 |
| PHP + MySQL | `compose.yaml` PHP 8.4, MySQL 8.4 | #4, #5 |
| MVC | `app/Models`, `app/Http/Controllers`, `resources/views` | #6, #14, #23 |
| Routing & controller | `routes/web.php` + controller per modul | #6, #14, #21 |
| Blade Template | Seluruh halaman `.blade.php` | #6 |
| Migration, model, seeder, Eloquent | `database/*` | #7, #13, #18, #11, #16 |
| CRUD | Menu (C/R/U + nonaktif), pesanan, stok | #14, #15 |
| Autentikasi | Login/logout/registrasi | #8, #10 |
| Middleware & hak akses | `EnsureRole`, Policy | #9 |
| Repository GitHub | Remote + commit | #3 |
| Kontribusi 2 anggota | Commit nyata keduanya | #48 (blocker #1) |
| Laporan PDF + screenshot | Laporan final | #47 |

## 8. Gap yang Sengaja Tidak Ditutup (Future Enhancement)

Payment gateway, notifikasi otomatis, cetak struk, manajemen bahan baku/resep, multi-kantin, loyalty/promo, aplikasi mobile native, role `owner` read-only. Semua **bukan** bagian backlog UTS.
