# Analisis Use Case

Sumber: Laporan UTS Bab IV 4.1–4.2 (hal. 17–22), Tabel 9–13.

## Aktor

| Aktor | Role sistem | Tipe |
|---|---|---|
| Mahasiswa / Civitas (Pemesan) | `pemesan` | Primer |
| Admin / Kasir Kantin | `kasir` | Primer |
| Bagian Dapur | `dapur` | Primer |
| Pengelola / Pemilik (stakeholder, bukan aktor diagram) | — | Lihat D-003 |

## Daftar Use Case dan Pemetaan

| UC | Nama | Aktor | FR terkait | Include/Extend |
|---|---|---|---|---|
| UC-01 | Login & Logout | Semua | FR-001, FR-003, FR-021 | — |
| UC-02 | Kelola Menu & Stok | Kasir | FR-004, FR-005 | — |
| UC-03 | Lihat Katalog Menu | Semua | FR-006 | — |
| UC-04 | Buat Pesanan | Pemesan | FR-007, FR-009, FR-010 | `<<include>>` Validasi & Penyesuaian Stok |
| UC-05 | Input Pesanan Langsung | Kasir | FR-008, FR-009, FR-010 | `<<include>>` Validasi & Penyesuaian Stok |
| UC-06 | Kelola Pembayaran | Kasir | FR-011, FR-012 | — |
| UC-07 | Perbarui Status Pesanan | Kasir, Dapur | FR-013 | — |
| UC-08 | Batalkan Pesanan | Kasir | FR-014 | `<<extend>>` Validasi & Penyesuaian Stok |
| UC-09 | Lacak Status & Riwayat Pesanan | Pemesan | FR-015, FR-016 | — |
| UC-10 | Cari & Filter Pesanan | Kasir | FR-017 | — |
| UC-11 | Lihat Laporan Penjualan | Kasir | FR-019 | — |
| UC-STOK | Validasi & Penyesuaian Stok Otomatis | Sistem (bukan aktor manusia) | FR-010, FR-005 | Included |

Catatan: `UC-STOK` pada diagram laporan digambarkan sebagai use case, padahal perilakunya internal (bukan aktor manusia). Pada desain implementasi ia menjadi **Service** (`OrderService`/`StockService`), bukan route. Ini bukan konflik fatal, tetapi perlu dijelaskan agar traceability tetap benar.

## UC-01 — Login & Logout

| Elemen | Isi |
|---|---|
| Aktor | Pemesan, Kasir, Dapur; Publik untuk halaman login |
| Prasyarat | Belum login (route `guest`) |
| Kondisi akhir | Sesi aktif sesuai role, atau keluar dari sesi |
| Alur utama | Buka login -> isi username/password -> validasi -> regenerasi sesi -> redirect sesuai role |
| Alternatif A (Google) | Klik "Masuk dengan Google" -> OAuth -> email terverifikasi -> cari/buat akun `pemesan` -> login |
| Alternatif B | Akun Google cocok dengan staf -> ditolak dengan pesan generik |
| Alternatif C | Email belum terverifikasi / izin ditolak -> kembali ke login dengan pesan |
| Logout | `POST /logout` -> invalidasi sesi -> redirect login |

## UC-04 — Buat Pesanan

| Elemen | Isi |
|---|---|
| Aktor | Pemesan |
| Prasyarat | Login berhasil; ada menu aktif dengan stok > 0 |
| Kondisi akhir | Pesanan + detail tersimpan; stok berkurang; status `menunggu_konfirmasi`; pembayaran `menunggu`; log awal dibuat |
| Alur utama | Buka katalog → pilih menu/jumlah/catatan → pilih metode bayar → konfirmasi → validasi stok → simpan + potong stok + kode → tampilkan ringkasan |
| Alternatif A1 | Jumlah > stok → tolak, tampilkan sisa stok |
| Alternatif A2 | Keranjang kosong → minta pilih minimal 1 item |
| Alternatif A3 (turunan) | Stok berubah saat checkout (race) → tolak dengan pesan sisa stok terbaru |
| Pasca kondisi gagal | Tidak ada data pesanan/stok yang berubah |

## UC-06 & UC-07 — Kelola Pembayaran & Perbarui Status

| Elemen | Isi |
|---|---|
| Aktor | Kasir (UC-06), Kasir + Dapur (UC-07) |
| Prasyarat | Login sesuai role; pesanan terdaftar |
| Kondisi akhir | Status bayar/pesanan berubah dan tercatat di `order_status_logs` |
| Alur utama | Buka antrean → pilih pesanan → tandai Lunas → ubah status berurutan → sistem simpan status + waktu + pelaku → status tampil di layar kasir & pemesan |
| Alternatif B1 | Belum lunas / batal sebelum diproses → opsi pembatalan → `dibatalkan` + stok kembali |
| Alternatif B2 | Status sudah Selesai/Dibatalkan → tolak perubahan + pesan validasi |

Ambigu yang perlu diputuskan: pada alur utama tertulis "Admin/Kasir **atau** Bagian Dapur mengubah status" tanpa membatasi transisi per role. Keputusan D-011 membatasi: Dapur hanya `diproses → siap_diambil`.

## UC-08 — Batalkan Pesanan

| Elemen | Isi |
|---|---|
| Aktor | Kasir |
| Prasyarat | Status `menunggu_konfirmasi` |
| Kondisi akhir | Status `dibatalkan`; stok setiap item kembali; pembayaran `dibatalkan`; log tercatat |
| Relasi | `<<extend>>` ke Validasi & Penyesuaian Stok |
| Alternatif | Status sudah diproses → aksi batal tidak tersedia/ditolak |

## UC-11 — Lihat Laporan Penjualan

| Elemen | Isi |
|---|---|
| Aktor | Kasir (mewakili juga kepentingan Pengelola — D-003) |
| Prasyarat | Login sebagai kasir |
| Kondisi akhir | Ringkasan jumlah transaksi selesai, total pendapatan lunas, rincian porsi per menu |
| Alur utama | Buka laporan → isi rentang tanggal → tampilkan → sistem query pesanan `selesai` + `lunas` pada rentang → hitung agregat |
| Alternatif A1 | Tanggal akhir < mulai → pesan kesalahan |
| Alternatif A2 | Tidak ada data → info "belum ada data penjualan" |

## Use Case yang Hilang dari Diagram

| Kebutuhan | Use case | Dampak |
|---|---|---|
| Registrasi pemesan (FR-002) | Tidak ada | Perlu ditambahkan sebagai UC-12 atau disediakan lewat seeder/admin (Q-02) |
| Dashboard kasir (FR-018) | Tidak ada | Bagian dari UI UC-06/UC-07; tidak perlu use case baru |
| Detail pesanan (FR-016) | Tidak ada | Termasuk UC-09 |
| Penyesuaian stok manual | Tercakup UC-02 | — |

## Relasi Antar-Aktor

- Kasir dan Dapur sama-sama memperbarui status, tetapi pada tahap berbeda (D-011).
- Pemesan dan Kasir bertemu pada pesanan: pemesan membuat, kasir memverifikasi & menutup.
- Pemesan tidak berinteraksi langsung dengan Dapur; komunikasi melalui status pesanan.
- Pengelola tidak memiliki interaksi langsung; kebutuhannya dipenuhi laporan yang diakses kasir.
