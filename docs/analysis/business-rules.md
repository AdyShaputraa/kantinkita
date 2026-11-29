# Business Rules

Status sumber:
- **Eksplisit** — tertulis langsung di laporan.
- **Turunan** — konsekuensi logis dari pernyataan laporan (mis. unique constraint dari "kode unik").
- **Rekomendasi** — tidak tertulis; diusulkan analis untuk menutup celah, wajib disetujui (lihat `decision-log.md`).

## Daftar Aturan

| ID | Aturan | Status | Sumber |
|---|---|---|---|
| BR-001 | Login hanya berhasil dengan username & password yang cocok; password disimpan sebagai hash. | Eksplisit | KF-01; Tabel 14 (`password_hash`) |
| BR-002 | Setelah login, pengguna diarahkan sesuai role-nya. | Turunan | KF-01; Tabel 9 |
| BR-003 | `username` unik di seluruh sistem. | Eksplisit | Tabel 14 (UQ) |
| BR-004 | Password minimal 8 karakter dan dikonfirmasi saat registrasi. | Rekomendasi | — |
| BR-005 | Setiap aktor hanya dapat mengakses fitur sesuai hak aksesnya (least privilege). | Eksplisit | KNF-02; Tabel 9 |
| BR-006 | Pemesan hanya dapat melihat pesanan miliknya sendiri. | **Rekomendasi** | Tidak tertulis di laporan; hanya KNF-02 untuk halaman admin. Wajib untuk mencegah IDOR. |
| BR-007 | Nama menu wajib diisi dan harga satuan > 0. | Turunan | KF-02; Tabel 15 |
| BR-008 | Kategori menu berasal dari daftar tetap: Makanan Utama, Camilan, Minuman. | Turunan | Tabel 15 (contoh kategori) + filter wireframe |
| BR-009 | Menu tidak dihapus permanen; kasir hanya menonaktifkan (`aktif = 0`). | Turunan | KF-02 ("menonaktifkan") |
| BR-010 | Menu nonaktif atau stok 0 tidak dapat dipesan dan tidak tampil sebagai item yang bisa ditambahkan. | Eksplisit | KF-02, KF-03; UC-04 prasyarat |
| BR-011 | Stok tidak boleh bernilai negatif. | Turunan | KNF-04; Tabel 22 risiko #1 |
| BR-012 | Status ketersediaan = **Tersedia** bila `aktif` dan `stok > 0`; **Habis** bila `stok = 0`. Tidak disimpan ganda. | Turunan | KF-03; Tabel 15 (lihat D-012) |
| BR-013 | Penyesuaian stok manual hanya oleh kasir dan langsung memengaruhi katalog. | Eksplisit | KF-02; wireframe 3 |
| BR-014 | Pesanan harus berisi minimal satu item. | Eksplisit | UC-04 alur alternatif (hal. 20) |
| BR-015 | Jumlah porsi setiap item harus bilangan bulat > 0. | Rekomendasi | Tidak tertulis; diperlukan untuk mencegah 0/negatif |
| BR-016 | Jumlah yang dipesan tidak boleh melebihi stok tersedia saat pesanan dibuat. | Eksplisit | KF-06; Kriteria Penerimaan #1; Tabel 21 #2 |
| BR-017 | `harga_satuan` disimpan sebagai snapshot saat transaksi; perubahan harga menu tidak mengubah pesanan lama. | Eksplisit | Tabel 17 ("harga satuan menu saat transaksi berlangsung") |
| BR-018 | Status awal pesanan baru adalah **Menunggu Konfirmasi** dan status pembayaran **Menunggu**. | Eksplisit | Tabel 11; Tabel 4; sequence diagram |
| BR-019 | Pesanan walk-in wajib mencantumkan nama pelanggan. | Rekomendasi | Wireframe 3 menampilkan "Rina (Walk)" tanpa kolom nama di ERD (lihat D-004) |
| BR-020 | Pesanan walk-in tidak memiliki akun pemesan (`user_id` NULL) dan dicatat atas nama kasir. | Turunan | KF-05 vs Tabel 16 (`user_id` FK non-null) — konflik, lihat C-03 |
| BR-021 | Kode pesanan berformat `KNT-YYYYMMDD-XXX`, unik, dan tidak dapat diubah. | Eksplisit | 2.6 butir 2; Tabel 16 (UQ) |
| BR-022 | Nomor urut `XXX` berurutan per hari (zona Asia/Jakarta) dan kembali ke `001` pada hari berikutnya. | Turunan | Contoh `KNT-20261125-014` & `...-008` |
| BR-023 | Pemeriksaan stok dan pengurangan stok dijalankan dalam satu transaksi database. | Eksplisit | KNF-04; Tabel 22 risiko #1 |
| BR-024 | Pengurangan stok memakai row lock agar dua pesanan bersamaan tidak menghasilkan stok negatif. | Eksplisit | Tabel 22 risiko #1 ("row locking") |
| BR-025 | Bila satu item gagal divalidasi, seluruh pesanan dibatalkan (all-or-nothing). | Turunan | KNF-04 |
| BR-026 | Satu pesanan memiliki tepat satu data pembayaran. | Eksplisit | Tabel 18 (`order_id` FK, UQ); ERD `o|` — lihat C-05 |
| BR-027 | Metode pembayaran hanya Tunai, QRIS, atau Transfer. | Eksplisit | KF-07; Tabel 18 |
| BR-028 | `waktu_bayar` diisi saat pembayaran diverifikasi **Lunas** dan tidak berubah setelahnya. | Turunan | Tabel 18 ("waktu pembayaran diverifikasi lunas") |
| BR-029 | Hanya Admin/Kasir yang dapat memverifikasi pembayaran. | Eksplisit | KNF-02; UC-06; Tabel 9 |
| BR-030 | Transisi status pembayaran yang sah: `menunggu → lunas`, `menunggu → dibatalkan`. Tidak ada transisi balik. | Turunan | Tabel 4, Tabel 18 |
| BR-031 | Pesanan hanya boleh masuk **Diproses** bila pembayaran sudah **Lunas**. | Eksplisit | Tabel 4 ("Pembayaran telah valid"); Activity Diagram |
| BR-032 | Transisi status pesanan yang sah: `menunggu_konfirmasi → diproses → siap_diambil → selesai`; `menunggu_konfirmasi → dibatalkan`. | Eksplisit | KF-08; Tabel 4; UC-07 |
| BR-033 | Setiap transisi hanya boleh dilakukan role yang berwenang (lihat matriks otorisasi). | Turunan | KF-08; KNF-02; UC-07 |
| BR-034 | Status **Selesai** dan **Dibatalkan** bersifat terminal; perubahan berikutnya ditolak. | Eksplisit | UC-06/07 alur alternatif b (hal. 22) |
| BR-035 | Setiap perubahan status menghasilkan satu baris log berisi status lama, status baru, pelaku, dan waktu. | Eksplisit | KF-08; KNF-06; Tabel 19 |
| BR-036 | Pembatalan hanya diizinkan saat status **Menunggu Konfirmasi** (sebelum diproses). | Eksplisit | KF-11; UC-08; Tabel 4 |
| BR-037 | Pengembalian stok terjadi tepat satu kali per pesanan yang dibatalkan. | **Rekomendasi** | Tidak tertulis; mencegah double restock saat aksi ganda/retry |
| BR-038 | Saat pesanan dibatalkan, pembayaran terkait wajib menjadi **Dibatalkan** dalam transaksi yang sama. | Rekomendasi | Tabel 18 memiliki status `Dibatalkan`, tetapi kaitannya tidak dijelaskan |
| BR-039 | Pembatalan dan pengembalian stok berjalan atomik; gagal sebagian = rollback seluruhnya. | Turunan | KNF-04 |
| BR-040 | Filter pesanan (kode, tanggal, status pesanan, status bayar) bersifat opsional dan dapat dikombinasikan. | Eksplisit | KF-10 |
| BR-041 | Tanggal akhir filter/laporan tidak boleh lebih kecil dari tanggal mulai. | Eksplisit | UC-11 alur alternatif a (hal. 22) |
| BR-042 | Ringkasan dashboard kasir hanya menghitung periode hari ini (Asia/Jakarta). | Rekomendasi | Wireframe 3 ("RINGKASAN HARI INI") |
| BR-043 | Pendapatan laporan = Σ `total_harga` pesanan berstatus **Selesai** dan pembayaran **Lunas**; pesanan **Dibatalkan** tidak dihitung. | Eksplisit | UC-11; Tabel 22 risiko #4 |
| BR-044 | Rentang tanggal laporan bersifat inklusif (`>= mulai` dan `<= akhir` sampai 23:59:59). | Turunan | Contoh filter 25/11/2026 s/d 25/11/2026 (Tabel 21 #5) |
| BR-045 | Log status bersifat append-only; tidak ada UI/route untuk mengubah atau menghapusnya. | Turunan | KNF-06; Tabel 19 |

## Aturan Login Google (Tambahan Produk)

| ID | Aturan | Status | Sumber |
|---|---|---|---|
| BR-046 | Akun yang dibuat melalui Google otomatis ber-role `pemesan`. Role tidak dapat dikirim dari request. | Rekomendasi | FR-021; D-028 |
| BR-047 | Identitas Google diikat melalui `google_id` unik. Penautan berdasarkan email hanya dilakukan bila email sudah terverifikasi oleh Google. | Rekomendasi | FR-021; D-029 |
| BR-048 | Akun `kasir` dan `dapur` tidak dapat login melalui Google, meskipun emailnya cocok. Login staf tetap username/password. | Rekomendasi | FR-021; D-028 |
| BR-049 | Akun hasil Google memiliki `password` NULL dan tidak dapat login dengan username/password sampai pemilik menetapkan password (di luar MVP). | Rekomendasi | FR-021; D-029 |
| BR-050 | Callback OAuth wajib memvalidasi `state` (tidak boleh stateless) dan menolak email yang `email_verified` = false. | Rekomendasi | FR-021; NFR-013 |

## Crosswalk dengan 19 Aturan pada Brief

| # | Aturan pada brief | BR | Status sebenarnya |
|---|---|---|---|
| 1 | Format `KNT-YYYYMMDD-XXX` | BR-021 | Eksplisit |
| 2 | Kode unik | BR-021 | Eksplisit |
| 3 | Hanya menu aktif | BR-010 | Eksplisit |
| 4 | Jumlah > 0 | BR-015 | **Rekomendasi** (tidak tertulis) |
| 5 | Tidak melebihi stok | BR-016 | Eksplisit |
| 6 | Stok berkurang otomatis | BR-023 | Eksplisit |
| 7 | Atomik & aman race condition | BR-023, BR-024 | Eksplisit |
| 8 | Harga snapshot | BR-017 | Eksplisit |
| 9 | Batal sebelum diproses → stok kembali | BR-036 | Eksplisit |
| 10 | Restorasi tidak lebih dari sekali | BR-037 | **Rekomendasi** |
| 11 | Sudah diproses tidak bisa dibatalkan biasa | BR-032, BR-034 | Eksplisit |
| 12 | Verifikasi bayar hanya aktor berwenang | BR-029 | Eksplisit |
| 13 | Diproses hanya setelah bayar valid | BR-031 | Eksplisit |
| 14 | Urutan status sah | BR-032 | Eksplisit |
| 15 | Setiap perubahan masuk riwayat | BR-035 | Eksplisit |
| 16 | Pendapatan hanya Selesai + Lunas | BR-043 | Eksplisit |
| 17 | Pemesan hanya lihat pesanan sendiri | BR-006 | **Rekomendasi** (tidak tertulis) |
| 18 | Walk-in dibuat kasir | BR-020 | Eksplisit |
| 19 | Stok kurang → tolak dengan pesan jelas | BR-016, BR-025 | Eksplisit |

## Matriks Transisi Status Pesanan

| Dari | Ke | Role berwenang | Syarat tambahan |
|---|---|---|---|
| — | `menunggu_konfirmasi` | Sistem (pemesan/kasir sebagai pembuat) | Pesanan + pembayaran tersimpan |
| `menunggu_konfirmasi` | `diproses` | Kasir | Pembayaran `lunas` |
| `menunggu_konfirmasi` | `dibatalkan` | Kasir | — (stok dikembalikan) |
| `diproses` | `siap_diambil` | Dapur (utama), Kasir (fallback) | — |
| `siap_diambil` | `selesai` | Kasir | Pesanan diserahkan |
| `selesai` | — | — | Terminal |
| `dibatalkan` | — | — | Terminal |

## Matriks Transisi Status Pembayaran

| Dari | Ke | Role | Syarat |
|---|---|---|---|
| — | `menunggu` | Sistem | Dibuat bersama pesanan |
| `menunggu` | `lunas` | Kasir | Verifikasi manual |
| `menunggu` | `dibatalkan` | Kasir | Pesanan dibatalkan |
| `lunas` | — | — | Terminal |
| `dibatalkan` | — | — | Terminal |
