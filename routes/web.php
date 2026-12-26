<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/** Halaman uji tanpa desain, memakai API yang sama. Tidak tersedia di production. */
Route::get('/uji', function () {
    abort_if(app()->isProduction(), 404);

    return view('uji');
});
