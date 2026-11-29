# Kantin Kita

[![CI](https://github.com/AdyShaputraa/kantinkita/actions/workflows/ci.yml/badge.svg)](https://github.com/AdyShaputraa/kantinkita/actions/workflows/ci.yml)

Sistem Informasi Pemesanan Makanan Kantin Kampus Berbasis Web. Aplikasi Laravel untuk mencatat pesanan online dan walk-in, mengelola stok menu, memverifikasi pembayaran, melacak status pesanan, dan menyusun laporan penjualan kantin.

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
| Autentikasi | Login/logout dengan username & password, redirect sesuai peran, rate limit 5 percobaan/menit |
| Registrasi | Pendaftaran akun pemesan mandiri; role selalu `pemesan` |
| Login Google | Masuk/daftar memakai akun Google melalui Socialite; akun baru otomatis berperan `pemesan` |
| Reset kata sandi | Tautan reset dikirim melalui email; email dapat diatur dari halaman Profil |
| Lokalisasi | Pesan validasi bahasa Indonesia, format Rupiah, waktu Asia/Jakarta |
| Health check | `GET /up` |

Modul berikutnya (katalog, pesanan, pembayaran, laporan) sedang dikerjakan dan dilacak sebagai GitHub Issues.

## Dokumentasi

Analisis bisnis, kebutuhan, arsitektur, dan catatan proyek tersedia di `docs/`. Mulai dari [`docs/README.md`](docs/README.md).

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.4 |
| Database | MySQL 8.4 |
| Tampilan | Blade, Tailwind CSS 4, Alpine.js 3 |
| Ikon & font | Heroicons, Plus Jakarta Sans, Fraunces (Fontsource) |
| Build | Vite |
| Container | Laravel Sail, Docker |
| Pengujian | PHPUnit |
| Kualitas kode | Laravel Pint, Larastan |

## Instalasi dengan Docker

Prasyarat: Docker Desktop, Git, dan Node.js 20.19+ atau 22.12+.

```bash
git clone https://github.com/AdyShaputraa/kantinkita.git
cd kantin-kita
cp .env.example .env
```

Windows PowerShell: ganti `cp` dengan `copy .env.example .env`.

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

## Akun Demo

Dibuat oleh `php artisan migrate --seed` (Docker) atau `php artisan db:seed` (tanpa Docker).

| Peran | Username | Password | Halaman awal |
|---|---|---|---|
| Admin | `admin` | `password` | `/admin/dashboard` |
| Pemesan | `pemesan` | `password` | `/katalog` |
| Kasir | `kasir` | `password` | `/kasir/dashboard` |
| Dapur | `dapur` | `password` | `/dapur/queue` |

Akun ini hanya untuk pengembangan lokal. Ganti kata sandi sebelum dipakai di lingkungan nyata.

Seeder yang sama juga mengisi 50 menu contoh lintas kategori, termasuk menu dengan stok habis dan beberapa menu nonaktif.

## Instalasi tanpa Docker

Prasyarat:

- PHP 8.3 atau lebih baru (disarankan 8.4) dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, dan `fileinfo`
- Composer 2
- MySQL 8.4
- Node.js 20.19+ atau 22.12+

```bash
composer install
cp .env.example .env
```

Sesuaikan `.env`:

```dotenv
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kantin_kita
DB_USERNAME=root
DB_PASSWORD=
```

Buat database:

```sql
CREATE DATABASE kantin_kita CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Lanjutkan:

```bash
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Aplikasi berjalan di **http://127.0.0.1:8000**. Untuk pengembangan frontend, jalankan `npm run dev` di terminal terpisah.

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

# Tanpa Docker
php artisan test
```

## Pemecahan Masalah

- **HTTP 500 `Utime failed` / `tempnam()`** — jalankan `docker compose exec laravel.test chown -R sail:sail storage bootstrap/cache`, lalu `docker compose exec -u sail laravel.test php artisan optimize:clear`.
- **Aset tidak muncul** — jalankan `npm run build`, atau `npm run dev` saat pengembangan.
- **Port bentrok** — ubah `APP_PORT` atau `FORWARD_DB_PORT` di `.env`.
- **Perubahan `.env` tidak terbaca** — jalankan `php artisan config:clear`.
