<?php

use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\Dapur\OrderQueueController as DapurOrderQueueController;
use App\Http\Controllers\Kasir\CancellationController;
use App\Http\Controllers\Kasir\DashboardController;
use App\Http\Controllers\Kasir\MenuController;
use App\Http\Controllers\Kasir\OrderController as KasirOrderController;
use App\Http\Controllers\Kasir\OrderQueueController;
use App\Http\Controllers\Kasir\PaymentController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MidtransSnapController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderHistoryController;
use App\Models\User;
use App\Support\HomePath;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = auth()->user();

    return $user instanceof User
        ? redirect()->to(HomePath::for($user))
        : redirect()->route('login');
})->name('home');

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.store');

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

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', fn () => view('admin.dashboard'))->name('dashboard');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');
});

// Katalog dapat dilihat semua pengguna yang sudah login.
Route::middleware('auth')->group(function () {
    Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');

    Route::get('/pesanan/{order:kode_pesanan}', [OrderController::class, 'show'])->name('orders.show');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/pengaturan', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/pengaturan/kata-sandi', [SettingsController::class, 'update'])->name('settings.password');
});

Route::middleware(['auth', 'role:pemesan'])->group(function () {
    Route::post('/pesanan', [OrderController::class, 'store'])->name('orders.store');

    Route::get('/pesanan-saya', [OrderHistoryController::class, 'index'])->name('orders.index');

    Route::post('/pesanan/{order}/midtrans/snap', [MidtransSnapController::class, 'token'])
        ->middleware('throttle:10,1')
        ->name('orders.midtrans.snap');

    Route::get('/pesanan/{order}/midtrans/status', [MidtransSnapController::class, 'status'])
        ->middleware('throttle:60,1')
        ->name('orders.midtrans.status');

    Route::post('/pesanan/{order}/midtrans/sync', [MidtransSnapController::class, 'sync'])
        ->middleware('throttle:5,1')
        ->name('orders.midtrans.sync');
});

Route::middleware(['auth', 'role:kasir'])->prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
    Route::get('/menus/create', [MenuController::class, 'create'])->name('menus.create');
    Route::post('/menus', [MenuController::class, 'store'])->name('menus.store');
    Route::get('/menus/{menu}/edit', [MenuController::class, 'edit'])->name('menus.edit');
    Route::put('/menus/{menu}', [MenuController::class, 'update'])->name('menus.update');
    Route::patch('/menus/{menu}/status', [MenuController::class, 'updateStatus'])->name('menus.status');
    Route::patch('/menus/{menu}/stok', [MenuController::class, 'updateStock'])->name('menus.stock');

    Route::get('/orders/walk-in', [KasirOrderController::class, 'createWalkIn'])->name('orders.walk-in.create');
    Route::post('/orders/walk-in', [KasirOrderController::class, 'storeWalkIn'])->name('orders.walk-in.store');

    Route::post('/payments/{order}/verify', [PaymentController::class, 'verify'])->name('payments.verify');

    Route::get('/orders', [OrderQueueController::class, 'index'])->name('orders.index');
    Route::post('/orders/{order}/process', [OrderQueueController::class, 'process'])->name('orders.process');
    Route::post('/orders/{order}/ready', [OrderQueueController::class, 'ready'])->name('orders.ready');
    Route::post('/orders/{order}/complete', [OrderQueueController::class, 'complete'])->name('orders.complete');
    Route::post('/orders/{order}/cancel', [CancellationController::class, 'store'])->name('orders.cancel');

    Route::get('/reports', fn () => view('shared.placeholder', [
        'title' => __('Laporan Penjualan'),
        'description' => __('Rekap pendapatan dan menu terjual per periode.'),
        'icon' => 'heroicon-o-chart-bar',
        'heading' => __('Laporan belum aktif'),
        'note' => __('Laporan penjualan tersedia pada issue #39.'),
    ]))->name('reports.index');
});

Route::middleware(['auth', 'role:dapur'])->prefix('dapur')->name('dapur.')->group(function () {
    Route::get('/queue', [DapurOrderQueueController::class, 'index'])->name('queue');
    Route::post('/orders/{order}/ready', [DapurOrderQueueController::class, 'ready'])->name('orders.ready');
});

if (app()->environment(['local', 'testing'])) {
    Route::get('/dev/403', fn () => abort(403));
}
