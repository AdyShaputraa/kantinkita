<?php

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home'))->name('home');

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
