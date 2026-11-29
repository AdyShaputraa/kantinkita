# Arsitektur Sistem

Target: Laravel 13, PHP 8.4, MySQL 8.4, Blade, Tailwind CSS 4, Alpine.js 3, Heroicons (Blade UI Kit), Plus Jakarta Sans + Fraunces (Fontsource), Laravel Socialite (login Google), Vite, Sail/Docker.

> Status: rancangan. Belum ada kode di repository (lihat C-01).

## 1. Gaya Arsitektur

**Server-rendered MVC monolith** — paling sesuai ketentuan UTS (routing, controller, Blade, Eloquent) dan paling mudah dipahami mahasiswa. Tidak memakai SPA/Inertia/React.

```
Browser
  │  HTTP (session cookie, CSRF)
  ▼
routes/web.php
  │  middleware: web, auth, role:kasir, verified?
  ▼
Controller (tipis: validasi via FormRequest, panggil Service, return view/redirect)
  │
  ├── FormRequest  → validasi & otorisasi input
  ├── Policy/Gate  → otorisasi resource (pesanan milik siapa, role apa)
  ├── Service      → OrderService, StockService, ReportService (transaksi DB)
  └── Eloquent     → Model + relasi + cast enum
  │
  ▼
Blade view (layout + komponen) + Alpine.js (interaksi ringan) + Tailwind 4
  │
  ▼
MySQL 8.4
```

## 2. Struktur Direktori (yang akan dibuat)

```
app/
├── Enums/
│   ├── UserRole.php
│   ├── OrderStatus.php
│   ├── PaymentStatus.php
│   ├── PaymentMethod.php
│   ├── OrderType.php
│   └── MenuCategory.php
├── Http/
│   ├── Controllers/
│   │   ├── Auth/AuthController.php
│   │   ├── Auth/GoogleAuthController.php
│   │   ├── CatalogController.php
│   │   ├── OrderController.php          # pemesan: create, store, show
│   │   ├── OrderHistoryController.php   # pemesan: index, show
│   │   ├── Kasir/
│   │   │   ├── DashboardController.php
│   │   │   ├── MenuController.php
│   │   │   ├── StockController.php
│   │   │   ├── OrderQueueController.php
│   │   │   ├── PaymentController.php
│   │   │   ├── CancellationController.php
│   │   │   └── ReportController.php
│   │   └── Dapur/KitchenQueueController.php
│   ├── Middleware/EnsureRole.php
│   └── Requests/
│       ├── StoreOrderRequest.php
│       ├── StoreWalkInOrderRequest.php
│       ├── StoreMenuRequest.php
│       ├── UpdateMenuRequest.php
│       ├── UpdateStockRequest.php
│       └── ReportFilterRequest.php
├── Models/ (User, MenuItem, Order, OrderItem, Payment, OrderStatusLog)
├── Policies/ (OrderPolicy.php)
├── Services/
│   ├── OrderCodeGenerator.php
│   ├── OrderService.php
│   └── ReportService.php
└── Providers/AppServiceProvider.php   # register gate/policy, paginator Tailwind

database/
├── migrations/ (lihat database-design.md)
├── factories/  (UserFactory, MenuItemFactory, OrderFactory, ...)
└── seeders/    (DatabaseSeeder, UserSeeder, MenuSeeder, DemoOrderSeeder)

resources/
├── css/app.css          # @import tailwind + fontsource + theme tokens
├── js/app.js            # Alpine + cart store
└── views/
    ├── layouts/app.blade.php, guest.blade.php
    ├── components/ (button, card, badge, status-badge, stock-badge,
    │                empty-state, input, modal, timeline, pagination)
    ├── auth/login.blade.php, register.blade.php
    ├── catalog/index.blade.php
    ├── orders/{create?,show,index}.blade.php
    ├── kasir/{dashboard,menus/*,orders/*,reports/index}.blade.php
    └── dapur/queue.blade.php
```

## 3. Routing Strategy

| Prefix | Middleware | Aktor | Keterangan |
|---|---|---|---|
| `/login`, `/register` | `guest` | Publik | Auth |
| `/auth/google/redirect`, `/auth/google/callback` | `guest`, `throttle` | Publik | OAuth Google (FR-021) |
| `/` | `auth` | Semua | Redirect sesuai role |
| `/katalog` | `auth` | Semua | FR-006 |
| `/pesanan` (POST) | `auth`, `role:pemesan` | Pemesan | FR-007 |
| `/pesanan/{order:kode_pesanan}` | `auth` | Pemesan pemilik / kasir | FR-016 + Policy |
| `/pesanan-saya` | `auth`, `role:pemesan` | Pemesan | FR-015 |
| `/kasir/*` | `auth`, `role:kasir` | Kasir | Dashboard, menu, stok, antrean, walk-in, laporan |
| `/dapur/*` | `auth`, `role:dapur` | Dapur | Antrean & update `siap_diambil` |

Aturan:
- Gunakan **route model binding** pada `kode_pesanan` untuk URL yang enak dibaca (`/pesanan/KNT-20261125-014`).
- Nama route resource: `kasir.menus.index`, `kasir.orders.index`, dst.
- Aksi non-CRUD memakai POST/PATCH dengan nama eksplisit (`kasir.orders.process`, `kasir.payments.verify`, `kasir.orders.cancel`).
- Tidak ada route `destroy` untuk menu (D-014).

## 3a. Alur Autentikasi

Dua jalur, satu guard:

1. **Username/password** — `AuthController`; berlaku untuk semua role.
2. **Google OAuth** — `GoogleAuthController` dengan Laravel Socialite; **hanya** membuat/masuk sebagai `pemesan`.

Alur Google:

```
GET /auth/google/redirect
  -> Socialite::driver('google')->scopes(['openid','email','profile'])->redirect()
GET /auth/google/callback
  -> user = Socialite::driver('google')->user()
  -> tolak bila email_verified = false
  -> cari users.google_id
  -> bila tidak ada: cari users.email
       -> jika role != pemesan: tolak (pesan generik)
       -> jika pemesan: isi google_id
  -> bila tetap tidak ada: buat user (role pemesan, password NULL)
  -> Auth::login(); session()->regenerate()
  -> redirect sesuai role
```

Konfigurasi: `config/services.php` → `google.client_id`, `client_secret`, `redirect`; sumber `.env` (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`). Tidak boleh `stateless()` (BR-050).

## 4. Tanggung Jawab Controller

Controller hanya: (1) otorisasi via Policy/Gate, (2) validasi via FormRequest, (3) memanggil Service/Model, (4) return view/redirect dengan flash message. Tidak ada `DB::transaction`, `lockForUpdate`, atau perhitungan stok di controller.

## 5. Service Layer

| Service | Tanggung jawab | Wajib? |
|---|---|---|
| `OrderCodeGenerator` | Membuat `KNT-YYYYMMDD-XXX` dengan retry duplikat | Ya |
| `OrderService` | `createOnline()`, `createWalkIn()`, `transition()`, `cancel()` — semuanya dalam `DB::transaction` | Ya |
| `ReportService` | Query agregat laporan & dashboard | Ya |
| `StockService` | Opsional: ekstraksi `lockForUpdate` + decrement/increment | Bila `OrderService` > ~200 baris |

Alasan service layer: tiga operasi (create, cancel, transition) dipakai oleh beberapa controller dan mengandung locking. Ini bukan overengineering, melainkan pemisahan tanggung jawab yang diuji terpisah.

## 6. Model & Relasi

```php
User:      orders() [pemesan], handledOrders() [kasir], statusLogs()
MenuItem:  orderItems()
Order:     pemesan(), kasir(), items(), payment(), statusLogs()
OrderItem: order(), menu()
Payment:   order()
OrderStatusLog: order(), user()
```

Cast enum pada `role`, `status_pesanan`, `status_bayar`, `metode_bayar`, `kategori`, `tipe_pesanan`. Uang memakai `decimal:2`.

## 7. Middleware & Otorisasi

- `EnsureRole` (alias `role`) — memeriksa `$request->user()->role`, mendukung `role:kasir,dapur`.
- `auth` — semua halaman kecuali login/registrasi.
- Policy `OrderPolicy`:
  - `view` — pemilik, kasir, atau dapur (dapur hanya antrean aktif).
  - `cancel` — kasir & status `menunggu_konfirmasi`.
  - `verifyPayment` — kasir.
  - `transitionTo` — matriks D-011.
- Gate tambahan: `manage-menu`, `view-reports` (kasir).

## 8. Form Request & Validasi

Semua input melalui FormRequest; pesan error berbahasa Indonesia. Contoh aturan penting:

```php
// StoreOrderRequest
'items'                 => ['required', 'array', 'min:1'],
'items.*.menu_id'       => ['required', 'integer', 'exists:menu_items,id'],
'items.*.jumlah'        => ['required', 'integer', 'min:1'],
'metode_bayar'          => ['required', Rule::enum(PaymentMethod::class)],
'catatan_pesanan'       => ['nullable', 'string', 'max:500'],

// ReportFilterRequest
'tanggal_mulai'   => ['required', 'date'],
'tanggal_akhir'   => ['required', 'date', 'after_or_equal:tanggal_mulai'],
```

Validasi stok **tidak** diserahkan ke FormRequest (butuh data terkini + lock); dilakukan di `OrderService` dan hasilnya `ValidationException` dengan pesan sisa stok.

## 9. Strategi Blade

- `layouts/app.blade.php` — shell aplikasi (sidebar/topbar sesuai role, flash message, `@stack`).
- `layouts/guest.blade.php` — login/registrasi.
- Komponen anonim: `x-button`, `x-card`, `x-input`, `x-badge`, `x-status-badge`, `x-stock-badge`, `x-alert`, `x-empty-state`, `x-modal`, `x-timeline`, `x-pagination`, `x-nav-list`, `x-sidebar`.
- Layout sebagai komponen: `x-layouts.app`, `x-layouts.guest`, `x-layouts.error`.
- Layout guest dipakai halaman login dan registrasi; `/` mengarahkan pengunjung ke login.
- Semua teks UI berbahasa Indonesia; format uang via helper `Rp` (`number_format($v, 0, ',', '.')`).
- Tidak ada query di Blade; data disiapkan controller.

## 10. Strategi Alpine.js

| Interaksi | Implementasi |
|---|---|
| Keranjang belanja di halaman katalog | Satu komponen `x-data="cart()"` + `Alpine.store`/modul; item disimpan di memori + `localStorage` (opsional) |
| Tambah/kurangi qty, hapus item | Metode Alpine, batas maksimum = stok |
| Modal konfirmasi batal / verifikasi bayar | `x-modal` + `x-show` + focus trap sederhana |
| Dropdown status | Select native; form submit biasa (tanpa AJAX) |
| Notifikasi flash | Auto-hide `x-init` + `setTimeout` |

Prinsip: Alpine hanya untuk interaksi klien; semua keputusan bisnis tetap di server. Tanpa AJAX pada MVP (form POST + redirect) agar mudah diuji.

## 11. Konfigurasi & Lingkungan

- `.env`: `APP_TIMEZONE=UTC`, `APP_DISPLAY_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=en`, `DB_CONNECTION=mysql`, kredensial Sail, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`.
- Waktu disimpan UTC; tampilan memakai helper `local_time()`/`local_date()` (D-030). Kode pesanan memakai `now('Asia/Jakarta')`.
- Pesan validasi Indonesia ada di `lang/id/validation.php` (+ `auth`, `pagination`, `passwords`).
- `config/app.php` locale `id` untuk pesan validasi (bila tersedia) atau pesan kustom di FormRequest.
- Vite: satu entry `resources/css/app.css` + `resources/js/app.js`; font Fontsource diimpor di CSS.
- Sail: `compose.yaml` PHP 8.4 + MySQL 8.4; `./vendor/bin/sail up -d`.
- Storage: tidak ada upload file pada MVP.

## 12. Non-Goals (jangan dikerjakan)

API publik, SPA, payment gateway, notifikasi, multi-kantin, cetak struk thermal, manajemen bahan baku, role owner terpisah.

## 13. Kepatuhan UTS → Implementasi

| Ketentuan UTS | Bukti yang harus ada |
|---|---|
| Laravel | `composer.json` (`laravel/framework ^13`) |
| PHP + MySQL | `compose.yaml` (PHP 8.4, MySQL 8.4) + `.env` |
| MVC | Struktur `app/Models`, `app/Http/Controllers`, `resources/views` |
| Routing & controller | `routes/web.php` + controller per modul |
| Blade | Semua halaman `.blade.php` |
| Migration, model, seeder, Eloquent | `database/migrations`, `database/seeders`, relasi model |
| CRUD | Menu (C-R-U + nonaktif), pesanan (C-R + status), stok (U) |
| Autentikasi | Login/logout/registrasi |
| Middleware & hak akses | `EnsureRole`, Policy, feature test 403 |
| GitHub + 2 kontributor | Commit kedua anggota, README, screenshot |
| Laporan PDF | Screenshot, ERD, link repo, pembagian tugas |
