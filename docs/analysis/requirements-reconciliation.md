# Rekonsiliasi Kebutuhan

Dokumen ini membandingkan seluruh artefak: kebutuhan fungsional, non-fungsional, stakeholder, use case, activity diagram, sequence diagram, ERD, kamus data, wireframe, skenario black box, dan ketentuan UTS. Setiap konflik diberi ID `C-xx`; keputusan yang diambil dirujuk ke `docs/project/decision-log.md` (`D-xx`) dan pertanyaan terbuka ke `docs/project/open-questions.md` (`Q-xx`).

**Prinsip**: tidak ada konflik yang diselesaikan diam-diam. Jika keputusan belum bisa diambil karena informasi tidak tersedia, statusnya `OPEN`.

## Ringkasan Temuan

| ID | Temuan | Tingkat | Keputusan |
|---|---|---|---|
| C-01 | Repository belum berisi aplikasi Laravel; klaim stack belum terbukti | **Kritis** | D-002 / Q-01 |
| C-02 | Stakeholder Pengelola tidak punya role/use case | Tinggi | D-003 |
| C-03 | Walk-in tidak punya akun, tetapi `ORDERS.user_id` wajib & tidak ada nama pelanggan | **Kritis** | D-004 |
| C-04 | Status pembayaran punya 3 penamaan berbeda | Tinggi | D-005 |
| C-05 | Kardinalitas pembayaran tidak konsisten (`o|` vs 1:1 wajib) | Sedang | D-006 |
| C-06 | Nasib pembayaran saat pesanan dibatalkan tidak dijelaskan | Sedang | D-007 |
| C-07 | Label status pesanan tidak konsisten & menyimpan spasi | Sedang | D-008 |
| C-08 | Log status awal berisi `status_lama = "-"` pada kolom NOT NULL | Rendah | D-009 |
| C-09 | Batas pembatalan ambigu ("sebelum Diproses atau Selesai") | Tinggi | D-010 |
| C-10 | Dapur berpotensi mengubah semua status | Sedang | D-011 |
| C-11 | `status_ketersediaan` redundan dengan stok & aktif | Sedang | D-012 |
| C-12 | Kategori tanpa tabel master, tetapi dipakai sebagai filter | Rendah | D-013 |
| C-13 | Tidak ada aturan hapus menu | Rendah | D-014 |
| C-14 | Kode pesanan rawan duplikat & overflow `XXX` | Tinggi | D-015 |
| C-15 | Basis tanggal laporan (pesanan vs pembayaran) tidak jelas | Sedang | D-016 |
| C-16 | KNF-05 (99%) tidak dapat diverifikasi | Rendah | NFR-005 |
| C-17 | Registrasi pemesan tidak ada di dokumen | Tinggi | Q-02 |
| C-18 | Tidak ada email & alur reset password | Sedang | D-018 / Q-03 |
| C-19 | "Seluruh pengguna" vs prasyarat login | Rendah | D-017 |
| C-20 | Pesanan belum dibayar menahan stok tanpa batas waktu | Tinggi | Q-05 |
| C-21 | UTS wajib 2 anggota; laporan hanya 1 anggota | **Kritis** | Q-04 |
| C-22 | Laporan UTS belum memuat implementasi, screenshot, dan bukti commit | Tinggi | P8 (issues) |
| C-23 | Nama tabel `ORDERS_ITEMS` vs `ORDER_ITEMS` | Rendah | D-019 |
| C-24 | Sequence diagram menaruh query di controller (tanpa service) | Rendah | D-020 |
| C-25 | Wireframe menampilkan "Kode Baru" sebelum pesanan disimpan | Rendah | D-021 |
| C-26 | Istilah "Pendapatan Lunas" di dashboard ambigu | Sedang | D-022 |
| C-27 | Permintaan login Google bertentangan dengan D-018 (tanpa email, tanpa package) | Tinggi | D-028, D-029 |

---

## C-01 — Repository Belum Berisi Aplikasi

**Bukti**: isi `kantin-kita` saat inspeksi hanya `.git`, `.gitignore`, `LICENSE`, `README.md`, `docs/`. Tidak ada `composer.json`, `artisan`, `app/`, `routes/`, `database/`, `resources/`, `vite.config.*`, maupun `compose.yaml`. `git log` hanya memuat satu commit "Initial commit".

**Klaim yang tidak terbukti**: Laravel 13, PHP 8.4 (Docker), MySQL 8.4, Sail, Tailwind 4, Alpine 3, Heroicons, Fontsource, Vite.

**Bukti lingkungan lokal**:
- `../laravel-blade/laravel-13-blade` = Laravel `^13.17` + Fortify + Tailwind 4 + Vite, **tanpa** Sail, Alpine, Heroicons, Fontsource.
- `../laravel-app` = Sail (PHP 8.4, MySQL 8.4) tetapi Inertia + React, bukan Blade.
- Tidak ada satu proyek pun yang cocok 100% dengan stack yang diklaim.

**Dampak**: pekerjaan Phase 1 harus dimulai dari penyiapan skeleton; tidak ada fitur existing yang boleh dianggap selesai.

**Keputusan**: D-002. **Blocker**: Q-01.

## C-02 — Pengelola Tanpa Role

Pengelola/Pemilik disebut di Tabel 3 dengan kepentingan laporan, tetapi tidak muncul di Tabel 9 (aktor), tidak punya use case, dan `role` hanya menyebut "pemesan, kasir, dapur".

**Rekomendasi**: 3 role saja; kebutuhan pengelola dipenuhi halaman laporan yang diakses `kasir`. Role `owner` read-only dicatat sebagai future enhancement. Alasan: menghindari kompleksitas otorisasi tanpa kebutuhan fungsional baru, dan UTS hanya menuntut demonstrasi middleware/hak akses.

## C-03 — Walk-in Order

Tiga masalah sekaligus:
1. `ORDERS.user_id` = FK **NOT NULL**, padahal KF-05 & UC-05 mengizinkan pesanan tanpa akun.
2. Tidak ada kolom nama pelanggan, padahal wireframe 3 menampilkan "Rina (Walk)".
3. Tidak ada penanda jenis pesanan (online vs walk-in).

**Keputusan D-004**:
- `user_id` → nullable, `nullOnDelete`.
- Tambah `nama_pemesan` (snapshot nama; untuk online diisi dari `users.nama_lengkap`).
- Tambah `tipe_pesanan` enum `online|walk_in`.
- `kasir_id` nullable (NULL untuk pesanan online mandiri).
- Untuk walk-in: `user_id = NULL`, `kasir_id` wajib.

Kolom tambahan ini punya alasan bisnis eksplisit dan tidak menambah tabel.

## C-04 — Penamaan Status Pembayaran

| Lokasi | Nilai |
|---|---|
| KF-07 (hal. 13) | Menunggu Pembayaran, Lunas, Dibatalkan |
| Tabel 18 (hal. 29) | Menunggu, Lunas, Dibatalkan |
| Sequence diagram (hal. 24) | status="Menunggu" |

**Keputusan D-005**: nilai database `menunggu`, `lunas`, `dibatalkan`; label UI "Menunggu Pembayaran", "Lunas", "Dibatalkan".

## C-05 — Kardinalitas Pembayaran

ERD: `ORDERS ||--o| PAYMENTS` (0..1). Kamus data: `order_id` FK + **UQ** (1:1). Sequence diagram membuat payment setiap kali pesanan dibuat. Jadi relasinya **wajib 1:1**, bukan opsional.

**Dampak**: migration harus `unique()` + `NOT NULL`, dan pembuatan order wajib menyertakan pembayaran dalam transaksi yang sama.

## C-06 — Pembayaran Saat Pesanan Dibatalkan

Tabel 18 menyediakan status `Dibatalkan`, tetapi tidak ada aturan kapan dipakai. Jika tidak diikat, laporan bisa menghitung pembayaran "lunas" milik pesanan batal (risiko ganda).

**Keputusan D-007**: pembatalan pesanan selalu mengubah pembayaran menjadi `dibatalkan` dalam transaksi yang sama.

## C-07 — Label & Penyimpanan Status Pesanan

Laporan memakai label berspasi (`Menunggu Konfirmasi`, `Siap Diambil`), wireframe memakai `[Menunggu]`, dan kolom DB `VARCHAR(25)`.

**Keputusan D-008**: simpan slug `menunggu_konfirmasi`, `diproses`, `siap_diambil`, `selesai`, `dibatalkan`; label tampilan dipetakan oleh PHP enum. Ini menghindari spasi/kapitalisasi tidak konsisten dan memudahkan query.

## C-08 — Log Status Awal

Sequence diagram: `simpanLogStatus(order_id, "-", "Menunggu Konfirmasi")`, sedangkan `status_lama VARCHAR(25)` NOT NULL dan `user_id` FK NOT NULL.

**Keputusan D-009**: `status_lama` nullable (NULL = status awal), `user_id` NOT NULL diisi pembuat pesanan. Alternatif "-" ditolak karena menyulitkan query.

## C-09 — Batas Pembatalan

- KF-11: "dibatalkan sebelum berstatus **Diproses atau Selesai**".
- UC-08: "sebelum diproses".
- Tabel 4: "sebelum diproses".
- Kriteria Penerimaan #3 & Tabel 21 #4: contoh pada status Menunggu Konfirmasi.

Frasa KF-11 secara harfiah dapat dibaca "boleh batal saat Siap Diambil", yang bertentangan dengan aturan bisnis lain. **Keputusan D-010**: pembatalan hanya dari `menunggu_konfirmasi`. Alasan: pesanan `diproses` sudah memakai bahan; `siap_diambil` sudah menjadi makanan siap saji; pembatalan setelah itu bukan "pembatalan biasa" (aturan #11) dan berada di luar lingkup.

## C-10 — Kewenangan Dapur

UC-07: "Admin/Kasir **atau** Bagian Dapur mengubah status pesanan secara berurutan". Jika diterapkan literal, dapur bisa menandai `selesai` atau `dibatalkan`.

**Keputusan D-011**: transisi dibatasi per role (lihat `business-rules.md` matriks transisi). Kasir boleh seluruh transisi yang sah; dapur hanya `diproses → siap_diambil`.

## C-11 — `status_ketersediaan` Redundan

Kolom ini = fungsi dari `stok` dan `aktif`. Menyimpannya membuat dua sumber kebenaran yang bisa berbeda (mis. stok 5 tetapi status "Habis").

**Keputusan D-012**: tidak disimpan; dibuat sebagai accessor/model attribute. Bila dosen menuntut kolom sesuai kamus data, alternatifnya sinkronisasi di observer — didokumentasikan sebagai opsi, bukan default.

## C-12 — Kategori Menu

Tidak ada tabel kategori, hanya `VARCHAR(50)` dengan contoh 3 nilai. Wireframe memakai filter kategori.

**Keputusan D-013**: enum PHP 3 nilai + validasi; tidak menambah tabel `categories` karena tidak ada kebutuhan CRUD kategori di laporan.

## C-13 — Penghapusan Menu

KF-02 hanya menyebut "menonaktifkan". Tidak ada aturan untuk hapus permanen, sementara `order_items.menu_id` mereferensikan menu.

**Keputusan D-014**: tidak ada fitur hapus; `aktif = false`. FK `restrictOnDelete` sebagai pengaman.

## C-14 — Kode Pesanan

Format `XXX` = 3 digit. Risiko: (a) dua request bersamaan mendapat nomor sama; (b) > 999 pesanan/hari.

**Keputusan D-015**:
- Unique index pada `kode_pesanan`.
- Generate di dalam transaksi, ambil nomor terakhir hari itu, retry maksimal 3 kali bila terjadi duplicate key.
- Padding minimal 3 digit; jika urutan > 999, gunakan 4 digit (tetap unik, menyimpang dari contoh format — dicatat sebagai edge case).
- Tidak menambah tabel sequence (alasan: volume kantin kampus jauh di bawah 999/hari; tabel tambahan menambah kompleksitas tanpa manfaat).

## C-15 — Basis Tanggal Laporan

Laporan menyebut "berdasarkan rentang tanggal" tanpa menjelaskan tanggal pesanan atau tanggal pembayaran. Contoh filter 25/11/2026 memakai pesanan tanggal 25 Nov.

**Keputusan D-016**: filter memakai `orders.created_at` (tanggal pesanan). Alasan: konsisten dengan kode pesanan `KNT-YYYYMMDD` dan riwayat; pembayaran diverifikasi pada hari yang sama pada operasional kantin.

## C-16 — KNF-05 Tidak Terverifikasi

Target 99% uptime memerlukan monitoring produksi. Pada lingkungan UTS tidak ada bukti yang bisa dikumpulkan.

**Keputusan**: tetap dicatat sebagai target operasional; verifikasi dibatasi pada health check (`/up`), prosedur restart, dan dokumentasi deployment. **Jangan** mengklaim 99% tercapai.

## C-17 — Registrasi

Tidak ada use case registrasi. Semua aktor diasumsikan sudah punya akun. Untuk aplikasi nyata, pemesan harus bisa mendaftar; jika tidak, akun harus dibuat manual oleh kasir.

**Rekomendasi**: registrasi mandiri untuk `pemesan` (FR-002) + seeder untuk staf. Status: **OPEN** (Q-02) karena mengubah ruang lingkup.

## C-18 — Email & Reset Password

`USERS` tidak punya email; login memakai username. Laravel default (dan Fortify) memakai email. Tanpa email, reset password mandiri tidak mungkin.

**Keputusan D-018**: login berbasis username, tanpa verifikasi email, tanpa reset password mandiri. Reset dilakukan lewat `artisan tinker`/seeder (didokumentasikan). Tidak menambah kolom email. Bila dosen mensyaratkan reset password, tambahkan email nullable + flow reset (Q-03).

**Revisi (D-029)**: kolom `email` dan `google_id` tetap ditambahkan untuk login Google, dan `password` menjadi nullable. Reset password mandiri tetap tidak termasuk MVP.

## C-19 — Akses Katalog

KF-03: tampil "kepada seluruh pengguna". UC-04 prasyarat: "Pemesan telah berhasil login". Wireframe menampilkan "Akun: Naufal".

**Keputusan D-017**: katalog hanya untuk pengguna terautentikasi (semua role). Guest diarahkan ke login. Katalog publik dicatat sebagai future enhancement.

## C-20 — Stok Tertahan pada Pesanan Belum Dibayar

Stok dipotong saat pesanan dibuat, tetapi tidak ada aturan kedaluwarsa untuk pesanan yang tidak pernah dibayar. Pada jam sibuk ini bisa mengunci stok.

**Dampak**: risiko operasional nyata; tidak ada KF yang menanganinya.
**Rekomendasi**: status `dibatalkan` otomatis setelah N menit (mis. 30) oleh scheduled command + pengembalian stok, atau tombol batal manual oleh kasir. **Status: OPEN** (Q-05). Untuk MVP, kasir dapat membatalkan manual (FR-014) sehingga stok tidak terkunci permanen.

## C-21 — Jumlah Anggota Kelompok

UTS: "Proyek dikerjakan secara berkelompok, terdiri dari 2 orang" dan "Kedua anggota wajib berkontribusi melalui commit". Laporan UTS hanya mencantumkan **Muhammad Naufal Putra Nadyn (17241030)** pada halaman judul dan lembar pengesahan.

**Status: OPEN (Q-04), blocker untuk penilaian.** Perlu nama + NIM anggota kedua dan pembagian tugas. Backlog dirancang agar mudah dibagi dua alur paralel (lihat `issue-backlog.md` bagian pembagian kerja).

## C-22 — Kelengkapan Laporan UTS

Ketentuan UTS mewajibkan laporan PDF berisi identitas, deskripsi sistem, **implementasi website (screenshot)**, struktur database/ERD, link repository + screenshot commit, dan pembagian tugas. Laporan saat ini adalah dokumen analisis-perancangan tanpa screenshot implementasi dan tanpa link repository.

**Dampak**: Phase 8 wajib menghasilkan laporan baru/terbaru. Tidak boleh mengumpulkan laporan lama.

## C-23 — Nama Tabel

Kamus data menulis `ORDERS_ITEMS` (hal. 29), ERD menulis `ORDER_ITEMS`. **Keputusan D-019**: gunakan `order_items` (konsisten dengan ERD dan konvensi Laravel).

## C-24 — Sequence Diagram vs Arsitektur

Sequence diagram menempatkan `cekStokMenu`, `simpanOrders`, `kurangiStokMenu` di `PesananController`. Ini bukan pola Laravel yang sehat untuk logika transaksional.

**Keputusan D-020**: controller memvalidasi & mendelegasikan ke `OrderService` (dan `StockService` bila perlu). Controller tetap tipis; service menangani transaksi, lock, dan pembuatan kode. Ini bukan overengineering karena ada 3 operasi kompleks (create, cancel, transition) yang dipakai beberapa controller.

## C-25 — Kode Pesanan Ditampilkan Sebelum Dibuat

Wireframe 1 (Gambar 6) menampilkan "Kode Baru: KNT-20261125-014" di panel keranjang, padahal pesanan belum disimpan dan stok belum divalidasi.

**Dampak**: jika diimplementasikan literal, kode bisa tampil untuk pesanan yang gagal dibuat.
**Keputusan D-021**: kode dibuat saat submit berhasil dan ditampilkan di halaman ringkasan; panel keranjang tidak menampilkan kode. Penyimpangan dari wireframe ini dicatat di `ui-page-mapping.md`.

## C-26 — Istilah "Pendapatan Lunas" pada Dashboard

Gambar 8 menampilkan "Pendapatan Lunas: Rp 485.000" tanpa definisi. Bisa berarti (a) semua pembayaran lunas hari ini, atau (b) hanya pesanan Selesai + Lunas seperti laporan.

**Keputusan D-022**: gunakan definisi yang sama dengan laporan (BR-043) agar angka dashboard dan laporan tidak berbeda. Label UI diubah menjadi "Pendapatan (Selesai & Lunas)".

---

## C-27 — Login Google vs Keputusan Tanpa Email/Package

Permintaan pemilik produk: pemesan dapat login dengan akun Google. Ini bertabrakan dengan tiga keputusan sebelumnya:
1. D-018: autentikasi tanpa package tambahan, tanpa email.
2. D-018: `users` hanya punya `username`, tanpa `email`.
3. Skema `users.password` NOT NULL.

**Keputusan D-028/D-029**:
- `laravel/socialite` diizinkan sebagai **pengecualian resmi** (alasan: kebutuhan produk eksplisit; tidak ada kemampuan bawaan Laravel untuk OAuth provider).
- Tambah `users.email` (nullable, unique) dan `users.google_id` (nullable, unique); `password` menjadi nullable.
- Login Google **hanya** menghasilkan role `pemesan`. Staf tetap username/password.
- Penautan akun hanya melalui `google_id`; fallback email hanya bila `email_verified` true, dan akun staf ditolak.
- Reset password mandiri tetap di luar lingkup.

**Dampak**: FR-021, NFR-013, BR-046..BR-050, migration users (#49), test (#50). Dokumen skema dan arsitektur diperbarui.

---

## Pemeriksaan Silang Artefak

| Artefak | Status | Catatan |
|---|---|---|
| Kebutuhan vs Use Case | 12/12 KF terpetakan ke UC | Registrasi (FR-002) belum punya UC |
| Use Case vs Activity Diagram | Konsisten | Activity hanya menggambarkan alur utama + cabang batal |
| Activity vs Sequence | Konsisten | Sequence tidak menggambarkan pembatalan/restorasi — perlu sequence tambahan saat implementasi (tidak wajib untuk UTS) |
| ERD vs Kamus Data | 6 entitas cocok | Perbedaan: `ORDERS_ITEMS` vs `ORDER_ITEMS`; walk-in tidak terakomodasi |
| Database vs Wireframe | Sebagian | Nama pelanggan walk-in tidak ada di ERD; 3 wireframe terpetakan |
| Wireframe vs Kebutuhan | 3/3 halaman | Halaman login, kelola menu, antrean dapur, detail pesanan belum dibuat wireframe-nya |
| Skenario Black Box | 6 skenario | Belum mencakup konkurensi, double restock, akses lintas pengguna, validasi tanggal — ditambahkan di Phase 7 |
| Ketentuan UTS | Sebagian | Laravel/MySQL/MVC/dll belum ada bukti; anggota kedua belum ada; laporan belum final |
