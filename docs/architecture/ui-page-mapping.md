# Pemetaan Halaman UI

Basis: 3 wireframe laporan (Gambar 6–8, hal. 30–32). Halaman tambahan ditandai `Turunan` dan wajib konsisten dengan proses bisnis.

## 1. Ringkasan Halaman

| # | Halaman | Route | Aktor | Wireframe | Sumber |
|---|---|---|---|---|---|
| P-01 | Login | `GET/POST /login` | Publik | — | Turunan (UC-01) |
| P-02 | Registrasi | `GET/POST /register` | Publik | — | Turunan (FR-002, Q-02) |
| P-03 | Katalog & Keranjang | `GET /katalog` | Pemesan, Kasir, Dapur | Gambar 6 | Eksplisit |
| P-04 | Ringkasan Pesanan | `GET /pesanan/{kode}` | Pemesan (pemilik) | Gambar 7 (kartu) | Eksplisit |
| P-05 | Riwayat & Pelacakan | `GET /pesanan-saya` | Pemesan | Gambar 7 | Eksplisit |
| P-06 | Dashboard Kasir | `GET /kasir/dashboard` | Kasir | Gambar 8 | Campuran |
| P-07 | Kelola Menu | `GET /kasir/menus` | Kasir | — | Turunan (KF-02) |
| P-08 | Form Menu | `GET/POST /kasir/menus/create`, `GET/PUT /kasir/menus/{id}/edit` | Kasir | — | Turunan |
| P-09 | Kelola Stok Cepat | `PATCH /kasir/menus/{id}/stok` (inline) | Kasir | Gambar 8 (widget) | Eksplisit |
| P-10 | Antrean Kasir | `GET /kasir/orders` | Kasir | Gambar 8 (tabel) | Eksplisit |
| P-11 | Detail Pesanan (Kasir) | `GET /kasir/orders/{kode}` | Kasir | — | Turunan |
| P-12 | Input Walk-in | `GET/POST /kasir/orders/walk-in` | Kasir | Tombol di Gambar 8 | Eksplisit |
| P-13 | Laporan Penjualan | `GET /kasir/reports` | Kasir | Gambar 8 (filter) | Eksplisit |
| P-14 | Antrean Dapur | `GET /dapur/queue` | Dapur | — | Turunan (Tabel 3 & 9) |
| P-15 | 403 / 404 | — | Semua | — | Turunan |

## 2. Detail Halaman

### P-01 — Login (`auth/login.blade.php`)

- **Tujuan**: autentikasi.
- **Komponen**: logo/nama kantin, input username, password, tombol "Masuk", tautan registrasi, tombol "Masuk dengan Google" (aktif setelah #49).
- **Aksi**: submit login; login Google (setelah #49); error generik.
- **Catatan**: `/` mengarahkan pengunjung ke halaman ini; pengguna yang sudah login diarahkan ke halaman awal sesuai peran.
- **Catatan**: tidak ada "lupa password" (D-018).

### P-02 — Registrasi (`auth/register.blade.php`)

- **Tujuan**: membuat akun pemesan.
- **Komponen**: nama lengkap, username, no. kontak (opsional), password, konfirmasi, tombol "Daftar dengan Google".
- **Aksi**: submit; role selalu `pemesan`.

### P-03 — Katalog & Keranjang (`catalog/index.blade.php`)

Berdasarkan Gambar 6:

| Zona | Isi |
|---|---|
| Header | Nama kantin, nav `Katalog` / `Pesanan Saya`, nama akun, logout |
| Filter | Input cari nama menu, chip/dropdown kategori (Semua, Makanan Utama, Camilan, Minuman) |
| Grid menu | Kartu: nama, kategori, harga, stok + badge Tersedia/Habis, tombol `+ Tambah` (disabled jika Habis) |
| Panel keranjang | Item + qty (+/−), subtotal per item, catatan pesanan (textarea), metode bayar (radio Tunai/QRIS/Transfer), total, tombol "Konfirmasi & Buat Pesanan" |
| Kosong | Empty state "Keranjang masih kosong" + tombol nonaktif |

- **Aksi**: tambah item, ubah qty, hapus item, submit pesanan.
- **Validasi klien**: qty ≤ stok; keranjang ≥ 1 item. Validasi server tetap wajib.
- **Alpine**: `x-data="cart()"`, total reaktif.
- **Alur keluar**: sukses → P-04; gagal stok → toast/inline error + qty disesuaikan.

> Wireframe menampilkan "Kode Baru: KNT-20261125-014" di panel keranjang, padahal kode baru dibuat **setelah** pesanan tersimpan. Implementasi: tampilkan kode hanya setelah sukses (di P-04), bukan sebelum submit. Ini penyimpangan sadar dari wireframe (lihat C-25 di bawah).

### P-04 — Ringkasan Pesanan (`orders/show.blade.php`)

- **Komponen**: kode pesanan besar, tanggal, status badge, daftar item (nama, qty, harga snapshot, subtotal), catatan, metode & status bayar, total, timeline status.
- **Aksi**: "Lihat semua pesanan" → P-05.
- **Akses**: pemilik / kasir / dapur (terbatas).

### P-05 — Riwayat & Pelacakan (`orders/index.blade.php`)

Berdasarkan Gambar 7:

- **Komponen per kartu**: kode, tanggal & jam, total, rincian item + catatan, badge pembayaran, badge status pesanan, progress 4 tahap (`Menunggu` → `Diproses` → `Siap Diambil` → `Selesai`) dengan penanda batal.
- **Aksi**: buka detail; "Pesan Lagi" → P-03 (opsional, tidak wajib).
- **Empty state**: "Belum ada pesanan".

### P-06 — Dashboard Kasir (`kasir/dashboard.blade.php`)

Berdasarkan Gambar 8:

| Zona | Isi | Sumber data |
|---|---|---|
| Ringkasan hari ini | Jumlah pesanan aktif, total pendapatan lunas hari ini | `ReportService::todaySummary()` |
| Antrean masuk | Tabel: kode, pemesan, item & catatan, status bayar, status pesanan, aksi cepat | `orders` hari ini, status aktif |
| Tombol | `+ Input Pesanan Walk-in` | P-12 |
| Kelola stok cepat | Nama menu + input stok + simpan | `menu_items` |
| Tautan laporan | Form tanggal singkat | P-13 |

- **Aksi**: verifikasi bayar, ubah status, simpan stok, buka walk-in, buka laporan.
- **Catatan**: "Pendapatan Lunas" harus memakai definisi BR-043 (Selesai + Lunas), bukan semua pembayaran lunas.

### P-07/P-08 — Kelola Menu

- **Index**: tabel nama, kategori, harga, stok, status aktif, aksi (ubah, nonaktifkan/aktifkan).
- **Form**: nama, kategori (select), harga (number), stok awal, aktif (toggle).
- **Aksi**: simpan, kembali. Tidak ada tombol hapus (D-014).
- **Validasi**: nama wajib ≤100, harga > 0, stok ≥ 0, kategori valid.

### P-09 — Kelola Stok Cepat

- Inline pada P-06/P-07: input angka + tombol simpan.
- Menampilkan badge Tersedia/Habis yang berubah setelah simpan.
- Validasi: integer ≥ 0.

### P-10 — Antrean Kasir (`kasir/orders/index.blade.php`)

- **Filter**: kode (search), rentang tanggal, status pesanan, status bayar (FR-017).
- **Tabel**: kode, waktu, pemesan (nama + badge Walk-in), total, bayar, status, aksi.
- **Aksi**: detail (P-11), tandai lunas, proses, selesai, batalkan (sesuai status).
- **Pagination**: 15/hari, query string dipertahankan.

### P-11 — Detail Pesanan Kasir

- Rincian lengkap + timeline + panel aksi (verifikasi bayar, transisi status, batal).
- Menampilkan tombol hanya untuk aksi yang sah pada status saat ini.

### P-12 — Input Walk-in (`kasir/orders/walk-in.blade.php`)

- **Komponen**: input nama pelanggan, pencarian & pemilihan menu (sama seperti katalog), qty, catatan, metode bayar, total, tombol simpan.
- **Aksi**: simpan → kembali ke antrean dengan flash "Pesanan KNT-... dibuat".
- **Validasi**: nama wajib, minimal 1 item, stok cukup.

### P-13 — Laporan Penjualan (`kasir/reports/index.blade.php`)

Berdasarkan Gambar 8 (bagian laporan):

- **Filter**: tanggal mulai, tanggal akhir (default hari ini), tombol "Tampilkan".
- **Ringkasan**: jumlah transaksi selesai, total pendapatan lunas.
- **Tabel per menu**: nama menu, jumlah porsi terjual, subtotal pendapatan, urut menurun.
- **Empty/error**: "Belum ada data penjualan pada periode ini" / "Tanggal akhir tidak boleh lebih kecil dari tanggal mulai".

### P-14 — Antrean Dapur (`dapur/queue.blade.php`)

- **Filter**: hanya pesanan `diproses` (default) dan `siap_diambil`.
- **Kartu antrean**: kode, waktu masuk, daftar item + qty + catatan (ditonjolkan), tombol "Siap Diambil".
- **Urutan**: `updated_at` ascending (pesanan paling lama diproses lebih dulu).
- **Tanpa** data pembayaran/nominal (tidak relevan untuk dapur) — atau badge "Lunas" agar yakin pesanan sudah dibayar.

### P-15 — Halaman Error

- 403: "Anda tidak memiliki akses ke halaman ini" + tombol kembali.
- 404: "Pesanan/halaman tidak ditemukan".

## 3. Konsistensi Wireframe → Implementasi

| Elemen wireframe | Status | Catatan |
|---|---|---|
| Header + nav `Katalog`/`Pesanan Saya` | Dipertahankan | + menu khusus role kasir/dapur |
| Pencarian & filter kategori | Dipertahankan | Server-side (query string) |
| Badge Tersedia/Habis + stok | Dipertahankan | Dihitung dari stok |
| Keranjang samping + catatan + metode bayar | Dipertahankan | Alpine |
| "Kode Baru" di keranjang | **Diubah** | Kode dibuat setelah simpan; tampil di halaman ringkasan |
| Progress 4 tahap + status batal | Dipertahankan | Timeline 5 status |
| Ringkasan hari ini | Dipertahankan | Definisi pendapatan diperbaiki |
| Tabel antrean + `[Tandai Lunas]` | Dipertahankan | Aksi sesuai status |
| Kelola stok cepat | Dipertahankan | Inline form |
| Filter laporan tanggal | Dipertahankan | + validasi & empty state |
| "Rina (Walk)" | Dipertahankan | Butuh kolom `nama_pemesan` (D-004) |

## 4. Halaman yang Belum Ada Wireframe (dibuat saat implementasi)

| Halaman | Alasan |
|---|---|
| Login / Registrasi | Tidak digambar di laporan |
| Kelola Menu (index/form) | Hanya disebut di nav |
| Input Walk-in | Hanya tombol di dashboard |
| Antrean Dapur | Tidak digambar |
| Detail Pesanan | Disatukan dalam kartu riwayat |

Desain mengikuti design token yang sama (warna, tipografi, komponen) agar konsisten.
