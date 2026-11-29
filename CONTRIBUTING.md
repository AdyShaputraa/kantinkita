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
9. Review PR: baca diff, cek hasil test, dan cek perubahan UI di desktop serta mobile.
10. Merge PR ke `main` setelah review lolos:
    ```bash
    gh pr merge <nomor-pr> --merge --delete-branch
    ```
    `--delete-branch` menghapus branch di remote sekaligus.
11. Sinkronkan local dan bersihkan branch:
    ```bash
    git checkout main
    git pull origin main
    git branch -d feat/15-stock-adjustment
    ```
12. Tutup issue setelah PR merged dan acceptance criteria terpenuhi.

## Aturan

- Satu issue, satu branch, satu pull request.
- Jangan commit `.env`, kredensial, atau data rahasia.
- Sertakan bukti `php artisan test` pada deskripsi PR.
- Perubahan UI wajib diperiksa pada desktop dan mobile.
- Jika acceptance bergantung pada fitur yang belum ada, catat dependency tersebut di PR dan issue.
- Branch remote yang sudah merged wajib dihapus.
