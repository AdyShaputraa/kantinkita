<?php

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home'))->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1');
});

Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    // Halaman sementara sampai modul terkait selesai (#21, #38, #30).
    Route::get('/katalog', fn () => view('catalog.index'))->name('catalog.index');
    Route::get('/kasir/dashboard', fn () => view('kasir.dashboard'))->name('kasir.dashboard');
    Route::get('/dapur/queue', fn () => view('dapur.queue'))->name('dapur.queue');
});

if (app()->environment(['local', 'testing'])) {
    Route::get('/styleguide', function () {
        $paginator = new LengthAwarePaginator(
            range(1, 10),
            45,
            10,
            2,
            ['path' => url('/styleguide')]
        );

        return view('styleguide', ['paginator' => $paginator]);
    })->name('styleguide');

    Route::get('/dev/403', fn () => abort(403));
}
