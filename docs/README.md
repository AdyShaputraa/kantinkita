# Dokumentasi Proyek Kantin Kita

Sistem Informasi Pemesanan Makanan Kantin Kampus Berbasis Web (UTS Pemrograman Web TI.5B).

## Sumber Acuan

| Dokumen | Lokasi | Keterangan |
|---|---|---|
| Laporan UTS (PDF) | `docs/report/LAPORAN UTS.pdf` | 42 halaman, acuan visual resmi |
| Laporan UTS (Markdown) | `docs/report/LAPORAN UTS.md` | Versi teks dari laporan yang sama |
| Ketentuan UTS | `docs/report/TUGAS UJIAN TENGAH SEMESTER TI.5A.pdf` | Aturan pengembangan, GitHub, dan laporan |

Hasil ekstraksi teks PDF dibandingkan dengan versi Markdown: **isinya identik** (struktur bab, tabel, KF/KNF, use case, ERD, kamus data, wireframe, dan skenario uji). PDF tidak memuat diagram raster tambahan selain logo pada halaman sampul; diagram disajikan sebagai teks Mermaid di dalam PDF. Tidak ada informasi visual yang hilang.

## Peta Dokumen

| Folder | Isi |
|---|---|
| `docs/analysis/` | Analisis bisnis, kebutuhan fungsional/nonfungsional, business rules, use case, rekonsiliasi, traceability |
| `docs/architecture/` | Arsitektur sistem, desain database, matriks otorisasi, pemetaan halaman UI |
| `docs/project/` | Backlog issue, decision log, open questions |
| `docs/testing/` | Pendekatan pengujian khusus, termasuk uji konkurensi pesanan |

## Urutan Baca yang Disarankan

1. `analysis/business-analysis.md` — konteks dan proses bisnis.
2. `analysis/functional-requirements.md` dan `analysis/non-functional-requirements.md` — daftar kebutuhan.
3. `analysis/business-rules.md` — aturan bisnis beserta status eksplisit/turunan.
4. `analysis/requirements-reconciliation.md` — konflik dokumen dan keputusan.
5. `architecture/database-design.md` dan `architecture/authorization-matrix.md` — rancangan teknis.
6. `project/decision-log.md` dan `project/open-questions.md` — keputusan dan hal yang masih perlu konfirmasi.
7. `project/issue-backlog.md` — backlog yang dipetakan ke GitHub Issues.

## Status

- Analisis dan dokumentasi: selesai.
- Implementasi aplikasi: berjalan. Lihat README utama dan GitHub Issues untuk progres terbaru.
- GitHub Issues: dibuat dan diverifikasi pada milestone `Phase 0` s.d. `Phase 8`.
