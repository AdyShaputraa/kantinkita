# Analisis Bisnis

Sumber: `docs/report/LAPORAN UTS.pdf` Bab I–II (hal. 2–10) dan `docs/report/TUGAS UJIAN TENGAH SEMESTER TI.5A.pdf`.

## 1. Latar Belakang Masalah

Kantin kampus melayani mahasiswa, dosen, dan tenaga kependidikan pada jeda kuliah yang singkat. Layanan saat ini menerima pesanan melalui dua jalur sekaligus — konter langsung dan pesan pribadi (*chat*) — dengan pencatatan nota kertas dan ingatan/cek fisik untuk stok. Pada jam sibuk, dua jalur tersebut bercampur sehingga pesanan berisiko tertukar atau terlewat, stok tidak terpantau *real-time*, dan rekapitulasi akhir hari memakan waktu serta rawan selisih.

## 2. Proses Bisnis Berjalan (As-Is)

| # | Tahap | Aktor | Media | Masalah |
|---|---|---|---|---|
| 1 | Cek menu & ketersediaan | Pemesan, Kasir | Lisan / chat / cek fisik dapur | Informasi stok tidak akurat dan terlambat |
| 2 | Pengajuan & pencatatan pesanan | Pemesan, Kasir | Nota kertas / chat | Tidak ada kode transaksi & nomor antrean standar |
| 3 | Penyiapan oleh dapur | Dapur | Nota kertas | Nota terselip/tulisan tidak jelas → pesanan tertukar |
| 4 | Pembayaran & penyerahan | Pemesan, Kasir | Tunai / transfer / QRIS, dicek manual | Status bayar tidak seragam antar jalur |
| 5 | Rekapitulasi penjualan | Pengelola | Nota fisik + chat | Lambat, rawan selisih, tidak ada rincian per menu |

Alur as-is (sesuai flowchart laporan, Gambar 1): pemesan memilih jalur langsung/chat → kasir mencatat manual → cek stok → dapur menyiapkan → cek pesanan tertukar → pembayaran → rekap manual akhir hari.

## 3. Permasalahan Utama

| # | Permasalahan | Penyebab | Dampak |
|---|---|---|---|
| 1 | Pesanan tertukar/terlewat | Dua jalur terpisah, tanpa kode transaksi & antrean terpadu | Salah saji, waktu tunggu naik, kepuasan turun |
| 2 | Stok tidak akurat | Pengurangan stok tidak otomatis, bergantung cek fisik | Menu habis tetap dipesan, batal/ganti di tengah antrean |
| 3 | Rekap penjualan lambat & rawan selisih | Data tersebar di nota & chat, dijumlah manual | Laporan terlambat dan berisiko salah hitung |
| 4 | Status pesanan tidak jelas | Tidak ada pembaruan status ke pemesan | Pemesan berulang kali bertanya ke kasir |

## 4. Solusi yang Diusulkan (To-Be)

Satu platform web terpusat dengan enam kemampuan utama (laporan 2.6):

1. Manajemen katalog menu dan stok (tambah/ubah/nonaktifkan menu, atur stok, status Tersedia/Habis).
2. Pemesanan terpusat: online oleh pemesan dan *walk-in* oleh kasir, semuanya berkode unik `KNT-YYYYMMDD-XXX`.
3. Validasi dan pengurangan stok otomatis saat pesanan dibuat, pengembalian stok saat pembatalan sebelum diproses.
4. Pencatatan metode bayar (Tunai, QRIS, Transfer) dan status bayar.
5. Pemantauan status pesanan lima tahap beserta riwayat waktunya.
6. Laporan rekapitulasi penjualan per rentang tanggal.

## 5. Perbandingan As-Is vs To-Be

| Aspek | As-Is | To-Be |
|---|---|---|
| Jalur pesanan | Konter + chat, terpisah | Satu sistem: online + walk-in |
| Identitas transaksi | Nama di nota, tanpa kode | Kode unik `KNT-YYYYMMDD-XXX` |
| Stok | Cek fisik / ingatan | Terkurangi otomatis, transaksional, tidak negatif |
| Status pesanan | Tidak ada | 5 status berurutan + riwayat perubahan |
| Pembayaran | Cek manual, status tidak seragam | Metode + status terstandar, diverifikasi kasir |
| Antrean dapur | Nota kertas | Daftar antrean pesanan terbayar, terurut |
| Laporan | Manual akhir hari | Otomatis per rentang tanggal |
| Pembatalan | Coret nota | Status Dibatalkan + pengembalian stok sekali saja |

## 6. Tujuan Sistem

1. Menyatukan seluruh pesanan (online & walk-in) dalam satu alur dan satu kode transaksi.
2. Menjaga akurasi stok melalui validasi dan pengurangan/pengembalian otomatis yang atomik.
3. Memberi kejelasan status pesanan kepada pemesan dan instruksi kerja yang jelas kepada dapur.
4. Menyediakan laporan penjualan periodik yang konsisten dan tidak menghitung transaksi batal.
5. Memenuhi ketentuan UTS: Laravel, PHP, MySQL, MVC, routing, controller, Blade, migration, model, seeder, Eloquent, CRUD, autentikasi, serta middleware/hak akses.

## 7. Batasan Sistem (dari laporan)

1. Fokus tahap analisis–perancangan; coding penuh tidak diwajibkan pada laporan (namun UTS mewajibkan aplikasi berjalan — lihat `requirements-reconciliation.md` C-01).
2. Aplikasi web, diakses dari komputer kasir maupun ponsel pemesan.
3. Pembayaran hanya mencatat metode dan status; **tidak** terintegrasi payment gateway atau sistem keuangan universitas.
4. Kebutuhan dikumpulkan via wawancara terstruktur dan observasi simulasi.
5. Notifikasi otomatis dan integrasi pembayaran langsung dinyatakan sebagai pengembangan lanjutan (Bab VI Saran).

## 8. Stakeholder

| Stakeholder | Peran & Kepentingan | Aktor sistem? |
|---|---|---|
| Admin / Kasir Kantin | Kelola menu & stok, input walk-in, verifikasi bayar, ubah status, batalkan, lihat laporan | Ya (`kasir`) |
| Mahasiswa / Civitas (Pemesan) | Lihat katalog & stok, buat pesanan, catatan khusus, bayar, lacak status | Ya (`pemesan`) |
| Bagian Dapur / Penyiap | Lihat antrean terkonfirmasi, siapkan sesuai rincian, tandai siap diambil | Ya (`dapur`) |
| Pengelola / Pemilik Kantin | Pantau rekap penjualan, menu terlaris, pengendalian stok | **Tidak** punya aktor/role sendiri di laporan — lihat D-003 |

## 9. Business Rules Ringkas

Daftar lengkap ada di `business-rules.md`. Aturan inti: kode pesanan unik; hanya menu aktif; jumlah > 0; tidak melebihi stok; stok dipotong atomik saat pesanan dibuat; harga disimpan sebagai snapshot; pembatalan hanya sebelum diproses dan mengembalikan stok tepat satu kali; verifikasi bayar hanya oleh kasir; transisi status berurutan dan tercatat; laporan hanya menghitung pesanan Selesai + Lunas.

## 10. Alur Bisnis Baru (ringkas)

```
Pemesan login → katalog → pilih menu/jumlah/catatan → konfirmasi
  → [stok tidak cukup] tolak + pesan sisa stok
  → [stok cukup] simpan pesanan + potong stok + kode unik + status Menunggu Konfirmasi
Kasir verifikasi pembayaran → Lunas → status Diproses
Dapur menyiapkan → status Siap Diambil
Pemesan mengambil → kasir menandai Selesai → masuk laporan
Cabang: kasir membatalkan saat Menunggu Konfirmasi → Dibatalkan + stok kembali
```

## 11. Kebutuhan Pengumpulan Data (Bukti)

Laporan memuat 10 butir instrumen wawancara (Tabel 5) dengan metode wawancara terstruktur dan observasi simulasi. Tidak ada data mentah/transkrip terlampir; dokumen menyatakan hasil berupa simulasi jawaban. Karena itu, angka stok/harga pada wireframe (mis. stok 12, Rp15.000) adalah **contoh ilustratif**, bukan data riil — seeder demo harus diberi label data contoh.
