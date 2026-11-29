# Matriks Otorisasi

Role: `pemesan`, `kasir`, `dapur` (D-003). Pengelola menggunakan akun `kasir`.

Legenda: ✅ diizinkan · ❌ ditolak (403/redirect) · 🔒 diizinkan dengan syarat · — tidak relevan.

## 1. Akses Halaman / Route

| Route | Guest | pemesan | kasir | dapur | Syarat |
|---|---|---|---|---|---|
| `GET /login`, `POST /login` | ✅ | redirect | redirect | redirect | `guest` middleware |
| `GET /auth/google/redirect`, `GET /auth/google/callback` | ✅ | redirect | redirect | redirect | `guest` + throttle |
| `GET /register`, `POST /register` | ✅ | redirect | redirect | redirect | Q-02 |
| `POST /logout` | ❌ | ✅ | ✅ | ✅ | — |
| `GET /` (redirect role) | ❌ | ✅ | ✅ | ✅ | — |
| `GET /katalog` | ❌ | ✅ | ✅ | ✅ | D-017 |
| `POST /pesanan` | ❌ | ✅ | ❌ | ❌ | role `pemesan` |
| `GET /pesanan-saya` | ❌ | ✅ | ❌ | ❌ | Milik sendiri |
| `GET /pesanan/{kode}` | ❌ | 🔒 | ✅ | 🔒 | Pemesan: pemilik; Dapur: pesanan aktif |
| `GET /kasir/dashboard` | ❌ | ❌ | ✅ | ❌ | — |
| `GET/POST /kasir/menus`, `PUT /kasir/menus/{id}` | ❌ | ❌ | ✅ | ❌ | — |
| `PATCH /kasir/menus/{id}/stok` | ❌ | ❌ | ✅ | ❌ | — |
| `GET /kasir/orders` | ❌ | ❌ | ✅ | ❌ | — |
| `GET /kasir/orders/{kode}` | ❌ | ❌ | ✅ | ❌ | — |
| `GET /kasir/orders/walk-in/create`, `POST /kasir/orders/walk-in` | ❌ | ❌ | ✅ | ❌ | — |
| `POST /kasir/orders/{kode}/process` | ❌ | ❌ | ✅ | ❌ | Bayar `lunas` |
| `POST /kasir/payments/{order}/verify` | ❌ | ❌ | ✅ | ❌ | Status `menunggu` |
| `POST /kasir/orders/{kode}/cancel` | ❌ | ❌ | ✅ | ❌ | Status `menunggu_konfirmasi` |
| `POST /kasir/orders/{kode}/complete` | ❌ | ❌ | ✅ | ❌ | Status `siap_diambil` |
| `GET /kasir/reports` | ❌ | ❌ | ✅ | ❌ | Filter valid |
| `GET /dapur/queue` | ❌ | ❌ | ❌ | ✅ | — |
| `POST /dapur/orders/{kode}/ready` | ❌ | ❌ | ❌ | ✅ | Status `diproses` |

## 2. Aksi per Status Pesanan

| Aksi | Role | Dari status | Ke status | Prasyarat |
|---|---|---|---|---|
| Verifikasi bayar | kasir | `menunggu` (payment) | `lunas` | Pesanan tidak `dibatalkan` |
| Proses | kasir | `menunggu_konfirmasi` | `diproses` | Payment `lunas` |
| Siap diambil | dapur (utama), kasir | `diproses` | `siap_diambil` | — |
| Selesai | kasir | `siap_diambil` | `selesai` | — |
| Batalkan | kasir | `menunggu_konfirmasi` | `dibatalkan` | — (stok kembali) |

Dapur **tidak** boleh: memverifikasi pembayaran, memproses pesanan baru, menandai selesai, membatalkan, mengelola menu/stok, membuka laporan.

## 3. Aturan Kepemilikan Data

| Data | Aturan |
|---|---|
| Pesanan pemesan | `orders.user_id === auth()->id()`; pelanggaran → 403 |
| Pesanan walk-in | Tidak pernah tampil di `/pesanan-saya` |
| Detail pesanan dapur | Hanya status `diproses`/`siap_diambil` (antrean aktif) |
| Riwayat status | Terlihat oleh pemilik, kasir, dapur (terbatas) |
| Laporan | Agregat; tidak menampilkan data pribadi melebihi nama pemesan |

## 4. Implementasi Teknis

```php
// Route
Route::middleware(['auth', 'role:kasir'])->prefix('kasir')->name('kasir.')->group(...);

// Middleware EnsureRole
public function handle(Request $request, Closure $next, string ...$roles): Response
{
    abort_unless(in_array($request->user()?->role->value, $roles, true), 403);
    return $next($request);
}

// OrderPolicy
public function view(User $user, Order $order): bool
{
    return match ($user->role) {
        UserRole::Kasir  => true,
        UserRole::Pemesan => $order->user_id === $user->id,
        UserRole::Dapur  => $order->status === OrderStatus::Diproses,
    };
}
```

## 5. Uji Wajib

| Test | Ekspektasi |
|---|---|
| Pemesan GET `/kasir/dashboard` | 403 |
| Pemesan GET `/kasir/reports` | 403 |
| Dapur POST verifikasi bayar | 403 |
| Dapur POST `/kasir/menus` | 403 |
| Pemesan GET detail pesanan orang lain | 403/404 |
| Kasir GET `/pesanan-saya` | 403 (route khusus pemesan) |
| Guest GET `/katalog` | redirect login |
| Kasir semua route kasir | 200/302 sesuai aksi |
