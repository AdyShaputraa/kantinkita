# Panduan Kontribusi

## Alur branch dan pull request

Setiap issue dikerjakan pada branch sendiri. Commit langsung ke `main` tidak dipakai lagi.

1. Pilih issue dan pastikan dependency-nya sudah selesai (tertutup).
2. Sinkronkan `main`:
   ```bash
   git checkout main
   git pull origin main
   ```
3. Buat branch dari `main`:
   ```bash
   git checkout -b feat/15-stock-adjustment
   ```
   Format nama: `<type>/<nomor-issue>-<slug>`.
   Contoh: `feat/21-menu-catalog`, `fix/36-order-filter`, `test/17-menu-tests`, `docs/45-readme`.
4. Kerjakan perubahan hanya di branch tersebut.
5. Jalankan verifikasi sebelum commit:
   ```bash
   docker compose exec -u sail laravel.test php artisan test
   docker compose exec -u sail laravel.test vendor/bin/pint --test
   docker compose exec -u sail laravel.test vendor/bin/phpstan analyse
   npm run build
   ```
6. Commit dengan Conventional Commits dan nomor issue:
   ```bash
   git commit -m "feat(menu): adjust stock inline (#15)"
   ```
7. Push branch:
   ```bash
   git push -u origin feat/15-stock-adjustment
   ```
8. Buka pull request ke `main`:
   ```bash
   gh pr create --base main --head feat/15-stock-adjustment \
     --title "feat(menu): adjust stock inline (#15)" \
     --body "Ringkasan perubahan, bukti test, dan screenshot bila ada perubahan UI."
   ```
9. Review PR: baca diff, pastikan status check CI hijau, dan cek perubahan UI di desktop serta mobile.
10. Merge PR ke `main` setelah review lolos:
    ```bash
    gh pr merge <nomor-pr> --squash --delete-branch
    ```
    `main` mewajibkan riwayat linear, jadi merge memakai squash. `--delete-branch` menghapus branch di remote sekaligus.
11. Sinkronkan local dan bersihkan branch:
    ```bash
    git checkout main
    git pull origin main
    git branch -d feat/15-stock-adjustment
    ```
12. Tutup issue setelah PR merged dan acceptance criteria terpenuhi.

## CI dan proteksi branch main

Setiap pull request ke `main` dan setiap push ke `main` menjalankan workflow `.github/workflows/ci.yml`:

- `Quality (Pint & PHPStan)`: cek gaya kode dan analisis statis.
- `Tests (PHPUnit + MySQL)`: build aset Vite lalu menjalankan seluruh test di MySQL 8.4.

Branch `main` diproteksi:

- Wajib pull request, tidak ada push langsung.
- Kedua status check di atas wajib hijau.
- Pull request dari kontributor lain wajib mendapat approval code owner (`@AdyShaputraa`).
- Force push dan penghapusan branch diblokir.
- Riwayat linear, jadi merge memakai squash.

Pemilik repo tetap wajib melalui pull request dan CI, tetapi tidak perlu approval orang lain.

## Git hooks

Proyek memakai Husky. Setelah `npm install`, hook `.husky/pre-commit` berjalan otomatis.

- Pre-commit menjalankan `pint --test` di dalam container `laravel.test`.
- Jika container belum berjalan, hook menampilkan pesan dan dilewati agar commit tidak gagal karena Docker.
- Untuk melewati hook saat darurat, gunakan `git commit --no-verify`.
- Untuk mematikan Husky pada satu perintah, gunakan `HUSKY=0 git commit ...`.

## Pekerjaan paralel

Status 29 November 2026:

- Siap dikerjakan sekarang: #16 (seeder menu), #18 (migration transaksi), #48 (dokumentasi pembagian tugas), #51 (hapus label peran di sidebar).
- Siap setelah #15 merged: #17 (test menu dan stok) dan #21 (katalog).
- #52 (tema) dan #53 (bahasa) sebaiknya berurutan karena sama-sama menyentuh token warna, layout, dan teks view.
- #18 harus selesai sebelum #19, lalu #20 dan fitur pesanan lain mengikuti dependency masing-masing.

## Aturan

- Satu issue, satu branch, satu pull request.
- Jangan commit `.env`, kredensial, atau data rahasia.
- Tunggu CI hijau dan approval code owner sebelum merge ke `main`.
- Jangan mencoba melewati proteksi branch.
- Sertakan bukti `php artisan test` pada deskripsi PR.
- Perubahan UI wajib diperiksa pada desktop dan mobile.
- Jika acceptance bergantung pada fitur yang belum ada, catat dependency tersebut di PR dan issue.
- Branch remote yang sudah merged wajib dihapus.
