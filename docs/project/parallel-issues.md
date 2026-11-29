# Peta Pekerjaan Paralel

Status per 29 November 2026. Acuan dependency diambil dari bagian `Dependencies` pada masing-masing issue.

## Dapat dikerjakan sekarang

| Issue | Pekerjaan | Dependency | Catatan |
|---|---|---|---|
| #15 | Stock adjustment dan status ketersediaan | #13, #14 selesai | Sedang dikerjakan |
| #16 | Menu seeder | #13 selesai | Hanya menambah seeder baru, aman paralel dengan #15 |
| #18 | Migration orders, order_items, payments, status logs | #2, #7, #13 selesai | Fondasi seluruh modul pesanan |
| #48 | Dokumentasi pembagian tugas | #1 selesai | Tidak menyentuh kode aplikasi |
| #51 | Hapus label peran aktif di sidebar | Tidak ada | Perubahan kecil pada komponen sidebar |
| #52 | Switch tema terang, gelap, sistem | Tidak ada | Menyentuh token warna dan seluruh layout |
| #53 | Switch bahasa Indonesia dan Inggris | Tidak ada | Menyentuh hampir semua view |

## Siap setelah #15 merged

| Issue | Pekerjaan | Dependency |
|---|---|---|
| #17 | Test manajemen menu dan validasi stok | #14, #15 |
| #21 | Halaman katalog dengan pencarian dan filter | #15, #6 |

## Urutan gelombang berikutnya

1. #18 migration transaksi.
2. #19 model dan enum pesanan.
3. Paralel: #16 seeder, #20 generator kode pesanan, #48 dokumentasi.
4. #22 keranjang setelah #21.
5. #23 pembuatan pesanan online setelah #19, #20, #22.
6. #24 walk-in, #25 halaman konfirmasi, #27 verifikasi bayar, #28 antrean kasir, #34 riwayat pemesan setelah #23.
7. #29 transisi status setelah #19 dan #23.
8. #30 antrean dapur, #31 pembatalan, #35 detail pesanan, #36 filter pesanan, #38 dashboard, #39 laporan mengikuti dependency masing-masing.
9. Test #26, #32, #33, #37, #40, #41 setelah fitur terkait.
10. #42, #43, #44, #45, #46, #47 setelah fitur inti dan test selesai.

## Kelompok kerja yang tidak bentrok

- **Inventaris:** #16, lalu #17 setelah #15. File utama: seeder, test menu.
- **Database pesanan:** #18, lalu #19. File utama: migration dan model pesanan.
- **Dokumentasi:** #48 sekarang, #45 dan #46 setelah dependency-nya selesai.
- **Preferensi UI:** #51, #52, #53 sebaiknya berurutan karena semuanya menyentuh layout, token warna, dan teks view yang sama.

## Catatan pembagian

- #16 boleh diberikan ke kontributor berbeda saat #15 dikerjakan.
- #18 boleh dimulai paralel karena hanya menambah migration baru.
- #52 dan #53 sebaiknya tidak dikerjakan bersamaan oleh dua orang karena konflik di file layout dan view.
- Setelah #15 selesai, #17 dan #21 dapat dibagi ke dua kontributor.
