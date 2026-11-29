# Kebutuhan Non-Fungsional

Sumber: KNF-01 s.d. KNF-06 (Laporan UTS Tabel 7, hal. 14–15; Tabel 8, hal. 15) ditambah kebutuhan turunan yang diperlukan agar sistem dapat diuji.

Setiap NFR harus punya **cara verifikasi** yang dapat dijalankan pada lingkungan UTS (Docker + MySQL). NFR yang tidak dapat diuji dalam lingkup akademik ditandai `Operasional`.

## Ringkasan

| ID | Aspek | Target terukur | Asal | Prioritas |
|---|---|---|---|---|
| NFR-001 | Performance | Muat katalog & simpan/cari pesanan ≤ 3 detik | KNF-01 | Tinggi |
| NFR-002 | Security / Authorization | 100% route pengelolaan tertutup untuk role salah | KNF-02 | Tinggi |
| NFR-003 | Usability / Responsive | Layout berfungsi pada 360 px dan 1366 px | KNF-03 | Sedang |
| NFR-004 | Reliability / Atomicity | 0 stok negatif pada uji konkurensi | KNF-04 | Tinggi |
| NFR-005 | Availability | ≥ 99% selama jam operasional | KNF-05 | Sedang (Operasional) |
| NFR-006 | Auditability | 100% transisi status tercatat lengkap | KNF-06 | Tinggi |
| NFR-007 | Data integrity | Semua FK/unique/check aktif, 0 data yatim | Turunan | Tinggi |
| NFR-008 | Concurrency | Tidak ada oversell pada 20 permintaan paralel | Turunan (risiko #1) | Tinggi |
| NFR-009 | Maintainability | Pint & Larastan bersih; struktur MVC konsisten | Turunan (UTS) | Sedang |
| NFR-010 | Validation & error handling | Semua input divalidasi; pesan berbahasa Indonesia | Turunan (KF-06) | Tinggi |
| NFR-011 | Compatibility | Berjalan di Chrome/Edge/Firefox versi terbaru + mobile | Turunan (KNF-03) | Sedang |
| NFR-012 | Timezone & format | Asia/Jakarta, Rupiah `Rp1.234.567`, tanggal `d M Y` | Turunan | Sedang |
| NFR-013 | External identity security | OAuth state valid, email terverifikasi, 0 kredensial di repo | Turunan (FR-021) | Tinggi |

---

## NFR-001 — Performance

- **Pernyataan**: Halaman katalog, penyimpanan pesanan, dan pencarian data selesai ≤ 3 detik pada kondisi normal (data demo, satu instance).
- **Cara verifikasi**:
  1. Seed 100 menu dan 500 pesanan demo.
  2. Ukur dengan Laravel Debugbar **tidak dipakai**; gunakan `php artisan test` + `DB::listen`, atau `curl -w "%{time_total}"` terhadap 10 request.
  3. Catat p95 waktu respons di `docs/project/nfr-verification.md`.
- **Kriteria lulus**: p95 ≤ 3.000 ms untuk `GET /katalog`, `GET /kasir/pesanan`, `POST /pesanan` (data demo).
- **Catatan**: Query wajib eager-load relasi (hindari N+1) dan memakai index pada kolom filter.
- **Sumber**: KNF-01 (hal. 14); Kriteria Penerimaan #5 (hal. 16).

## NFR-002 — Security / Authorization

- **Pernyataan**: Manajemen menu/stok, verifikasi pembayaran, laporan, dan antrean hanya untuk role berwenang; data pesanan pemesan hanya untuk pemiliknya.
- **Cara verifikasi**: Feature test per route × per role (matriks di `architecture/authorization-matrix.md`), plus uji manual Tabel 21 #6.
- **Kriteria lulus**: Seluruh sel "deny" pada matriks menghasilkan 403/redirect; 0 route pengelolaan tanpa middleware.
- **Kontrol**: password di-hash (bcrypt/argon2), CSRF aktif, mass-assignment protection (`$fillable`), rate limit login (5/menit), pesan login generik.
- **Sumber**: KNF-02; Tabel 21 #6.

## NFR-003 — Usability / Responsive

- **Pernyataan**: Antarmuka responsif pada ponsel pemesan dan komputer kasir; label status mudah dipahami.
- **Cara verifikasi**: Uji viewport 360×640, 768×1024, 1366×768; keyboard-only navigation; kontras teks ≥ 4.5:1.
- **Kriteria lulus**: Tidak ada horizontal scroll yang tidak disengaja; tombol aksi utama dapat dijangkau tanpa zoom; status memakai label teks (bukan hanya warna).
- **Sumber**: KNF-03 (hal. 15); wireframe 1 & 2.

## NFR-004 — Reliability / Atomicity

- **Pernyataan**: Pembuatan pesanan, pembatalan, dan restorasi stok berjalan dalam satu transaksi database.
- **Cara verifikasi**: Uji injeksi kegagalan (lempar exception setelah update stok) → pastikan rollback; uji konkurensi (lihat NFR-008).
- **Kriteria lulus**: Tidak ada pesanan tersimpan tanpa detail item; tidak ada stok berubah tanpa pesanan.
- **Sumber**: KNF-04 (hal. 15); Tabel 22 risiko #1.

## NFR-005 — Availability (Operasional)

- **Pernyataan**: Sistem dapat diakses selama jam operasional dengan ketersediaan minimal 99%.
- **Cara verifikasi**: **Tidak dapat diuji penuh** pada lingkungan UTS tanpa monitoring produksi. Verifikasi terbatas: container `sail up -d` sehat, health endpoint `GET /up` merespons 200, restart container < 60 detik.
- **Kriteria lulus (lingkup UTS)**: `GET /up` 200; dokumentasi deployment dan prosedur restart tersedia. Target 99% dicatat sebagai target operasional, bukan klaim teruji.
- **Sumber**: KNF-05 (hal. 15). **Status: Operasional — jangan diklaim terpenuhi tanpa bukti.**

## NFR-006 — Auditability

- **Pernyataan**: Waktu pembuatan pesanan, waktu pembayaran, dan setiap perubahan status beserta pelakunya tercatat.
- **Cara verifikasi**: Feature test yang menghitung jumlah log setiap transisi; cek `created_at` pesanan, `payments.waktu_bayar`, `order_status_logs`.
- **Kriteria lulus**: 100% transisi (termasuk pembuatan awal) memiliki log dengan `user_id`, `status_lama`, `status_baru`, `created_at`.
- **Sumber**: KNF-06 (hal. 15); Tabel 19 (hal. 30).

## NFR-007 — Data Integrity

- **Pernyataan**: Integritas data dijaga di level database, bukan hanya aplikasi.
- **Kontrol wajib**:
  - FK: `orders.user_id` (nullOnDelete/set null), `orders.kasir_id` (nullOnDelete), `order_items.order_id` (cascade), `order_items.menu_id` (restrict), `payments.order_id` (cascade), `order_status_logs.order_id` (cascade), `order_status_logs.user_id` (restrict).
  - Unique: `users.username`, `orders.kode_pesanan`, `payments.order_id`.
  - Check: `menu_items.harga >= 0`, `menu_items.stok >= 0`, `order_items.jumlah > 0`.
  - Decimal uang: `DECIMAL(12,2)` / `DECIMAL(10,2)` (bukan float).
- **Cara verifikasi**: `SHOW CREATE TABLE` tiap tabel; test yang mencoba insert stok negatif dan duplikat kode.
- **Sumber**: Turunan dari KNF-04 + kamus data.

## NFR-008 — Concurrency

- **Pernyataan**: Pesanan bersamaan untuk stok terakhir tidak menghasilkan oversell atau stok negatif.
- **Cara verifikasi**: Feature test dengan `DB::transaction` + dua koneksi (atau perintah artisan khusus) mensimulasikan 2–20 permintaan paralel pada menu stok 1; idealnya gunakan `Illuminate\Support\Facades\Process` untuk request paralel.
- **Kriteria lulus**: Tepat 1 pesanan berhasil, sisanya ditolak; stok akhir 0; tidak ada nilai negatif.
- **Sumber**: Tabel 22 risiko #1 (hal. 37); KNF-04.

## NFR-009 — Maintainability

- **Pernyataan**: Kode mengikuti konvensi Laravel dan mudah dipahami mahasiswa.
- **Kontrol**: PSR-12 via Laravel Pint; Larastan level 5+; controller tipis + Form Request + Service untuk logika stok; nama route resource; tidak ada query di Blade.
- **Cara verifikasi**: `./vendor/bin/pint --test`, `./vendor/bin/phpstan analyse`, review struktur.
- **Sumber**: Turunan (ketentuan UTS: MVC, controller, Eloquent).

## NFR-010 — Validation & Error Handling

- **Pernyataan**: Semua input divalidasi server-side; pesan kesalahan jelas dan berbahasa Indonesia.
- **Cara verifikasi**: Test validasi per form (menu, order, payment, filter tanggal); cek pesan stok tidak cukup menyebut sisa stok.
- **Kriteria lulus**: Tidak ada 500 pada input tidak valid; pesan menyebut field dan nilai yang diperbolehkan.
- **Sumber**: KF-06; alur alternatif UC-04; Kriteria Penerimaan #1.

## NFR-011 — Compatibility

- **Pernyataan**: Aplikasi berjalan pada browser modern di desktop dan ponsel.
- **Cara verifikasi**: Uji manual Chrome, Edge, Firefox (versi terbaru); cek Alpine.js berfungsi tanpa error console.
- **Kriteria lulus**: Fitur inti (katalog, keranjang, update status) berfungsi di ketiga browser.
- **Sumber**: KNF-03; Batasan 1.6 butir 2.

## NFR-012 — Timezone & Format

- **Pernyataan**: Seluruh waktu disimpan UTC dan ditampilkan Asia/Jakarta; mata uang Rupiah tanpa desimal.
- **Cara verifikasi**: Set `APP_TIMEZONE=Asia/Jakarta`; test pembuatan kode pada 23:59 dan 00:01; cek format `Rp15.000`.
- **Kriteria lulus**: Kode `KNT-YYYYMMDD` mengikuti tanggal lokal; tidak ada selisih 7 jam pada tampilan.
- **Sumber**: Turunan (contoh kode `KNT-20261125` dan wireframe "25 Nov 2026, 11:05").

## NFR-013 — External Identity Security (Google OAuth)

- **Pernyataan**: Login pihak ketiga tidak boleh membuka jalan account takeover atau kebocoran kredensial.
- **Kontrol wajib**:
  - Validasi `state` OAuth (tanpa `stateless()`).
  - Hanya menerima email dengan `email_verified = true`.
  - Role tidak pernah diambil dari request/provider; akun Google selalu `pemesan`.
  - Akun staf ditolak dan pesan tidak membocorkan keberadaan akun.
  - `GOOGLE_CLIENT_SECRET` hanya di `.env`; tidak muncul di log, screenshot, atau issue.
  - Rate limit pada route redirect/callback.
- **Cara verifikasi**: Feature test dengan mock Socialite (#50) + review diff untuk memastikan tidak ada kredensial.
- **Kriteria lulus**: Seluruh test OAuth lulus tanpa kredensial nyata; tidak ada nilai rahasia pada diff/commit.
- **Sumber**: Turunan dari FR-021 dan D-028.
