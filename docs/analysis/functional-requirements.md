# Kebutuhan Fungsional

Sumber utama: Laporan UTS Bab III (Tabel 6, 8), Bab IV (Tabel 10–13, 21). Setiap kebutuhan wajib diverifikasi ulang terhadap dokumen.

Legenda:
- **Prioritas**: mengikuti Tabel 8 (`Tinggi`, `Sedang`, `Rendah`).
- **Asal**: `Eksplisit` = tertulis di laporan; `Turunan` = konsekuensi langsung dari pernyataan laporan; `Rekomendasi` = tambahan analis dengan alasan tertulis.

## Ringkasan

| ID | Kebutuhan | Aktor | Prioritas | Asal | KF |
|---|---|---|---|---|---|
| FR-001 | Autentikasi login & logout | Semua | Tinggi | Eksplisit | KF-01 |
| FR-002 | Registrasi akun pemesan | Publik | Sedang | Rekomendasi | — |
| FR-003 | Otorisasi berbasis peran | Semua | Tinggi | Eksplisit | KF-01, KNF-02 |
| FR-004 | Manajemen menu (CRUD + nonaktifkan) | Kasir | Tinggi | Eksplisit | KF-02 |
| FR-005 | Manajemen stok & status ketersediaan | Kasir | Tinggi | Eksplisit | KF-02, KF-03 |
| FR-006 | Katalog menu aktif | Semua (login) | Tinggi | Eksplisit | KF-03 |
| FR-007 | Keranjang & pembuatan pesanan online | Pemesan | Tinggi | Eksplisit | KF-04 |
| FR-008 | Input pesanan walk-in | Kasir | Tinggi | Eksplisit | KF-05 |
| FR-009 | Pembuatan kode pesanan unik | Sistem | Tinggi | Eksplisit | KF-04, KF-05 |
| FR-010 | Validasi & pengurangan stok atomik | Sistem | Tinggi | Eksplisit | KF-06, KNF-04 |
| FR-011 | Pencatatan metode & status pembayaran | Kasir | Tinggi | Eksplisit | KF-07 |
| FR-012 | Verifikasi pembayaran | Kasir | Tinggi | Eksplisit | KF-07 |
| FR-013 | Antrean & transisi status pesanan | Kasir, Dapur | Tinggi | Eksplisit | KF-08 |
| FR-014 | Pembatalan & pengembalian stok | Kasir | Sedang | Eksplisit | KF-11 |
| FR-015 | Riwayat & pelacakan pesanan | Pemesan | Sedang | Eksplisit | KF-09 |
| FR-016 | Detail pesanan | Semua (sesuai hak) | Sedang | Turunan | KF-09 |
| FR-017 | Pencarian & filter pesanan | Kasir | Sedang | Eksplisit | KF-10 |
| FR-018 | Dashboard operasional kasir | Kasir | Sedang | Rekomendasi | — |
| FR-019 | Laporan penjualan periodik | Kasir | Tinggi | Eksplisit | KF-12 |
| FR-020 | Riwayat perubahan status (audit) | Sistem | Tinggi | Eksplisit | KNF-06 |
| FR-021 | Login dengan akun Google | Publik, Pemesan | Tinggi | Rekomendasi (permintaan produk) | — |

---

## FR-001 — Autentikasi Login & Logout

- **Deskripsi**: Sistem menyediakan halaman login (username + password) dan logout, membedakan hak akses pemesan, kasir, dan dapur.
- **Aktor**: Pemesan, Kasir, Dapur.
- **Business rules**: BR-001 (kredensial valid), BR-002 (redirect sesuai role).
- **Input**: username, password, remember-me (opsional).
- **Output**: sesi terautentikasi, redirect ke halaman awal sesuai role; pesan error generik bila gagal.
- **Acceptance criteria**:
  - [ ] Kredensial valid → masuk dan diarahkan sesuai role (pemesan → katalog, kasir → dashboard, dapur → antrean).
  - [ ] Kredensial salah → tetap di halaman login dengan pesan error, tanpa membocorkan field mana yang salah.
  - [ ] Logout menghapus sesi dan mengembalikan ke halaman login.
  - [ ] Halaman terproteksi tidak dapat diakses tanpa sesi.
- **Prioritas**: Tinggi. **Asal**: Eksplisit. **Sumber**: KF-01 (Tabel 6, hal. 13); UC-01 (Tabel 10, hal. 17); Tabel 9 (hal. 17).
- **Catatan**: Laporan tidak menyebut email, verifikasi email, 2FA, atau reset password. Lihat Q-03.

## FR-002 — Registrasi Akun Pemesan

- **Deskripsi**: Pemesan dapat membuat akun sendiri agar dapat memesan dan melacak pesanan.
- **Aktor**: Publik (calon pemesan).
- **Business rules**: BR-003 (username unik), BR-004 (password minimal 8 karakter).
- **Input**: nama lengkap, username, no. kontak (opsional), password, konfirmasi password.
- **Output**: akun baru ber-role `pemesan`, lalu diarahkan ke login/katalog.
- **Acceptance criteria**:
  - [ ] Registrasi dengan username baru berhasil dan role otomatis `pemesan`.
  - [ ] Username duplikat ditolak dengan pesan validasi.
  - [ ] Password dan konfirmasi tidak sama → ditolak.
  - [ ] Role tidak dapat diubah dari form registrasi (mass-assignment terlindungi).
- **Prioritas**: Sedang. **Asal**: Rekomendasi — laporan hanya menyebut "login" (UC-01) tanpa alur registrasi, padahal pemesan harus memiliki akun. Lihat Q-02.
- **Sumber**: implisit dari KF-01 & UC-04 prasyarat "Pemesan telah berhasil login" (Tabel 11, hal. 20).

## FR-003 — Otorisasi Berbasis Peran

- **Deskripsi**: Setiap route/aksi dibatasi sesuai role; akses tidak sah ditolak (403/redirect).
- **Aktor**: Sistem; berlaku untuk semua aktor.
- **Business rules**: BR-005 (prinsip least privilege), BR-006 (pemesan hanya data miliknya).
- **Input**: sesi pengguna + aksi yang diminta.
- **Output**: akses diberikan atau ditolak.
- **Acceptance criteria**:
  - [ ] Pemesan tidak dapat membuka halaman kasir/dapur/laporan (skenario uji #6, Tabel 21).
  - [ ] Dapur tidak dapat mengelola menu, memverifikasi pembayaran, atau melihat laporan.
  - [ ] Kasir tidak dapat mengakses halaman khusus pemesan milik pengguna lain.
  - [ ] Setiap route pengelolaan memakai middleware role; aksi sensitif memakai Policy/Gate.
- **Prioritas**: Tinggi. **Asal**: Eksplisit. **Sumber**: KF-01, KNF-02 (Tabel 7, hal. 14), Tabel 21 #6 (hal. 36).

## FR-004 — Manajemen Menu

- **Deskripsi**: Kasir dapat melihat daftar menu, menambah, mengubah, dan menonaktifkan menu (nama, kategori, harga). Menu tidak dihapus permanen.
- **Aktor**: Kasir.
- **Business rules**: BR-007 (nama wajib, harga > 0), BR-008 (kategori dari daftar tetap), BR-009 (nonaktif ≠ hapus), BR-010 (menu nonaktif tidak tampil di katalog).
- **Input**: nama menu, kategori, harga, stok awal, status aktif.
- **Output**: data menu tersimpan; daftar menu ter-update.
- **Acceptance criteria**:
  - [ ] Kasir melihat daftar menu lengkap dengan kategori, harga, stok, dan status aktif.
  - [ ] Tambah menu dengan data valid berhasil; harga ≤ 0 atau nama kosong ditolak.
  - [ ] Ubah menu memperbarui data tanpa mengubah riwayat pesanan lama.
  - [ ] Nonaktifkan menu menyembunyikannya dari katalog tanpa menghapus baris database.
  - [ ] Menu yang sudah dipakai pesanan tidak dapat dihapus permanen.
- **Prioritas**: Tinggi. **Asal**: Eksplisit. **Sumber**: KF-02 (hal. 13); UC-02 (hal. 18); Tabel 15 (hal. 27–28).

## FR-005 — Manajemen Stok & Status Ketersediaan

- **Deskripsi**: Kasir dapat memperbarui jumlah stok (termasuk penyesuaian manual) dan sistem menampilkan status Tersedia (stok > 0) atau Habis (stok = 0).
- **Aktor**: Kasir.
- **Business rules**: BR-011 (stok tidak boleh negatif), BR-012 (status ketersediaan = turunan stok & aktif), BR-013 (penyesuaian manual tercatat waktunya).
- **Input**: menu, jumlah stok baru (atau delta).
- **Output**: stok ter-update, badge status berubah.
- **Acceptance criteria**:
  - [ ] Stok dapat diubah dari halaman menu/dashboard kasir.
  - [ ] Stok tidak dapat diset negatif (validasi + constraint database).
  - [ ] Stok 0 menampilkan "Habis" dan tombol tambah ke keranjang nonaktif.
  - [ ] Penyesuaian stok manual tidak memotong/mengembalikan stok dua kali.
- **Prioritas**: Tinggi. **Asal**: Eksplisit. **Sumber**: KF-02, KF-03; wireframe 3 "KELOLA STOK CEPAT" (Gambar 8, hal. 32).

## FR-006 — Katalog Menu Aktif

- **Deskripsi**: Menampilkan daftar menu aktif beserta harga, kategori, sisa stok, dan status ketersediaan.
- **Aktor**: Pemesan, Kasir, Dapur (semua pengguna terautentikasi).
- **Business rules**: BR-010, BR-012.
- **Input**: kata kunci pencarian, filter kategori (opsional).
- **Output**: grid/list menu + badge stok.
- **Acceptance criteria**:
  - [ ] Hanya menu `aktif = true` yang tampil.
  - [ ] Setiap kartu menu menampilkan nama, kategori, harga, stok, dan badge Tersedia/Habis.
  - [ ] Pencarian nama menu dan filter kategori bekerja (studi kasus wireframe 1).
  - [ ] Menu stok 0 tetap tampil dengan status Habis, tetapi tidak bisa ditambahkan ke keranjang.
- **Prioritas**: Tinggi. **Asal**: Eksplisit. **Sumber**: KF-03 (hal. 13); wireframe 1 (Gambar 6, hal. 30).
- **Catatan**: KF-03 menyebut "kepada seluruh pengguna", sedangkan UC-04 mensyaratkan login. Keputusan D-017: katalog hanya untuk pengguna login.

## FR-007 — Keranjang & Pembuatan Pesanan Online

- **Deskripsi**: Pemesan memilih satu atau lebih menu, menentukan jumlah, menambahkan catatan khusus, dan mengirim pesanan.
- **Aktor**: Pemesan.
- **Business rules**: BR-014 (minimal 1 item), BR-015 (jumlah > 0), BR-016 (tidak melebihi stok), BR-017 (harga snapshot), BR-018 (status awal Menunggu Konfirmasi).
- **Input**: item menu + jumlah, catatan pesanan, metode bayar.
- **Output**: pesanan tersimpan, kode unik, total harga, ringkasan.
- **Acceptance criteria**:
  - [ ] Keranjang kosong tidak dapat dikirim (pesan "pilih minimal satu menu").
  - [ ] Jumlah per item minimal 1 dan tidak melebihi stok saat checkout.
  - [ ] Pesanan tersimpan beserta detail item dan total yang benar (Σ jumlah × harga).
  - [ ] Status awal `menunggu_konfirmasi` dan pembayaran awal `menunggu`.
  - [ ] Setelah berhasil, pengguna diarahkan ke ringkasan dengan kode pesanan.
- **Prioritas**: Tinggi. **Asal**: Eksplisit. **Sumber**: KF-04 (hal. 13); UC-04 (Tabel 11, hal. 20); Tabel 21 #1–2 (hal. 35–36).

## FR-008 — Input Pesanan Walk-in

- **Deskripsi**: Kasir menginput pesanan pelanggan yang datang langsung ke konter, termasuk nama pelanggan tanpa akun.
- **Aktor**: Kasir.
- **Business rules**: BR-019 (nama pelanggan wajib), BR-020 (walk-in boleh tanpa user_id), BR-016, BR-017, BR-018.
- **Input**: nama pelanggan, item + jumlah, catatan, metode bayar.
- **Output**: pesanan walk-in berkode unik dalam antrean yang sama.
- **Acceptance criteria**:
  - [ ] Kasir dapat membuat pesanan tanpa memilih akun pemesan.
  - [ ] Nama pelanggan tersimpan dan tampil di antrean (contoh wireframe: "Rina (Walk)").
  - [ ] Validasi stok dan pemotongan stok berlaku sama seperti pesanan online.
  - [ ] Pesanan walk-in muncul di antrean kasir dan dapur.
- **Prioritas**: Tinggi. **Asal**: Eksplisit. **Sumber**: KF-05 (hal. 13); UC-05 (hal. 18); wireframe 3 (Gambar 8, hal. 32).

## FR-009 — Pembuatan Kode Pesanan Unik

- **Deskripsi**: Setiap pesanan mendapat kode `KNT-YYYYMMDD-XXX` yang unik dan berurutan per hari.
- **Aktor**: Sistem.
- **Business rules**: BR-021 (format & unik), BR-022 (nomor urut harian).
- **Input**: tanggal pesanan (zona Asia/Jakarta).
- **Output**: string kode pesanan.
- **Acceptance criteria**:
  - [ ] Format sesuai `KNT-\d{8}-\d{3}` (contoh `KNT-20261125-014`).
  - [ ] Tidak ada duplikasi walau dua pesanan dibuat bersamaan (unique index + retry).
  - [ ] Urutan bertambah dalam hari yang sama dan kembali ke 001 pada hari berikutnya.
  - [ ] Kode tampil di ringkasan, riwayat, antrean, dan laporan.
- **Prioritas**: Tinggi. **Asal**: Eksplisit. **Sumber**: 2.6 butir 2 (hal. 10); KF-04; Tabel 16 (hal. 28).

## FR-010 — Validasi & Pengurangan Stok Atomik

- **Deskripsi**: Saat pesanan dibuat, sistem memeriksa seluruh item lalu mengurangi stok dalam satu transaksi database dengan penguncian baris.
- **Aktor**: Sistem.
- **Business rules**: BR-016, BR-023 (atomik), BR-024 (tidak ada stok negatif), BR-025 (gagal semua atau sukses semua).
- **Input**: daftar item + jumlah.
- **Output**: stok berkurang atau pesanan ditolak tanpa perubahan stok.
- **Acceptance criteria**:
  - [ ] Stok 12, pesan 2 → stok menjadi 10 (skenario uji #1).
  - [ ] Stok 1, pesan 2 → pesanan ditolak + pesan sisa stok (skenario uji #2).
  - [ ] Dua pesanan bersamaan untuk stok terakhir → hanya satu yang berhasil.
  - [ ] Jika satu item gagal divalidasi, tidak ada item lain yang terpotong (rollback).
- **Prioritas**: Tinggi. **Asal**: Eksplisit. **Sumber**: KF-06; KNF-04; Tabel 22 risiko #1 (hal. 37); Tabel 21 #1–2.

## FR-011 — Pencatatan Metode & Status Pembayaran

- **Deskripsi**: Setiap pesanan memiliki satu data pembayaran berisi metode (Tunai/QRIS/Transfer) dan status (Menunggu/Lunas/Dibatalkan), dibuat bersamaan dengan pesanan.
- **Aktor**: Pemesan (memilih metode), Kasir (mengubah status).
- **Business rules**: BR-026 (satu pesanan satu pembayaran), BR-027 (metode dari daftar tetap), BR-028 (waktu bayar diisi saat Lunas).
- **Input**: metode bayar.
- **Output**: baris `payments` terkait pesanan.
- **Acceptance criteria**:
  - [ ] Pesanan baru selalu memiliki tepat satu baris pembayaran berstatus `menunggu`.
  - [ ] Metode di luar Tunai/QRIS/Transfer ditolak.
  - [ ] `waktu_bayar` NULL sampai diverifikasi lunas.
  - [ ] Tidak mungkin membuat pembayaran kedua untuk pesanan yang sama (unique).
- **Prioritas**: Tinggi. **Asal**: Eksplisit. **Sumber**: KF-07; KNF-06; Tabel 18 (hal. 29); sequence diagram (Gambar 4, hal. 24).

## FR-012 — Verifikasi Pembayaran

- **Deskripsi**: Kasir menandai pembayaran menjadi Lunas setelah dana diterima/diverifikasi manual.
- **Aktor**: Kasir.
- **Business rules**: BR-029 (hanya kasir), BR-030 (transisi bayar sah), BR-031 (pesanan batal → pembayaran batal).
- **Input**: aksi "Tandai Lunas" pada pesanan.
- **Output**: status bayar `lunas`, `waktu_bayar` terisi.
- **Acceptance criteria**:
  - [ ] Kasir dapat menandai Lunas pada pesanan berstatus Menunggu Konfirmasi.
  - [ ] Dapur/pemesan tidak dapat melakukan aksi ini.
  - [ ] Verifikasi ulang pada pembayaran Lunas tidak mengubah `waktu_bayar`.
  - [ ] Verifikasi pada pesanan Dibatalkan ditolak.
- **Prioritas**: Tinggi. **Asal**: Eksplisit. **Sumber**: KF-07; UC-06; Tabel 21 #3; KNF-02.

## FR-013 — Antrean & Transisi Status Pesanan

- **Deskripsi**: Kasir dan dapur melihat antrean pesanan aktif dan memindahkan status sesuai urutan yang sah, dengan otorisasi per transisi.
- **Aktor**: Kasir, Dapur.
- **Business rules**: BR-032 (matriks transisi), BR-033 (diproses hanya jika lunas), BR-034 (status terminal tidak dapat diubah), BR-035 (setiap perubahan tercatat).
- **Input**: aksi ubah status pada pesanan.
- **Output**: status baru + log riwayat.
- **Acceptance criteria**:
  - [ ] Antrean menampilkan kode, pemesan, item & catatan, status bayar, status pesanan.
  - [ ] Kasir: `menunggu_konfirmasi → diproses` hanya bila pembayaran lunas.
  - [ ] Dapur: `diproses → siap_diambil`.
  - [ ] Kasir: `siap_diambil → selesai`.
  - [ ] Transisi tidak sah (mis. menunggu → selesai) ditolak dengan pesan validasi.
  - [ ] Status Selesai/Dibatalkan tidak dapat diubah lagi.
- **Prioritas**: Tinggi. **Asal**: Eksplisit. **Sumber**: KF-08; UC-07; Tabel 12 alur alternatif b (hal. 22); Tabel 9 (hal. 17).

## FR-014 — Pembatalan & Pengembalian Stok

- **Deskripsi**: Kasir membatalkan pesanan yang masih Menunggu Konfirmasi; status menjadi Dibatalkan dan stok setiap item dikembalikan tepat satu kali.
- **Aktor**: Kasir.
- **Business rules**: BR-036 (hanya dari Menunggu Konfirmasi), BR-037 (restorasi sekali), BR-038 (pembayaran ikut dibatalkan), BR-039 (atomik).
- **Input**: aksi "Batalkan" + alasan (opsional).
- **Output**: status `dibatalkan`, stok bertambah, pembayaran `dibatalkan`.
- **Acceptance criteria**:
  - [ ] Pesanan Menunggu Konfirmasi 2 Es Teh dibatalkan → status Dibatalkan, stok +2 (skenario uji #4).
  - [ ] Pesanan berstatus Diproses/Siap Diambil/Selesai tidak dapat dibatalkan.
  - [ ] Menekan batal dua kali tidak menambah stok dua kali.
  - [ ] Jika restorasi gagal, seluruh perubahan di-rollback.
- **Prioritas**: Sedang. **Asal**: Eksplisit. **Sumber**: KF-11 (hal. 14); UC-08 (hal. 18); Tabel 21 #4 (hal. 36); Tabel 22 risiko #4.

## FR-015 — Riwayat & Pelacakan Pesanan

- **Deskripsi**: Pemesan melihat daftar pesanan miliknya beserta status terkini, status bayar, dan progres.
- **Aktor**: Pemesan.
- **Business rules**: BR-006.
- **Input**: sesi pemesan.
- **Output**: daftar pesanan terurut terbaru + status.
- **Acceptance criteria**:
  - [ ] Hanya pesanan milik pengguna yang login yang tampil.
  - [ ] Setiap kartu menampilkan kode, tanggal, total, rincian, status bayar, status pesanan.
  - [ ] Pesanan walk-in tidak muncul pada akun mana pun.
  - [ ] Status terbaru konsisten dengan halaman kasir.
- **Prioritas**: Sedang. **Asal**: Eksplisit. **Sumber**: KF-09; UC-09; wireframe 2 (Gambar 7, hal. 31).

## FR-016 — Detail Pesanan

- **Deskripsi**: Halaman detail pesanan menampilkan rincian item, catatan, pembayaran, dan timeline status.
- **Aktor**: Pemesan (miliknya), Kasir (semua), Dapur (antrean aktif).
- **Business rules**: BR-006, BR-035.
- **Input**: kode pesanan.
- **Output**: halaman detail + timeline.
- **Acceptance criteria**:
  - [ ] Pemesan membuka kode milik orang lain → 403/404.
  - [ ] Timeline menampilkan status lama → baru beserta waktu dan aktor.
  - [ ] Total, subtotal, harga satuan snapshot ditampilkan benar.
- **Prioritas**: Sedang. **Asal**: Turunan dari KF-09 (pelacakan status) dan KNF-06 (riwayat).
- **Sumber**: wireframe 2; Tabel 19 (hal. 30).

## FR-017 — Pencarian & Filter Pesanan

- **Deskripsi**: Kasir mencari/menyaring pesanan berdasarkan kode, tanggal, status pesanan, dan status pembayaran.
- **Aktor**: Kasir.
- **Business rules**: BR-040 (filter opsional & kombinatif), BR-041 (rentang tanggal valid).
- **Input**: kata kunci kode, tanggal mulai/akhir, status pesanan, status bayar.
- **Output**: daftar pesanan terfilter + jumlah hasil.
- **Acceptance criteria**:
  - [ ] Pencarian kode bersifat parsial dan case-insensitive.
  - [ ] Filter status pesanan dan status bayar dapat dikombinasikan.
  - [ ] Tanggal akhir < tanggal mulai → pesan kesalahan, bukan hasil kosong.
  - [ ] Filter dipertahankan pada pagination.
- **Prioritas**: Sedang. **Asal**: Eksplisit. **Sumber**: KF-10 (hal. 14); UC-10 (hal. 18).

## FR-018 — Dashboard Operasional Kasir

- **Deskripsi**: Halaman awal kasir merangkum pesanan aktif hari ini, pendapatan lunas hari ini, antrean masuk, input walk-in, dan akses cepat kelola stok.
- **Aktor**: Kasir.
- **Business rules**: BR-042 (ringkasan hanya periode hari ini, zona Asia/Jakarta), BR-043 (pendapatan mengikuti definisi laporan).
- **Input**: —
- **Output**: kartu ringkasan + tabel antrean + widget stok.
- **Acceptance criteria**:
  - [ ] Menampilkan jumlah pesanan aktif dan total pendapatan lunas hari ini.
  - [ ] Antrean menampilkan pesanan terbaru dengan aksi cepat.
  - [ ] Tombol input walk-in dan tautan laporan tersedia.
  - [ ] Angka ringkasan sama dengan hasil laporan untuk tanggal hari ini.
- **Prioritas**: Sedang. **Asal**: Rekomendasi — tidak ada KF khusus, tetapi wireframe 3 (Gambar 8) menampilkan "RINGKASAN HARI INI" dan "KELOLA STOK CEPAT" sebagai bagian rancangan.
- **Sumber**: Gambar 8 (hal. 32).

## FR-019 — Laporan Penjualan Periodik

- **Deskripsi**: Kasir memilih rentang tanggal dan sistem menampilkan jumlah transaksi selesai, total pendapatan lunas, dan rincian porsi terjual per menu.
- **Aktor**: Kasir.
- **Business rules**: BR-043 (hanya Selesai + Lunas), BR-044 (rentang tanggal inklusif), BR-041.
- **Input**: tanggal mulai, tanggal akhir.
- **Output**: ringkasan + tabel per menu.
- **Acceptance criteria**:
  - [ ] Hanya pesanan `selesai` dengan pembayaran `lunas` yang dihitung.
  - [ ] Pesanan dibatalkan tidak masuk pendapatan (skenario uji #5, risiko #4).
  - [ ] Total pendapatan = Σ total_harga pesanan yang memenuhi kriteria.
  - [ ] Rincian per menu = Σ jumlah porsi, terurut menurun.
  - [ ] Tanpa transaksi → pesan "belum ada data penjualan".
  - [ ] Tanggal akhir < tanggal mulai → pesan kesalahan.
- **Prioritas**: Tinggi. **Asal**: Eksplisit. **Sumber**: KF-12; UC-11 (Tabel 13, hal. 22); Tabel 21 #5 (hal. 36).

## FR-020 — Riwayat Perubahan Status (Audit)

- **Deskripsi**: Setiap perubahan status pesanan dicatat (status lama, status baru, aktor, waktu) dan ditampilkan sebagai timeline.
- **Aktor**: Sistem.
- **Business rules**: BR-035, BR-045 (log tidak dapat diubah/dihapus dari UI).
- **Input**: transisi status.
- **Output**: baris `order_status_logs`.
- **Acceptance criteria**:
  - [ ] Pembuatan pesanan menghasilkan log awal (null → Menunggu Konfirmasi).
  - [ ] Setiap transisi menghasilkan tepat satu log.
  - [ ] Log menyimpan user pelaku dan waktu Asia/Jakarta.
  - [ ] Tidak ada endpoint untuk mengubah/menghapus log.
- **Prioritas**: Tinggi. **Asal**: Eksplisit (KNF-06). **Sumber**: KNF-06 (hal. 15); Tabel 19 (hal. 30); sequence diagram (Gambar 4).

## FR-021 — Login dengan Akun Google

- **Deskripsi**: Pengguna dapat masuk atau mendaftar memakai akun Google melalui OAuth 2.0 (Laravel Socialite).
- **Aktor**: Publik (guest), Pemesan.
- **Business rules**: BR-046, BR-047, BR-048, BR-049, BR-050.
- **Input**: akun Google (email terverifikasi), atau penolakan izin.
- **Output**: sesi login sebagai `pemesan`; user baru dibuat otomatis bila belum ada.- **Acceptance criteria**:
  - [ ] Tombol "Masuk dengan Google" tersedia di halaman login dan registrasi.
  - [ ] User baru dari Google dibuat dengan role `pemesan` dan `password` NULL.
  - [ ] Login berulang tidak membuat akun duplikat.
  - [ ] Email pemesan yang sudah ada ditautkan ke `google_id`.
  - [ ] Akun kasir/dapur tidak dapat masuk lewat Google.
  - [ ] Email yang belum terverifikasi ditolak.
  - [ ] Session diregenerasi dan redirect sesuai role.
  - [ ] Kredensial hanya dibaca dari environment.
- **Prioritas**: Tinggi. **Asal**: Rekomendasi — **permintaan eksplisit pemilik produk**, di luar laporan UTS.
- **Sumber**: tidak ada di laporan; dicatat sebagai C-27 dan D-028.
- **Catatan**: menambah dependensi `laravel/socialite` dan kolom `users.email`, `users.google_id`, serta membuat `users.password` nullable.

---

## Kebutuhan yang Tidak Ada di Laporan (Jangan Dianggap Wajib)

| Fitur | Status | Alasan |
|---|---|---|
| Payment gateway / QRIS otomatis | Future enhancement | Dikecualikan Batasan 1.6 butir 3 |
| Notifikasi WhatsApp/email/push | Future enhancement | Bab VI Saran butir 3 |
| Cetak struk thermal | Future enhancement | Tidak disebut |
| Manajemen bahan baku (resep) | Future enhancement | Ruang lingkup hanya stok menu |
| Multi-kantin / multi-tenant | Future enhancement | Studi kasus satu kantin |
| Loyalty point / promo | Future enhancement | Tidak disebut |
| Aplikasi mobile native | Future enhancement | Batasan: aplikasi web responsif |
