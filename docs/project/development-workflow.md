# Development Workflow

Issue: **#3 — [INFRA] Define project conventions, branching and commit workflow**
Status: **APPROVED** — 29 November 2026
Berlaku untuk seluruh pekerjaan pada repository `AdyShaputraa/kantinkita`.

## 1. Prinsip

1. `main` selalu berada pada kondisi dapat dijalankan.
2. Setiap pekerjaan dimulai dari issue GitHub, bukan dari ide mendadak.
3. Satu PR = satu issue (kecuali perbaikan darurat).
4. Kedua anggota harus terlihat kontribusinya melalui commit bermakna.
5. Tidak ada rahasia (`.env`, kredensial Google) di repository.
6. Lingkungan pengembangan memakai **Docker yang sudah ada**; tidak menarik image baru.

## 2. Lingkungan Docker

### 2.1 Image yang dipakai (sudah tersedia lokal, per 29 Nov 2026)

| Kebutuhan | Image | Bukti |
|---|---|---|
| Aplikasi (PHP 8.4) | `sail-8.4/app:latest` | dipakai `website-desa-laravel.test-1` dan `laravel-app-laravel.test-1` |
| Database | `mysql:8.4` | dipakai `website-desa-mysql-1` |
| Composer (bootstrap) | `composer:2` | tersedia lokal |
| PHP CLI (utilitas) | `php:8.4-cli` | tersedia lokal |
| Node (utilitas) | `node:22-bookworm-slim` | tersedia lokal |

**Aturan keras:**
- Jangan menjalankan `docker pull`, `docker compose pull`, atau `docker compose up --pull always`.
- Jangan menjalankan `docker compose build` selama image `sail-8.4/app:latest` masih ada.
- Jika image hilang, hentikan pekerjaan dan minta persetujuan; jangan menarik sendiri.
- Referensi konfigurasi yang terbukti berjalan: container `website-desa-laravel.test-1` + `website-desa-mysql-1`.

### 2.2 Standar `compose.yaml`

```yaml
services:
    laravel.test:
        build:
            context: './vendor/laravel/sail/runtimes/8.4'
            dockerfile: Dockerfile
            args:
                WWWGROUP: '${WWWGROUP}'
        image: 'sail-8.4/app'
        extra_hosts:
            - 'host.docker.internal:host-gateway'
        ports:
            - '${APP_PORT:-80}:80'
            - '${VITE_PORT:-5173}:${VITE_PORT:-5173}'
        environment:
            WWWUSER: '${WWWUSER}'
            LARAVEL_SAIL: 1
            XDEBUG_MODE: '${SAIL_XDEBUG_MODE:-off}'
            XDEBUG_CONFIG: '${SAIL_XDEBUG_CONFIG:-client_host=host.docker.internal}'
            IGNITION_LOCAL_SITES_PATH: '${PWD}'
        volumes:
            - '.:/var/www/html'
            - 'vendor:/var/www/html/vendor'
            - 'node_modules:/var/www/html/node_modules'
            - './docker/php/opcache.ini:/etc/php/8.4/cli/conf.d/99-opcache.ini:ro'
        networks:
            - sail
        depends_on:
            mysql:
                condition: service_healthy
    mysql:
        image: 'mysql:8.4'
        ports:
            - '${FORWARD_DB_PORT:-3306}:3306'
        environment:
            MYSQL_ROOT_PASSWORD: '${DB_PASSWORD}'
            MYSQL_ROOT_HOST: '%'
            MYSQL_DATABASE: '${DB_DATABASE}'
            MYSQL_USER: '${DB_USERNAME}'
            MYSQL_PASSWORD: '${DB_PASSWORD}'
            MYSQL_ALLOW_EMPTY_PASSWORD: 1
            MYSQL_EXTRA_OPTIONS: '${MYSQL_EXTRA_OPTIONS:-}'
        volumes:
            - 'sail-mysql:/var/lib/mysql'
            - './vendor/laravel/sail/database/mysql/create-testing-database.sh:/docker-entrypoint-initdb.d/10-create-testing-database.sh'
        networks:
            - sail
        healthcheck:
            test:
                - CMD
                - mysqladmin
                - ping
                - '-p${DB_PASSWORD}'
            retries: 3
            timeout: 5s
networks:
    sail:
        driver: bridge
volumes:
    sail-mysql:
        driver: local
    vendor:
        driver: local
    node_modules:
        driver: local
```

### 2.3 Konsekuensi volume `vendor` dan `node_modules`

Karena `vendor` dan `node_modules` adalah **named volume**, isi container tidak otomatis sama dengan host:

- `./vendor/laravel/sail` tetap harus ada di host karena dipakai sebagai build context dan bind mount `create-testing-database.sh`.
- Isi runtime container diambil dari volume, jadi dependensi harus dipasang **di dalam container** setelah `up`.
- Setelah mengubah `composer.json` / `package.json`, jalankan ulang instalasi di container.

### 2.4 Urutan bootstrap (dipakai pada #4)

```powershell
# 1. Dependensi host memakai image composer yang sudah ada (tanpa pull)
docker run --rm -v "${PWD}:/app" -w /app composer:2 install --no-interaction

# 2. Siapkan file opcache SEBELUM up (jika tidak ada, Docker membuat folder)
#    docker/php/opcache.ini harus berupa file

# 3. Jalankan stack dengan image lokal, tanpa build/pull
docker compose up -d --no-build --pull never

# 4. Isi volume vendor & node_modules di container
docker compose exec laravel.test composer install --no-interaction
docker compose exec laravel.test npm install

# 5. Perbaiki kepemilikan (server berjalan sebagai user sail, bukan root)
docker compose exec laravel.test chown -R sail:sail storage bootstrap/cache

# 6. Inisialisasi aplikasi
docker compose exec laravel.test php artisan key:generate
docker compose exec laravel.test php artisan package:discover
docker compose exec laravel.test php artisan migrate

# 7. Wajib restart setelah vendor pertama kali terisi
docker compose restart laravel.test
```

**Jebakan yang sudah terbukti terjadi:**
- Container di-`up` sebelum `vendor` ada → supervisord gagal menjalankan `artisan serve` dan menyerah. Setelah `composer install`, **restart** container.
- Direktori `storage` dan `bootstrap/cache` dimiliki `root`, sedangkan server berjalan sebagai `sail` → error `tempnam(): file created in the system's temporary directory` (HTTP 500). Jalankan `chown -R sail:sail storage bootstrap/cache`.
- Warning `The "PWD" variable is not set` berasal dari `IGNITION_LOCAL_SITES_PATH` di Windows dan tidak memengaruhi aplikasi.
- Port MySQL host default `3306` bentrok dengan MySQL lokal; proyek ini memakai `FORWARD_DB_PORT=3308`.

### 2.4a Catatan path Windows

Direktori proyek mengandung karakter `&` (`Materi & Tugas`). Hal ini membuat shim `node_modules/.bin/vite` gagal di-resolve saat `npm run build` (path terpotong). Karena itu `package.json` memakai pemanggilan langsung:

```json
"build": "node ./node_modules/vite/bin/vite.js build",
"dev": "node ./node_modules/vite/bin/vite.js"
```

Jangan mengembalikannya ke `vite build` selama proyek berada di path ber-`&`.

### 2.5 Perintah harian

```powershell
docker compose up -d
docker compose ps
docker compose logs -f laravel.test
docker compose exec -u sail laravel.test php artisan <perintah>
docker compose exec -u sail laravel.test php artisan test
docker compose down
```

Catatan:
- **Selalu pakai `-u sail` untuk `php artisan` dan test.** Menjalankannya sebagai `root` membuat `storage/framework/views` dimiliki root, lalu server (user `sail`) gagal `touch()` dan muncul HTTP 500 `Utime failed: Operation not permitted`.
- Jika sudah terlanjur: `docker compose exec laravel.test chown -R sail:sail storage bootstrap/cache` lalu `php artisan optimize:clear` sebagai `sail`.
- Binary `vendor/bin/sail` hanya tersedia bila `vendor` host terisi. Jika ragu, gunakan `docker compose exec laravel.test` (selalu benar).
- Port MySQL default `3306` dapat bentrok dengan MySQL lokal/Laragon. Set `FORWARD_DB_PORT=3308` di `.env` bila perlu.
- Jangan menghapus volume `sail-mysql` tanpa persetujuan (menghapus data).

## 3. Alur Branch

| Jenis | Pola | Contoh |
|---|---|---|
| Fitur | `feat/<issue>-<slug>` | `feat/23-atomic-order-creation` |
| Perbaikan | `fix/<issue>-<slug>` | `fix/31-double-restock` |
| Pengujian | `test/<issue>-<slug>` | `test/26-concurrency-tests` |
| Dokumentasi | `docs/<issue>-<slug>` | `docs/45-readme` |
| Infrastruktur | `chore/<issue>-<slug>` | `chore/4-sail-bootstrap` |
| Refactor | `refactor/<issue>-<slug>` | `refactor/29-transition-service` |

Aturan:
1. Branch dibuat dari `main` terbaru (`git switch main && git pull`).
2. Nama branch memakai nomor issue agar traceability jelas.
3. Tidak ada commit langsung ke `main`, kecuali commit bootstrap sebelum alur PR aktif.
4. Branch dihapus setelah PR di-merge.
5. Jangan `force-push` ke `main`. `force-push` ke branch sendiri hanya bila belum ada review.

## 4. Pull Request

1. Buka PR ke `main` dengan judul `[#<issue>] <ringkasan>`.
2. Isi template PR (`.github/pull_request_template.md`).
3. Wajib menyebut `Closes #<issue>` di deskripsi.
4. Minimal **1 approval** dari anggota lain.
5. Gunakan **Merge commit**, bukan Squash, agar commit kedua anggota tetap terlihat untuk penilaian UTS.
6. Pastikan quality gate lulus sebelum meminta review.
7. Perubahan UI wajib menyertakan screenshot.
8. PR yang mengubah skema wajib menyebutkan migration dan dampaknya.

## 5. Conventional Commits

Format:

```
<type>(<scope>): <subject> (#<issue>)

<body opsional: alasan/perubahan penting>
```

| Type | Dipakai untuk |
|---|---|
| `feat` | Fitur baru |
| `fix` | Perbaikan bug |
| `test` | Menambah/mengubah test |
| `docs` | Dokumentasi |
| `refactor` | Perubahan struktur tanpa mengubah perilaku |
| `chore` | Tooling, konfigurasi, dependensi |
| `perf` | Peningkatan performa |

Scope yang dipakai: `auth`, `menu`, `order`, `payment`, `report`, `ui`, `db`, `infra`, `docs`.

Contoh:
```
feat(auth): add google oauth login (#49)
feat(order): create order atomically with stock lock (#23)
test(inventory): cover concurrent ordering (#26)
chore(infra): bootstrap laravel 13 with sail (#4)
```

Aturan commit:
- Satu commit = satu perubahan logis; hindari commit "wip" di branch final.
- Subjek maksimal 72 karakter, imperatif, tanpa titik di akhir.
- Jangan commit `.env`, kredensial, `vendor/`, `node_modules/`, hasil build.
- Setiap commit menyebut nomor issue.

## 6. Quality Gate

Dijalankan sebelum push dan sebelum meminta review:

```powershell
docker compose exec laravel.test ./vendor/bin/pint --test
docker compose exec laravel.test ./vendor/bin/phpstan analyse
docker compose exec laravel.test php artisan test
```

| Gate | Standar |
|---|---|
| Pint | Tidak ada pelanggaran gaya |
| Larastan | Level minimal 5, tanpa error |
| Test | Seluruh test lulus di MySQL (bukan SQLite) |
| Migration | `migrate:fresh --seed` berhasil |
| Rahasia | Tidak ada kredensial di diff |

Pengecualian (mis. analisis statis pada file generated) harus ditulis di PR.

## 7. Definition of Done

1. Acceptance criteria issue terpenuhi.
2. Test relevan ditambahkan dan lulus.
3. Quality gate bersih.
4. Dokumentasi diperbarui bila perilaku berubah.
5. Tidak ada rahasia di diff.
6. PR di-approve anggota lain dan di-merge.
7. Issue tertutup otomatis melalui `Closes #<issue>`.

## 8. Pembagian Area untuk Mengurangi Konflik

| Area | Pemilik utama |
|---|---|
| `app/Http/Controllers/Auth`, `app/Http/Middleware`, `app/Models/User` | Ady |
| `app/Services/Order*`, `app/Services/Stock*`, route pemesan | Ady |
| `app/Http/Controllers/Kasir/Menu*`, `app/Models/MenuItem`, `app/Http/Controllers/Dapur` | Naufal |
| `app/Http/Controllers/Kasir/Report*`, `resources/views/kasir/reports` | Naufal |
| `resources/views/layouts`, komponen Blade bersama | Koordinasi sebelum ubah |
| `database/migrations` | Sesuai issue; koordinasi nomor timestamp |

Aturan tambahan:
- File bersama (`routes/web.php`, `resources/css/app.css`) diubah pada PR terpisah bila memungkinkan.
- Jika terjadi konflik, selesaikan dengan pemilik area; jangan menimpa perubahan orang lain.

## 9. Penanganan Rahasia & Kredensial

1. `.env` tidak pernah di-commit; `.env.example` diperbarui dengan nama variabel dan nilai kosong.
2. Kredensial Google (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`) hanya di `.env` lokal.
3. Screenshot untuk laporan tidak boleh menampilkan nilai kredensial.
4. Jika kredensial bocor: rotasi di Google Cloud Console, lalu perbarui `.env`.

## 10. Checklist PR

- [ ] Judul menyebut nomor issue.
- [ ] Deskripsi menyertakan `Closes #<issue>`.
- [ ] Perubahan sesuai scope issue (tidak menambah fitur diam-diam).
- [ ] Test ditambahkan/diperbarui.
- [ ] Pint, Larastan, dan test lulus.
- [ ] Tidak ada rahasia di diff.
- [ ] Screenshot untuk perubahan UI.
- [ ] Reviewer dari anggota lain sudah approve.
