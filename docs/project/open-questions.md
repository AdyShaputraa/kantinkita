# Open Questions

Status per **29 November 2026**. Seluruh pertanyaan sudah diputuskan untuk lingkup MVP UTS. Keputusan dapat diubah dengan memperbarui `decision-log.md` dan memberi komentar pada issue terkait.

| ID | Pertanyaan | Keputusan | Alasan | Status |
|---|---|---|---|---|
| Q-01 | Skeleton Laravel mana yang dipakai? | **Buat skeleton Laravel 13 baru** di repo + Sail (PHP 8.4/MySQL 8.4) + Tailwind 4 + Alpine 3 + Heroicons + Fontsource | Repo kosong; tidak ada proyek lokal yang cocok 100% dengan stack yang diminta (C-01) | **CLOSED** → D-002 |
| Q-02 | Apakah pemesan boleh mendaftar sendiri? | **Ya.** Registrasi mandiri, role selalu `pemesan` (FR-002) | Tanpa registrasi, akun pemesan harus dibuat manual dan tidak scalable | **CLOSED** → D-023 |
| Q-03 | Apakah perlu reset password / email? | **Tidak** untuk MVP. Login username, reset via seeder/tinker | `users` tidak punya email; menambahkannya memperluas lingkup tanpa kebutuhan di laporan | **CLOSED** → D-018 |
| Q-04 | Siapa anggota kedua dan pembagian tugas? | **Ady Shaputra (17241002)** dan **Muhammad Naufal Putra Nadyn (17241030)**. Pembagian: lihat `issue-backlog.md` §4 | UTS mewajibkan 2 anggota dan bukti commit keduanya | **CLOSED** |
| Q-05 | Bagaimana pesanan yang tidak dibayar (stok sudah terpotong)? | **MVP:** kasir membatalkan manual (FR-014). Auto-cancel terjadwal = future enhancement | Menghindari scheduler + aturan baru yang tidak ada di laporan | **CLOSED** → D-024 |
| Q-06 | Bolehkah pemesan membatalkan pesanannya sendiri? | **Tidak.** Pembatalan hanya oleh kasir | UC-08 hanya menyebut Kasir; menambah aksi pemesan berarti requirement baru | **CLOSED** → D-025 |
| Q-07 | Apakah 3 kategori final? | **Ya:** Makanan Utama, Camilan, Minuman | Sesuai kamus data & wireframe; tidak perlu tabel master (D-013) | **CLOSED** → D-013 |
| Q-08 | Jam operasional untuk target ketersediaan 99%? | **Asumsi dokumentasi:** Senin–Jumat 07.00–17.00 (Asia/Jakarta) | KNF-05 tidak mendefinisikan jam; asumsi dicatat agar target terukur | **CLOSED** → D-026 |
| Q-09 | Laporan berbasis tanggal pesanan atau pembayaran? | **Tanggal pesanan** (`orders.created_at`) | Konsisten dengan kode `KNT-YYYYMMDD` dan riwayat pesanan | **CLOSED** → D-016 |
| Q-10 | Perlu unggah bukti bayar QRIS/Transfer? | **Tidak.** Verifikasi manual oleh kasir | Di luar lingkup laporan; menambah storage + validasi file | **CLOSED** → D-027 |

## Catatan

- Q-04: anggota kedua belum tentu memiliki akses ke repository. Tambahkan akun GitHub Naufal sebagai collaborator agar syarat "kontribusi kedua anggota" dapat dibuktikan melalui commit.
- Q-05: risiko stok tertahan tetap ada pada MVP. Mitigasi operasional: kasir wajib membatalkan pesanan yang tidak dibayar pada hari yang sama.
