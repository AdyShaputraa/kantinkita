# Issue Backlog

Backlog ini adalah single source of truth pekerjaan implementasi. Setiap item ada di GitHub Issues repository `AdyShaputraa/kantinkita` dan terhubung ke milestone.

- Total issue: **50**
- Milestone: **9** (Phase 0 – Phase 8)
- Label: type, priority, area (lihat §7)
- Dependency ditulis eksplisit di body issue (`## Dependencies`) karena GitHub dependency API belum tersedia di semua paket.

## 1. Ringkasan per Milestone

| Milestone | Jumlah | Fokus |
|---|---|---|
| Phase 0 – Analysis and Foundation | 3 | Baseline, skema DB, konvensi |
| Phase 1 – Foundation and Authentication | 11 | Skeleton, Sail, layout, auth, role, seeder, Google login |
| Phase 2 – Menu and Inventory Management | 5 | CRUD menu, stok, seeder |
| Phase 3 – Ordering System | 9 | Katalog, keranjang, order atomik, walk-in, kode |
| Phase 4 – Payment and Order Processing | 7 | Verifikasi bayar, antrean, transisi, pembatalan |
| Phase 5 – Customer Experience | 4 | Riwayat, detail, filter, kepemilikan |
| Phase 6 – Dashboard and Reporting | 4 | Dashboard, laporan, akurasi |
| Phase 7 – Testing and Quality Assurance | 2 | Black box, NFR, regresi |
| Phase 8 – Finalization and UTS Submission | 5 | UI polish, README, ERD, PDF, kontribusi |

## 2. Daftar Issue

### Phase 0 — Analysis and Foundation

| # | Key | Judul | Prioritas | Depends on |
|---|---|---|---|---|
| #1 | P0-01 | [DOCS] Resolve requirement conflicts and approve analysis baseline | critical | — |
| #2 | P0-02 | [DATABASE] Finalize database schema and migration dependency plan | critical | #1 |
| #3 | P0-03 | [INFRA] Define project conventions, branching and commit workflow | high | #1 |

### Phase 1 — Foundation and Authentication

| # | Key | Judul | Prioritas | Depends on |
|---|---|---|---|---|
| #4 | P1-01 | [INFRA] Bootstrap Laravel 13 skeleton and Sail environment | critical | #2, #3 |
| #5 | P1-02 | [INFRA] Configure application environment for MySQL, timezone and locale | high | #4 |
| #6 | P1-03 | [FEATURE] Build base Blade layout, navigation and design tokens | high | #4 |
| #7 | P1-04 | [DATABASE] Add role and username authentication fields to users table | critical | #4 |
| #8 | P1-05 | [FEATURE] Implement login and logout with role-based redirect | critical | #5, #6, #7 |
| #9 | P1-06 | [FEATURE] Implement role middleware and route authorization | critical | #8 |
| #10 | P1-07 | [FEATURE] Implement customer registration | medium | #8 |
| #11 | P1-08 | [FEATURE] Create user seeder and factory for demo roles | high | #7 |
| #12 | P1-09 | [TEST] Add authentication and authorization feature tests | high | #8, #9, #10 |
| #49 | P1-10 | [FEATURE] Implement Google login with Laravel Socialite | high | #4, #7, #8, #9 |
| #50 | P1-11 | [TEST] Add Google OAuth authentication tests | high | #49 |

### Phase 2 — Menu and Inventory Management

| # | Key | Judul | Prioritas | Depends on |
|---|---|---|---|---|
| #13 | P2-01 | [DATABASE] Create menu_items migration, model and factory | high | #2, #7 |
| #14 | P2-02 | [FEATURE] Implement menu management CRUD | high | #13, #6, #9 |
| #15 | P2-03 | [FEATURE] Implement stock adjustment and availability status | high | #13, #14 |
| #16 | P2-04 | [FEATURE] Create menu seeder with demo catalog | medium | #13 |
| #17 | P2-05 | [TEST] Add menu management and stock validation tests | high | #14, #15 |

### Phase 3 — Ordering System

| # | Key | Judul | Prioritas | Depends on |
|---|---|---|---|---|
| #18 | P3-01 | [DATABASE] Create orders, order_items, payments and status log migrations | critical | #2, #7, #13 |
| #19 | P3-02 | [FEATURE] Implement order models, relationships and status enums | critical | #18 |
| #20 | P3-03 | [FEATURE] Implement concurrency-safe order code generator | critical | #19 |
| #21 | P3-04 | [FEATURE] Build menu catalog page with search and category filter | high | #15, #6 |
| #22 | P3-05 | [FEATURE] Implement shopping cart with Alpine.js | high | #21 |
| #23 | P3-06 | [FEATURE] Implement atomic online order creation | critical | #19, #20, #22 |
| #24 | P3-07 | [FEATURE] Implement walk-in order creation for cashier | high | #20, #23, #14 |
| #25 | P3-08 | [FEATURE] Build order confirmation and receipt page | medium | #23 |
| #26 | P3-09 | [TEST] Add order creation, stock and concurrency tests | critical | #23, #24 |

### Phase 4 — Payment and Order Processing

| # | Key | Judul | Prioritas | Depends on |
|---|---|---|---|---|
| #27 | P4-01 | [FEATURE] Implement payment verification by cashier | high | #23 |
| #28 | P4-02 | [FEATURE] Build cashier order queue page | high | #23, #27 |
| #29 | P4-03 | [FEATURE] Implement order status transitions and history logging | critical | #19, #23 |
| #30 | P4-04 | [FEATURE] Build kitchen queue page for kitchen staff | medium | #29 |
| #31 | P4-05 | [FEATURE] Implement order cancellation with stock restoration | high | #29 |
| #32 | P4-06 | [TEST] Add payment and status transition tests | high | #27, #29 |
| #33 | P4-07 | [TEST] Add cancellation and stock restoration tests | high | #31 |

### Phase 5 — Customer Experience

| # | Key | Judul | Prioritas | Depends on |
|---|---|---|---|---|
| #34 | P5-01 | [FEATURE] Build customer order history page | medium | #23 |
| #35 | P5-02 | [FEATURE] Build order detail page with status timeline | medium | #29, #34 |
| #36 | P5-03 | [FEATURE] Implement order search and filtering for cashier | medium | #28 |
| #37 | P5-04 | [TEST] Add order ownership and tracking tests | high | #34, #35, #36 |

### Phase 6 — Dashboard and Reporting

| # | Key | Judul | Prioritas | Depends on |
|---|---|---|---|---|
| #38 | P6-01 | [FEATURE] Build cashier operational dashboard | medium | #28, #29 |
| #39 | P6-02 | [FEATURE] Implement sales report with date range and best sellers | high | #29 |
| #40 | P6-03 | [TEST] Add sales report accuracy tests | high | #39 |
| #41 | P6-04 | [TEST] Add report filter validation tests | medium | #39, #36 |

### Phase 7 — Testing and Quality Assurance

| # | Key | Judul | Prioritas | Depends on |
|---|---|---|---|---|
| #42 | P7-01 | [TEST] Implement black box acceptance test suite | high | #33, #37, #40, #41 |
| #43 | P7-02 | [TEST] Verify non-functional requirements and run full regression | high | #42 |

### Phase 8 — Finalization and UTS Submission

| # | Key | Judul | Prioritas | Depends on |
|---|---|---|---|---|
| #44 | P8-01 | [FEATURE] Polish UI and accessibility | medium | #38 |
| #45 | P8-02 | [DOCS] Write README and installation guide | high | #43 |
| #46 | P8-03 | [DOCS] Produce ERD and database documentation | high | #18, #31 |
| #47 | P8-04 | [DOCS] Capture screenshots and compile UTS report PDF | critical | #44, #45, #46, #48 |
| #48 | P8-05 | [DOCS] Document task division and contribution evidence | critical | #1 |

## 3. Critical Path

```
#1 -> #2 -> #4 -> #7 -> #13 -> #18 -> #19 -> #20 -> #23 -> #27 -> #29 -> #31 -> #39 -> #43 -> #47
                        \-> #6 -> #8 -> #9 -/
```

Issue yang memblokir paling banyak pekerjaan: **#4** (skeleton), **#9** (otorisasi), **#18** (migration transaksi), **#23** (order atomik), **#29** (transisi status).

Login Google (#49) tidak berada di critical path operasional; dapat dikerjakan paralel setelah #9 selesai.

## 4. Pembagian Kerja (2 Anggota)

Pembagian ini menjaga dua alur paralel dengan titik sinkronisasi minimal. Setiap anggota tetap membuat commit bermakna (syarat UTS).

### Anggota A — Ady Shaputra (17241002): Foundation & Transaction Core
#1, #2, #3, #4, #5, #6, #7, #8, #9, #10, #11, #12, #18, #19, #20, #21, #22, #23, #25, #26, #27, #29, #32, #49, #50

### Anggota B — Muhammad Naufal Putra Nadyn (17241030): Inventory, Operations & Reporting
#13, #14, #15, #16, #17, #24, #28, #30, #31, #33, #34, #35, #36, #37, #38, #39, #40, #41

### Bersama
#42, #43, #44, #45, #46, #47, #48

Catatan:
- Anggota B dapat mulai #13–#17 paralel dengan #4–#9 (migration menu hanya bergantung pada #2 dan #7).
- #24 (walk-in) dikerjakan B setelah A menyelesaikan #23 (service yang sama).
- #31 (pembatalan) dikerjakan B setelah A menyelesaikan #29 (transisi).
- Pertukaran review: setiap PR direview anggota lain agar ada jejak kolaborasi.

## 5. Definisi "Selesai" (Definition of Done)

Berlaku untuk semua issue:

1. Kode mengikuti konvensi (#3) dan lolos `pint --test` + `phpstan`.
2. Acceptance criteria pada issue tercentang seluruhnya.
3. Feature test relevan ditambahkan dan lulus pada MySQL (bukan hanya SQLite).
4. Tidak ada `.env`, kredensial, atau `vendor/` yang ter-commit.
5. Issue ditutup melalui PR yang menyebut `Closes #<nomor>`.
6. Dokumentasi terkait diperbarui bila perilaku berubah.

## 6. Hierarki Prioritas

| Prioritas | Issue |
|---|---|
| critical | #1, #2, #4, #7, #8, #9, #18, #19, #20, #23, #26, #29, #47, #48 |
| high | #3, #5, #6, #11, #12, #13, #14, #15, #17, #21, #22, #24, #27, #28, #31, #32, #33, #37, #39, #40, #42, #43, #45, #46, #49, #50 |
| medium | #10, #16, #25, #30, #34, #35, #36, #38, #41, #44 |
| low | — |

Tidak ada issue `priority:low` pada backlog UTS; item rendaj/pengembangan lanjutan sengaja **tidak** dibuatkan issue (lihat traceability §8).

## 7. Taksonomi Label

| Kelompok | Label |
|---|---|
| Type | `feature`, `bug`, `database`, `refactor`, `test`, `docs`, `security`, `infrastructure` |
| Priority | `priority:critical`, `priority:high`, `priority:medium`, `priority:low` |
| Area | `area:backend`, `area:frontend`, `area:database`, `area:auth`, `area:security`, `area:inventory`, `area:ordering`, `area:payment`, `area:reporting`, `area:testing`, `area:documentation` |

## 8. Aturan Anti-Duplikasi

- Satu issue = satu unit pekerjaan yang dapat diselesaikan dalam satu sesi dan diverifikasi.
- Perubahan kecil pada issue yang sama (mis. menambah satu validasi) tidak membuat issue baru; tambahkan ke acceptance criteria.
- Bug yang ditemukan saat pengujian **wajib** menjadi issue `bug` baru yang merujuk issue fitur asal.
- Sebelum membuat issue baru, cek daftar ini dan GitHub search terlebih dahulu.
