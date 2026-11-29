<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Models\User;
use App\Support\HomePath;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = auth()->user();

    return $user instanceof User
        ? redirect()->to(HomePath::for($user))
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');

    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->middleware('throttle:10,1')
        ->name('auth.google.redirect');

    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->middleware('throttle:10,1')
        ->name('auth.google.callback');
});

Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Katalog dapat dilihat semua pengguna yang sudah login.
Route::middleware('auth')->group(function () {
    Route::get('/katalog', fn () => view('catalog.index'))->name('catalog.index');
});

Route::middleware(['auth', 'role:pemesan'])->group(function () {
    Route::get('/pesanan-saya', fn () => view('shared.placeholder', [
        'title' => 'Pesanan Saya',
        'description' => 'Riwayat dan pelacakan status pesanan Anda.',
        'icon' => 'heroicon-o-clipboard-document-list',
        'heading' => 'Belum ada pesanan',
        'note' => 'Riwayat pesanan akan tersedia pada issue #34.',
    ]))->name('orders.index');
});

Route::middleware(['auth', 'role:kasir'])->prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/dashboard', fn () => view('kasir.dashboard'))->name('dashboard');

    Route::get('/menus', fn () => view('shared.placeholder', [
        'title' => 'Menu & Stok',
        'description' => 'Kelola data menu, harga, dan jumlah stok.',
        'icon' => 'heroicon-o-squares-2x2',
        'heading' => 'Modul menu belum aktif',
        'note' => 'Pengelolaan menu dan stok tersedia pada issue #14 dan #15.',
    ]))->name('menus.index');

    Route::get('/orders', fn () => view('shared.placeholder', [
        'title' => 'Antrean Pesanan',
        'description' => 'Pesanan masuk dan status pengerjaannya.',
        'icon' => 'heroicon-o-queue-list',
        'heading' => 'Antrean belum aktif',
        'note' => 'Antrean pesanan tersedia pada issue #28 dan #29.',
    ]))->name('orders.index');

    Route::get('/reports', fn () => view('shared.placeholder', [
        'title' => 'Laporan Penjualan',
        'description' => 'Rekap pendapatan dan menu terjual per periode.',
        'icon' => 'heroicon-o-chart-bar',
        'heading' => 'Laporan belum aktif',
        'note' => 'Laporan penjualan tersedia pada issue #39.',
    ]))->name('reports.index');
});

Route::middleware(['auth', 'role:dapur'])->prefix('dapur')->name('dapur.')->group(function () {
    Route::get('/queue', fn () => view('dapur.queue'))->name('queue');
});

if (app()->environment(['local', 'testing'])) {
    Route::get('/dev/403', fn () => abort(403));
}
