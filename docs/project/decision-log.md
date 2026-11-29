# Decision Log

Setiap keputusan bersifat mengikat untuk implementasi sampai diubah melalui pembaruan dokumen ini. Format: `D-xxx`.

| ID | Keputusan | Alasan | Dampak |
|---|---|---|---|
| D-001 | Laporan PDF + Markdown menjadi sumber tunggal kebutuhan; konflik dicatat, bukan dipilih diam-diam. | Instruksi proyek & praktik analisis yang benar. | Semua dokumen merujuk ID FR/NFR/BR/UC. |
| D-002 | Repository `kantin-kita` disiapkan sebagai aplikasi Laravel 13 baru dengan stack yang diminta (Blade, Tailwind 4, Alpine 3, Heroicons, Fontsource, Sail 8.4/MySQL 8.4), bukan menyalin proyek lain. | Repo kosong; skeleton yang ada di mesin tidak memenuhi seluruh stack (C-01). | Phase 1 wajib menyiapkan skeleton. **Menunggu konfirmasi Q-01.** |
| D-003 | Hanya 3 role: `pemesan`, `kasir`, `dapur`. Pengelola dilayani oleh role `kasir` (akses laporan). Role `owner` read-only = future enhancement. | Pengelola tidak punya use case/role di laporan; menambah role berarti menambah kebutuhan yang tidak ada. | Matriks otorisasi 3 role; laporan tetap dapat diakses pengelola melalui akun kasir. |
| D-004 | Walk-in: `orders.user_id` nullable, tambah `nama_pemesan` + `tipe_pesanan`. `kasir_id` wajib untuk walk-in. | Tanpa ini KF-05 tidak dapat diimplementasikan (C-03). | 2 kolom tambahan pada `orders`; relasi `user()` nullable. |
| D-005 | Status pembayaran disimpan `menunggu`/`lunas`/`dibatalkan`, label UI "Menunggu Pembayaran"/"Lunas"/"Dibatalkan". | Menyatukan 3 penamaan (C-04). | Enum PHP + cast. |
| D-006 | Relasi pesanan–pembayaran 1:1 wajib; `payments.order_id` unique NOT NULL; dibuat dalam transaksi yang sama. | Kamus data + sequence diagram (C-05). | Order tanpa payment = bug; feature test wajib. |
| D-007 | Pembatalan pesanan ikut membatalkan pembayaran. | Menjaga konsistensi laporan (C-06). | Transaksi pembatalan menyentuh 2 tabel. |
| D-008 | Status pesanan disimpan sebagai slug snake_case; label Indonesia dipetakan di enum. | Menghindari spasi/kapitalisasi tidak konsisten (C-07). | Query & filter memakai slug. |
| D-009 | `order_status_logs.status_lama` nullable (NULL = status awal); `user_id` NOT NULL. | Menggantikan nilai "-" (C-08). | Timeline menampilkan "Pesanan dibuat". |
| D-010 | Pembatalan hanya dari `menunggu_konfirmasi`. | KF-11 ambigu; konsisten dengan UC-08 & kriteria penerimaan (C-09). | Tombol batal tidak tampil pada status lain. |
| D-011 | Transisi dibatasi per role: kasir semua transisi sah; dapur hanya `diproses → siap_diambil`. | UC-07 terlalu longgar (C-10). | Policy per aksi. |
| D-012 | `status_ketersediaan` tidak disimpan; dihitung dari `aktif` + `stok`. | Menghindari dua sumber kebenaran (C-11). | Accessor `status_ketersediaan`. |
| D-013 | Kategori = enum tetap (Makanan Utama, Camilan, Minuman), tanpa tabel master. | Tidak ada kebutuhan CRUD kategori (C-12). | Validasi `in:` + filter. |
| D-014 | Menu tidak dihapus; hanya `aktif = false`; FK `restrictOnDelete`. | KF-02 & integritas riwayat (C-13). | Tidak ada route `destroy`. |
| D-015 | Kode pesanan: unique index + generate dalam transaksi + retry 3×; padding 3 digit, overflow 4 digit. | Aman terhadap race & batas harian (C-14). | `OrderCodeGenerator`. |
| D-016 | Laporan memakai `orders.created_at` sebagai basis tanggal. | Konsisten dengan kode pesanan (C-15). | Filter `whereDate`/range pada `created_at`. |
| D-017 | Katalog hanya untuk pengguna login (semua role); guest → login. | Mengikuti prasyarat UC-04 (C-19). | Tidak ada route publik selain login/registrasi. |
| D-018 | Autentikasi memakai guard bawaan Laravel + controller kustom; **tanpa** Fortify/Breeze/Jetstream. Login via `username`; tanpa email & reset password mandiri. | Menghindari package tambahan; `users` tidak punya email (C-18). | `AuthController`, `users.username`, `password`. |
| D-019 | Nama tabel `order_items` (bukan `ORDERS_ITEMS`). | Konsistensi ERD & konvensi (C-23). | — |
| D-020 | Logika stok/pesanan di `OrderService` + `StockService`; controller tipis. | Transaksi & lock tidak layak di controller (C-24). | Struktur `app/Services`. |
| D-021 | Kode pesanan dibuat saat submit berhasil, ditampilkan di halaman ringkasan (bukan di keranjang). | Wireframe menampilkan kode sebelum pesanan ada (C-25). | UI keranjang tanpa kode. |
| D-022 | Dashboard memakai definisi pendapatan yang sama dengan laporan (Selesai + Lunas). | Menghindari dua angka berbeda (C-26). | Label "Pendapatan (Selesai & Lunas)". |
| D-023 | Registrasi mandiri untuk `pemesan` termasuk lingkup MVP (FR-002). | Q-02 disetujui; tanpa registrasi akun harus dibuat manual. | Halaman `/register`, role dipaksa di server. |
| D-024 | Tidak ada auto-cancel pesanan belum dibayar pada MVP; pembatalan manual oleh kasir. | Q-05; menghindari scheduler dan aturan yang tidak ada di laporan. | Risiko stok tertahan dimitigasi prosedur operasional. |
| D-025 | Pemesan tidak dapat membatalkan pesanannya sendiri. | Q-06; UC-08 aktornya Kasir. | Aksi batal hanya di route kasir. |
| D-026 | Jam operasional diasumsikan Senin–Jumat 07.00–17.00 untuk konteks KNF-05. | Q-08; target 99% butuh definisi periode. | KNF-05 tetap ditandai Operasional, bukan klaim teruji. |
| D-027 | Tidak ada unggah bukti pembayaran; verifikasi manual oleh kasir. | Q-10; di luar ruang lingkup laporan. | Tanpa storage/file upload pada MVP. |
| D-028 | `laravel/socialite` diizinkan untuk login Google. Pengecualian resmi terhadap aturan "tanpa package tambahan". | Permintaan produk eksplisit; Laravel tidak menyediakan OAuth provider bawaan. | Dependensi baru + config `services.google` + route OAuth. |
| D-029 | Skema `users` ditambah `email` (nullable, unique) dan `google_id` (nullable, unique); `password` menjadi nullable. Login Google selalu role `pemesan`; staf ditolak. | FR-021 membutuhkan identitas eksternal; D-018 bagian email/password digantikan. | Migration users (#49); akun Google tidak punya password. |
| D-030 | `APP_TIMEZONE=UTC` untuk penyimpanan, `APP_DISPLAY_TIMEZONE=Asia/Jakarta` untuk tampilan. Kode pesanan dan filter laporan memakai batas hari Asia/Jakarta lalu dikonversi ke UTC. | Menghindari bug batas tanggal pada laporan sekaligus mempertahankan penyimpanan UTC (NFR-012). | Helper `local_time()`/`local_date()`; laporan mengonversi rentang tanggal. |

## Keputusan yang Masih Terbuka

Tidak ada. Seluruh Q-01..Q-10 ditutup pada 29 November 2026 (lihat `open-questions.md`).

Perubahan keputusan tetap dimungkinkan melalui §Aturan Perubahan di bawah.

## Tim

| Anggota | NIM | Fokus |
|---|---|---|
| Ady Shaputra | 17241002 | Foundation, auth, transaction core (Phase 1 & 3) |
| Muhammad Naufal Putra Nadyn | 17241030 | Inventory, operations, reporting (Phase 2 & 4–6) |

## Aturan Perubahan

1. Perubahan keputusan wajib memperbarui `decision-log.md` **dan** dokumen terkait (`database-design.md`, `authorization-matrix.md`, traceability).
2. Perubahan yang membatalkan requirement harus disetujui kedua anggota dan dicatat di Q-xx.
3. Jangan mengubah kode lebih dulu lalu menyesuaikan dokumen.
