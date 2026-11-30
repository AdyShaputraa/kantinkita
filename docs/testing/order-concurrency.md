# Uji Konkurensi Pesanan

Dokumen ini menjelaskan pendekatan test konkurensi untuk issue #26 dan NFR-008.

## Tujuan

Membuktikan bahwa dua pesanan paralel untuk stok terakhir tidak menghasilkan oversell atau stok negatif (BR-016, BR-023, BR-024, BR-025).

## Pendekatan

Feature test biasa berjalan di satu proses dan satu transaksi `RefreshDatabase`. Dua request tidak bisa benar-benar berjalan paralel di dalam satu proses karena query database bersifat blocking.

Karena itu test memakai dua proses PHP terpisah:

1. `OrderConcurrencyTest` menyiapkan satu pemesan dan satu menu dengan stok 1.
2. Dua worker dijalankan dengan `Illuminate\Support\Facades\Process`.
3. Setiap worker mem-bootstrap Laravel, membuka koneksi PDO sendiri, lalu menunggu sinyal mulai.
4. Setelah kedua worker siap, test menulis file sinyal. Kedua worker memanggil `OrderService::createOnline()` pada waktu yang hampir bersamaan.
5. Test menunggu kedua proses selesai, membaca hasil JSON masing-masing, lalu memeriksa database.

Worker tinggal di `tests/Fixtures/order-race-worker.php`. Kredensial database diteruskan eksplisit lewat environment proses agar worker tidak memakai database pengembangan.

## Isolasi Database

Test ini memakai `DatabaseMigrations`, bukan `RefreshDatabase`. Alasannya: `RefreshDatabase` membungkus test dalam transaksi yang belum commit, sehingga data setup tidak terlihat oleh koneksi PDO worker di proses lain.

`DatabaseMigrations` menjalankan `migrate:fresh` sebelum test dan `migrate:rollback` setelah test. Worker selalu ditunggu dan direktori sinyal dihapus di blok `finally`, sehingga tidak ada data atau file sisa.

## Menjalankan

```powershell
docker compose exec -u sail laravel.test php artisan test --filter=OrderConcurrencyTest
```

Test harus berjalan di MySQL, bukan SQLite, agar row lock InnoDB benar-benar diuji.

## Kriteria Lulus

- Tepat satu worker berhasil membuat pesanan.
- Worker kedua gagal dengan `ValidationException` berisi pesan stok.
- Stok akhir 0, bukan negatif.
- Hanya ada satu order, satu item, satu payment, dan satu status log.
- Harga satuan dan total pada order yang menang tetap 12000.

## Mutation Check Manual

Untuk memastikan test benar-benar menjaga validasi stok:

1. Hapus sementara blok validasi `if ($menu->stok < $item['jumlah'])` di `OrderService::persistOrder()`.
2. Jalankan test konkurensi. Test harus gagal karena kedua worker berhasil dan stok menjadi -1.
3. Kembalikan blok validasi dan jalankan test lagi. Test harus lulus.

Mutation check ini manual dan tidak dijalankan otomatis di CI.

## Batas Pengujian

Test membuktikan invariant untuk dua pesanan paralel pada stok terakhir. NFR-008 menyebut target 20 permintaan paralel; pola worker yang sama dapat diperluas menjadi 20 proses, tetapi jumlah itu belum dijalankan di CI agar durasi tetap wajar.
