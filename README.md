# Kantin Kita

[![CI](https://github.com/AdyShaputraa/kantinkita/actions/workflows/ci.yml/badge.svg)](https://github.com/AdyShaputraa/kantinkita/actions/workflows/ci.yml)

Sistem Informasi Pemesanan Makanan Kantin Kampus Berbasis Web. Aplikasi Laravel untuk mencatat pesanan online dan walk-in, mengelola stok menu, memverifikasi pembayaran tunai, memproses pembayaran Midtrans Snap secara otomatis, melacak status pesanan, dan menyusun laporan penjualan kantin.

## Daftar Isi

- [Tim Pengembang](#tim-pengembang)
- [Fitur yang Tersedia](#fitur-yang-tersedia)
- [Dokumentasi](#dokumentasi)
- [Teknologi](#teknologi)
- [Struktur Folder](#struktur-folder)
- [Instalasi dengan Docker](#instalasi-dengan-docker)
- [Akun Demo](#akun-demo)
- [Pembayaran](#pembayaran)
- [Instalasi tanpa Docker](#instalasi-tanpa-docker)
- [Konfigurasi Penting](#konfigurasi-penting)
- [Kredit Aset](#kredit-aset)
- [Kontribusi](#kontribusi)
- [Pengujian](#pengujian)
- [Pemecahan Masalah](#pemecahan-masalah)
- [Lisensi](#lisensi)

## Tim Pengembang

| Nama | NIM | Program Studi |
|---|---|---|
| Ady Shaputra | 17241002 | Teknik Informatika |
| Muhammad Naufal Putra Nadyn | 17241030 | Teknik Informatika |

**Fakultas Teknologi Informasi — Universitas Adhiraja Reswara Sanjaya**

## Fitur yang Tersedia

| Fitur | Keterangan |
|---|---|
| Fondasi aplikasi | Laravel 13, struktur MVC, migration, seeder, dan factory |
| Layout responsif | Layout guest, aplikasi, dan halaman error 403/404 |
| Tema | Pilihan terang, gelap, dan ikuti sistem di navbar; preferensi tersimpan di perangkat |
| Bahasa | Pilihan Indonesia dan Inggris di navbar; preferensi tersimpan di sesi |
| Navigasi per peran | Menu berbeda untuk pemesan, kasir, dapur, dan admin |
| Komponen UI | Tombol, kartu, input, badge status, modal, timeline, pagination, alert, empty state |
| Model pengguna | Role `pemesan`/`kasir`/`dapur`/`admin`, username unik, password nullable untuk akun Google |
| Akses admin | Admin melewati batas role operasional dan memiliki dashboard sendiri |
| Kelola akun | Admin dapat melihat, memfilter, membuat, mengubah, menonaktifkan, dan mereset kata sandi akun |
| Data menu | Tabel `menu_items`, enum kategori, factory, dan status ketersediaan turunan dari stok + aktif |
| Data demo menu | Seeder 50 menu lintas kategori dengan variasi stok, termasuk menu habis dan nonaktif |
| Kelola menu & stok | Kasir dapat menambah, mengubah, menonaktifkan, memfilter, dan menyesuaikan stok menu |
| Katalog & keranjang | Pencarian nama, filter kategori, keranjang di browser, dan checkout |
| Pesanan online | Pesanan dibuat dengan kode unik, dilengkapi detail pesanan dan timeline status |
| Pesanan walk-in | Kasir membuat pesanan atas nama pelanggan langsung dari halaman kasir |
| Riwayat pesanan | Pemesan melihat daftar dan status pesanan miliknya |
| Antrean kasir | Daftar pesanan hari ini dengan filter kode, tanggal, status pesanan, dan status bayar; aksi proses, siap diambil, dan selesai |
| Antrean dapur | Daftar pesanan lunas yang sedang diproses; dapur dapat menandai pesanan siap diambil |
| Pembatalan & restock | Kasir membatalkan pesanan yang belum diproses dan stok dikembalikan tepat satu kali |
| Laporan penjualan | Rekap transaksi selesai & lunas, pendapatan, dan menu terlaris dalam rentang tanggal |
| Dashboard kasir | Ringkasan pesanan aktif, pendapatan hari ini, antrean terbaru, dan stok menipis |
| Pembayaran | Tunai diverifikasi kasir; Midtrans Snap diverifikasi otomatis melalui webhook, sinkronisasi status, dan rekonsiliasi |
| Autentikasi | Login/logout dengan username & password, redirect sesuai peran, rate limit 5 percobaan/menit |
| Registrasi | Pendaftaran akun pemesan mandiri; role selalu `pemesan` |
| Login Google | Masuk/daftar memakai akun Google melalui Socialite; akun baru otomatis berperan `pemesan` |
| Reset kata sandi | Tautan reset dikirim melalui email; email dapat diatur dari halaman Profil |
| Lokalisasi | Pesan validasi bahasa Indonesia, format Rupiah, waktu Asia/Jakarta |
| Health check | `GET /up` |

## Dokumentasi

Dokumen analisis bisnis, kebutuhan, arsitektur, dan catatan proyek tersedia di folder `docs/` pada salinan lokal pengembang. Sebagian besar folder tersebut tidak dilacak Git (lihat `.gitignore`); pengecualiannya adalah [desain database final](docs/architecture/database-design.md) beserta gambar ERD dan struktur tabel, agar dapat ditinjau langsung dari repository.

Peta kebutuhan dan status implementasi dapat dilihat pada [GitHub Issues](https://github.com/AdyShaputraa/kantinkita/issues) dan [milestone](https://github.com/AdyShaputraa/kantinkita/milestones). Setiap issue mencantumkan referensi kebutuhan (FR/BR) dan acceptance criteria.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.4 |
| Database | MySQL 8.4 |
| Tampilan | Blade, Tailwind CSS 4, Alpine.js 3 |
| Ikon & font | Heroicons, Plus Jakarta Sans, Fraunces (Fontsource) |
| Build | Vite |
| Container | Laravel Sail, Docker |
| Payment gateway | Midtrans Snap (sandbox dan production) |
| Pengujian | PHPUnit |
| Kualitas kode | Laravel Pint, Larastan |

## Struktur Folder

```text
app/
  Console/Commands/   Perintah artisan, termasuk benchmark NFR
  Enums/              Enum domain: role, kategori menu, status/tipe pesanan, metode/status bayar
  Http/Controllers/   Controller per area: Auth, Admin, Kasir, Dapur, Account
  Http/Middleware/    Middleware role, locale, dan status akun
  Http/Requests/      Validasi form
  Models/             Model Eloquent
  Policies/           Otorisasi pesanan
  Services/           Logika pesanan, laporan, dan integrasi Midtrans
  Support/            Helper format Rupiah dan waktu
bootstrap/            Bootstrap framework dan cache
config/               Konfigurasi aplikasi
database/
  factories/          Factory data uji
  migrations/         Skema database
  seeders/            Seeder akun demo, menu, dan dataset verifikasi
lang/                 Terjemahan Indonesia dan Inggris
public/               Aset publik dan hasil build Vite
resources/
  css/                Sumber Tailwind CSS
  js/                 Sumber Alpine.js dan motion
  views/              Blade per area: auth, catalog, orders, kasir, dapur, admin, components
routes/
  web.php             Route web
  api.php             Webhook Midtrans
  console.php         Scheduler rekonsiliasi Midtrans
storage/              Log, cache, dan file sementara
tests/
  Feature/            Test fitur dan acceptance
  Unit/               Test unit
  Fixtures/           Worker untuk uji konkurensi
docker/               Konfigurasi PHP (opcache)
compose.yaml          Layanan Laravel Sail + MySQL
```

## Instalasi dengan Docker

Prasyarat: Docker Desktop, Git, dan Node.js 20.19+ atau 22.12+.

```bash
git clone https://github.com/AdyShaputraa/kantinkita.git
cd kantinkita
cp .env.example .env
```

Windows PowerShell: ganti `cp` dengan `copy .env.example .env`. Untuk Command Prompt, ganti `${PWD}` pada perintah Composer di bawah dengan `%cd%`.

```bash
# 1. Dependensi PHP di host (memakai image composer, tanpa perlu PHP lokal)
docker run --rm -v "${PWD}:/app" -w /app composer:2 install

# 2. Jalankan aplikasi dan database
docker compose up -d

# 3. Isi volume vendor di dalam container
docker compose exec laravel.test composer install

# 4. Perbaiki kepemilikan direktori tulis
docker compose exec laravel.test chown -R sail:sail storage bootstrap/cache

# 5. Inisialisasi aplikasi
docker compose exec -u sail laravel.test php artisan key:generate
docker compose exec -u sail laravel.test php artisan migrate --seed

# 6. Build aset frontend
npm install
npm run build

# 7. Restart setelah vendor terisi
docker compose restart laravel.test
```

Akses aplikasi di **http://localhost**. MySQL dapat diakses dari host pada port **3308** (sesuai `FORWARD_DB_PORT`).

Halaman pertama yang muncul adalah **login**. Akun demo tersedia untuk setiap peran; lihat bagian [Akun Demo](#akun-demo).

Jika port 80 atau 3308 sudah dipakai, ubah `APP_PORT` / `FORWARD_DB_PORT` di `.env` lalu jalankan `docker compose up -d` kembali.

Untuk pengembangan frontend dengan hot reload, jalankan `npm run dev` di host. Health check aplikasi tersedia di **http://localhost/up**.

## Akun Demo

Dibuat oleh `php artisan migrate --seed` atau `php artisan db:seed`, baik pada instalasi Docker maupun native.

| Peran | Username | Password | Halaman awal |
|---|---|---|---|
| Admin | `admin` | `password` | `/admin/dashboard` |
| Pemesan | `pemesan` | `password` | `/katalog` |
| Kasir | `kasir` | `password` | `/kasir/dashboard` |
| Dapur | `dapur` | `password` | `/dapur/queue` |

Akun ini hanya untuk pengembangan lokal. Ganti kata sandi sebelum dipakai di lingkungan nyata.

Untuk menguji Midtrans, gunakan akun `pemesan` dan kredensial sandbox. Akun `kasir` hanya dapat memverifikasi pembayaran tunai; pembayaran Midtrans diverifikasi otomatis.

Seeder yang sama juga mengisi 50 menu contoh lintas kategori, termasuk menu dengan stok habis dan beberapa menu nonaktif.

### Dataset Verifikasi

Selain data demo dasar, tersedia seeder untuk pengujian. Jalankan hanya pada database demo karena keduanya mengubah data yang sudah ada.

| Seeder | Isi | Perintah |
|---|---|---|
| `BlackBoxSeeder` | 6 pesanan skenario black box pada 25 November 2026 | `php artisan db:seed --class=BlackBoxSeeder` |
| `NfrDatasetSeeder` | 100 menu dan 500 pesanan untuk benchmark; **menghapus seluruh data menu dan pesanan lama** | `php artisan db:seed --class=NfrDatasetSeeder` |

Untuk Docker, awali perintah seeder dengan `docker compose exec -u sail laravel.test`. Setelah dataset NFR dimuat dan server aplikasi berjalan, benchmark dapat dijalankan dengan `php artisan nfr:benchmark --base-url=<URL aplikasi>`.

```bash
# Docker: container mengakses nginx internal pada port 80
docker compose exec -u sail laravel.test php artisan nfr:benchmark --base-url=http://127.0.0.1

# Native: default http://127.0.0.1:8000 saat memakai php artisan serve
php artisan nfr:benchmark
```

## Pembayaran

Aplikasi mendukung dua skema pembayaran:

| Skema | Nilai `metode_bayar` | Verifikasi |
|---|---|---|
| Tunai di kasir | `tunai` | Kasir atau admin menekan **Tandai Lunas** pada halaman pesanan |
| Midtrans Snap | `midtrans` | Otomatis dari webhook Midtrans, tanpa tombol verifikasi manual |

Nilai lama `qris` dan `transfer` tetap dapat dibaca untuk data historis, tetapi tidak lagi ditampilkan pada form pemesanan dan tidak dapat diverifikasi manual.

### Alur Midtrans Snap

1. Pemesan memilih Midtrans saat checkout.
2. Aplikasi membuat Snap token di server. Halaman detail pesanan menampilkan tombol **Bayar Sekarang**, **Cek status**, dan batas waktu sesi.
3. Popup Snap menampilkan kanal pembayaran yang aktif: QRIS, VA, e-wallet, atau kartu.
4. Midtrans mengirim notifikasi ke `POST /api/midtrans/notification`.
5. Aplikasi memvalidasi signature, mencocokkan nominal, lalu melakukan challenge status ke Midtrans sebelum mengubah data.
6. Pembayaran menjadi `lunas` tanpa aksi kasir. Pesanan tetap `menunggu_konfirmasi` sampai kasir menekan **Proses**.
7. Jika sesi kedaluwarsa atau transaksi dibatalkan, pesanan dibatalkan, stok dikembalikan tepat satu kali, dan timeline mencatat aktor **Sistem**.

Pemetaan status Midtrans:

| Status Midtrans | Status pembayaran | Status pesanan |
|---|---|---|
| `pending` | `menunggu` | tetap |
| `capture` atau `settlement` dengan `fraud_status=accept` | `lunas` | tetap |
| `capture` dengan `fraud_status=challenge` | `menunggu` | tetap |
| `cancel`, `expire`, `deny`, atau `failure` | `dibatalkan` | `dibatalkan` dan stok kembali |
| `refund` atau `chargeback` | tidak diubah otomatis | ditinjau manual melalui dashboard Midtrans |

### Konfigurasi Midtrans

Isi kredensial pada `.env`:

```env
MIDTRANS_MERCHANT_ID=
MIDTRANS_CLIENT_KEY=
MIDTRANS_SERVER_KEY=
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_EXPIRY_MINUTES=30
```

| Variabel | Wajib | Keterangan |
|---|---|---|
| `MIDTRANS_MERCHANT_ID` | Tidak | ID merchant untuk identifikasi |
| `MIDTRANS_CLIENT_KEY` | Ya | Client key, dipakai Snap.js di browser |
| `MIDTRANS_SERVER_KEY` | Ya | Server key, hanya dipakai di server. Jangan pernah dikirim ke browser atau log |
| `MIDTRANS_IS_PRODUCTION` | Tidak | `false` untuk sandbox, `true` untuk production |
| `MIDTRANS_EXPIRY_MINUTES` | Tidak | Masa berlaku sesi, minimal 5 menit, default 30 menit |

Langkah aktivasi:

1. Aktifkan Snap pada dashboard Midtrans dan salin Client Key serta Server Key dari environment yang sama, sandbox atau production.
2. Isi `.env`, lalu jalankan:
   ```bash
   php artisan config:clear
   php artisan migrate
   ```
3. Daftarkan **Notification URL**:
   ```text
   https://domain-anda.com/api/midtrans/notification
   ```
   Ini adalah webhook server ke server. Untuk lokal, Midtrans tidak dapat menjangkau `localhost`; gunakan tunnel HTTPS atau andalkan tombol **Cek status**.
4. Jalankan scheduler:
   ```bash
   php artisan schedule:work
   ```
   Di server, tambahkan cron `* * * * * php /path/artisan schedule:run`. Command `midtrans:reconcile` berjalan setiap lima menit.

### Redirect URL dashboard

Kolom **Successful payment** dan **Failed payment** di dashboard Midtrans adalah redirect browser, bukan webhook. Isinya harus URL publik:

```text
https://domain-anda.com/pesanan-saya
```

`http://localhost/...` ditolak Midtrans. Untuk transaksi dari aplikasi ini, halaman kembali yang sebenarnya sudah diatur per transaksi oleh `SnapClient` ke detail pesanan masing-masing. Jadi kolom dashboard tersebut hanya fallback, dan pada mode popup pengguna tetap berada di halaman pesanan melalui callback Snap.

### Pengujian sandbox

1. Masuk sebagai `pemesan` / `password`, tambahkan menu ke keranjang, lalu pilih **Midtrans**.
2. Bayar melalui popup Snap dan simulator sandbox.
3. Klik **Cek status** pada halaman pesanan. Status diambil dari Snap token dan halaman diperbarui.
4. Masuk sebagai `kasir` / `password` untuk melihat antrean. Pesanan tunai memiliki tombol **Tandai Lunas**; pesanan Midtrans tidak.
5. Untuk menguji pembatalan, batalkan transaksi di dashboard Midtrans, lalu klik **Cek status**. Pesanan harus berubah menjadi dibatalkan dan stok kembali.

Command manual:

```bash
php artisan midtrans:reconcile
php artisan midtrans:reconcile KNT-20261130-001
```

### Troubleshooting pembayaran

| Gejala | Penyebab | Tindakan |
|---|---|---|
| Halaman menampilkan "Midtrans belum dikonfigurasi" | Kredensial kosong | Isi `.env` lalu `php artisan config:clear` |
| Dashboard menolak `http://localhost/...` | Midtrans hanya menerima URL publik | Isi URL publik atau tunnel. Redirect popup tetap ditangani per transaksi |
| Popup muncul tetapi status tetap pending setelah dibatalkan | Webhook tidak dapat menjangkau localhost, atau transaksi belum pernah memilih metode | Klik **Cek status** atau jalankan `midtrans:reconcile`. Jika belum memilih metode, tunggu sesi kedaluwarsa |
| "Status pembayaran belum dapat diperiksa" | Core API mengembalikan 403 atau gangguan jaringan | Aplikasi memakai endpoint status Snap untuk pembayaran yang memiliki Snap token. Periksa `storage/logs/laravel.log` |
| Tombol **Tandai Lunas** tidak muncul pada Midtrans | Verifikasi Midtrans otomatis | Bukan bug. Gunakan tunai jika ingin verifikasi manual |
| Pesanan Midtrans lunas tidak bisa dibatalkan | Pembatalan otomatis diblokir untuk pembayaran lunas | Lakukan refund manual melalui dashboard Midtrans |

### Keamanan

- Signature notifikasi diverifikasi dengan SHA512 dan `hash_equals`.
- Notifikasi di-challenge ke status Midtrans sebelum status pembayaran diubah.
- Nominal notifikasi harus sama dengan total pesanan.
- Perubahan status bersifat idempoten; notifikasi ganda tidak mengubah `waktu_bayar` dan tidak menggandakan pengembalian stok.
- Setiap event dicatat pada `payment_events` untuk audit.
- Server key hanya berada di server. Jangan menaruh kredensial Midtrans di repository.

Jika kredensial belum diisi, halaman pesanan Midtrans menampilkan peringatan dan pembayaran tunai tetap dapat digunakan.

## Instalasi tanpa Docker

Bagian ini untuk menjalankan aplikasi langsung di host, tanpa Docker. Langkahnya sama untuk Windows, macOS, dan Linux; yang berbeda hanya cara memasang prasyarat. CI proyek juga menjalankan PHP dan MySQL langsung di runner, tanpa Docker.

### Prasyarat

| Kebutuhan | Keterangan |
|---|---|
| PHP | **8.4.1 atau lebih baru** (wajib). `composer.json` mensyaratkan `^8.4`, dan PHPUnit 13 mensyaratkan minimal 8.4.1. |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `bcmath`, `curl`, dan `zip`. |
| Composer | Versi 2. |
| Database | MySQL 8.4 (disarankan, sama dengan CI) atau MariaDB 10.4+. |
| Node.js | 20.19+ atau 22.12+. |
| Git | Versi terbaru. |

Cek versi yang terpasang:

```bash
php -v
php -m
composer --version
node -v
mysql --version
```

Cara mendapatkan prasyarat (contoh umum):

- **Windows**: Laragon dengan PHP 8.4 dan MySQL, atau installer PHP dari php.net. Pastikan `php` ada di `PATH`.
- **macOS**: Homebrew untuk PHP 8.4 dan MySQL.
- **Linux**: paket PHP 8.4 dan MySQL/MariaDB dari repositori distro atau repositori pihak ketiga yang tepercaya.

Jika `php -m` tidak menampilkan `pdo_mysql`, aktifkan ekstensi tersebut di `php.ini` lalu restart terminal.

### 1. Clone dan pasang dependensi

```bash
git clone https://github.com/AdyShaputraa/kantinkita.git
cd kantinkita
composer install
cp .env.example .env
```

Windows PowerShell: ganti `cp` dengan `copy .env.example .env`.

### 2. Konfigurasi `.env`

```dotenv
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kantin_kita
DB_USERNAME=root
DB_PASSWORD=
```

- `DB_USERNAME`/`DB_PASSWORD` mengikuti akun MySQL Anda. Jika bukan `root`, pastikan akun tersebut punya akses ke database aplikasi dan database test.
- `DB_HOST` harus `127.0.0.1` atau `localhost`, bukan `mysql` (nilai itu hanya untuk Docker).
- Untuk login Google, sesuaikan `GOOGLE_REDIRECT_URI` dengan `APP_URL`, misalnya `http://127.0.0.1:8000/auth/google/callback`.

Buat application key:

```bash
php artisan key:generate
```

### 3. Siapkan database

Test memakai database terpisah bernama `testing`, jadi buat **dua** database:

```sql
CREATE DATABASE kantin_kita CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Lewat CLI:

```bash
mysql -u root -p -e "CREATE DATABASE kantin_kita CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Bisa juga memakai phpMyAdmin, HeidiSQL, DBeaver, atau GUI lain. Jika akun MySQL bukan `root`, berikan akses ke kedua database tersebut.

### 4. Migrasi dan isi data demo

```bash
php artisan migrate --seed
```

### 5. Build aset frontend

```bash
npm install
npm run build
```

### 6. Jalankan aplikasi

```bash
php artisan serve
```

Aplikasi berjalan di **http://127.0.0.1:8000**. Untuk pengembangan frontend dengan hot reload, jalankan `npm run dev` di terminal terpisah.

### 7. Verifikasi

```bash
php artisan test
php vendor/bin/pint --test
php vendor/bin/phpstan analyse
```

`php artisan test` memakai database `testing`, bukan `kantin_kita`. Kredensial database diambil dari `.env`; pastikan database `testing` sudah dibuat.

### Troubleshooting

| Gejala | Solusi |
|---|---|
| `composer install` gagal karena versi PHP | Upgrade PHP ke 8.4.1+ lalu jalankan ulang. |
| `could not find driver` | Aktifkan `pdo_mysql` di `php.ini`, restart terminal. |
| `Unknown database 'testing'` | Buat database `testing` seperti langkah 3. |
| `SQLSTATE[HY000] [2002]` atau host `mysql` tidak ditemukan | Ubah `DB_HOST` di `.env` menjadi `127.0.0.1`. |
| `Access denied for user` | Periksa `DB_USERNAME`/`DB_PASSWORD`, dan pastikan user punya akses ke `kantin_kita` dan `testing`. |
| Perubahan `.env` tidak terbaca | Jalankan `php artisan config:clear`. |
| Test memakai database yang salah | Pastikan `DB_DATABASE=testing` masih ada di `phpunit.xml`. |

**Catatan database:** CI memakai MySQL 8.4. MariaDB biasanya kompatibel dengan skema proyek ini, tetapi perbedaan kecil bisa muncul; hasil CI tetap menjadi acuan. SQLite bukan jalur default karena test dan CI menggunakan MySQL.

## Konfigurasi Penting

| Variabel | Keterangan |
|---|---|
| `APP_URL` | URL aplikasi |
| `APP_TIMEZONE` | Zona penyimpanan waktu (`UTC`) |
| `APP_DISPLAY_TIMEZONE` | Zona tampilan waktu (`Asia/Jakarta`) |
| `APP_PORT` | Port aplikasi pada Docker (default `80`) |
| `FORWARD_DB_PORT` | Port MySQL dari host (default `3308`) |
| `DB_*` | Koneksi database |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Kredensial OAuth Google; tanpa nilai ini tombol login Google akan gagal |

Jangan commit file `.env`. Salin nilai yang dibutuhkan ke `.env.example` tanpa data rahasia.

### Login Google

1. Buat OAuth client tipe *Web application* di Google Cloud Console.
2. Tambahkan redirect URI `http://localhost/auth/google/callback` (sesuaikan `APP_URL` dan port).
3. Isi `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, dan `GOOGLE_REDIRECT_URI` di `.env`, lalu jalankan `php artisan config:clear`.
4. Akun hasil login Google selalu berperan `pemesan` dan tidak memiliki password. Akun `kasir`/`dapur` tetap memakai username dan password.

### Email dan reset kata sandi

Untuk mengirim tautan reset kata sandi, isi konfigurasi SMTP dan set `MAIL_MAILER=smtp`.

| Variabel | Rekomendasi |
|---|---|
| `MAIL_MAILER` | `smtp` untuk pengiriman nyata, `log` saat pengembangan |
| `MAIL_HOST` | Host SMTP penyedia, contoh `smtp-relay.brevo.com` |
| `MAIL_PORT` | `587` untuk STARTTLS, `465` untuk TLS langsung |
| `MAIL_SCHEME` | `null` untuk port 587, `smtps` untuk port 465 |
| `MAIL_USERNAME` | Username SMTP dari penyedia |
| `MAIL_PASSWORD` | SMTP key atau password SMTP, bukan kata sandi akun |
| `MAIL_FROM_ADDRESS` | Alamat pengirim yang sudah diverifikasi penyedia |
| `MAIL_FROM_NAME` | `${APP_NAME}` atau `Kantin Kita` |

Setelah mengubah `.env`, jalankan `php artisan config:clear`. Akun tanpa email dapat menambahkan email melalui halaman Profil sebelum memakai fitur lupa kata sandi.

## Kredit Aset

Foto panel autentikasi: [Nasi Campur dengan Lauk beraneka Ragam](https://commons.wikimedia.org/wiki/File:Nasi_Campur_dengan_Lauk_beraneka_Ragam.jpg) oleh Astari28, lisensi [CC BY 4.0](https://creativecommons.org/licenses/by/4.0). Berkas disimpan di `public/images/auth/kantin-kita.jpg`.

## Kontribusi

Alur branch, pull request, review, merge, dan penghapusan branch dijelaskan di [CONTRIBUTING.md](CONTRIBUTING.md).

## Pengujian

```bash
# Docker
docker compose exec -u sail laravel.test php artisan test
docker compose exec -u sail laravel.test vendor/bin/pint --test
docker compose exec -u sail laravel.test vendor/bin/phpstan analyse

# Tanpa Docker
php artisan test
php vendor/bin/pint --test
php vendor/bin/phpstan analyse

# Aset frontend
npm run build
```

Test menggunakan database `testing` (MySQL). Uji konkurensi menjalankan worker PHP terpisah, jadi pastikan database `testing` sudah dibuat dan tidak dipakai aplikasi lain saat test berjalan.

## Pemecahan Masalah

- **HTTP 500 `Utime failed` / `tempnam()`** — jalankan `docker compose exec laravel.test chown -R sail:sail storage bootstrap/cache`, lalu `docker compose exec -u sail laravel.test php artisan optimize:clear`.
- **Aset tidak muncul** — jalankan `npm run build`, atau `npm run dev` saat pengembangan.
- **Port bentrok** — ubah `APP_PORT` atau `FORWARD_DB_PORT` di `.env`.
- **Perubahan `.env` tidak terbaca** — jalankan `php artisan config:clear`.

## Lisensi

Proyek ini dilisensikan di bawah [MIT License](LICENSE).
