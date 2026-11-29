## Ringkasan

<!-- Apa yang berubah dan mengapa. -->

## Issue

Closes #

## Jenis Perubahan

- [ ] Feature
- [ ] Bug fix
- [ ] Database / migration
- [ ] Test
- [ ] Dokumentasi
- [ ] Refactor / infra

## Cara Menguji

<!-- Langkah reproduksi atau perintah test. -->

```powershell
docker compose exec laravel.test php artisan test
```

## Checklist

- [ ] Scope sesuai issue (tidak ada fitur tambahan diam-diam)
- [ ] Test ditambahkan/diperbarui
- [ ] `pint --test` lulus
- [ ] `phpstan analyse` lulus
- [ ] `php artisan test` lulus di MySQL
- [ ] Tidak ada `.env`/kredensial di diff
- [ ] Screenshot disertakan untuk perubahan UI
- [ ] Dokumentasi diperbarui bila perlu

## Dampak Database

<!-- Isi bila ada migration: tabel/kolom/index, dan apakah perlu migrate:fresh. -->
