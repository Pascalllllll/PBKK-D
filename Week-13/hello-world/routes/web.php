<?php

use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

// Halaman utama: langsung mengembalikan view hello.blade.php
Route::get('/', function () {
    return view('hello');
});

// Closure yang langsung mengembalikan teks, tanpa controller dan tanpa view
Route::get('/halo', function () {
    return 'Halo, bro';
});

// Dipetakan ke method di SiteController, yang memanggil view site/halo_juga
Route::get('/halo-juga', [SiteController::class, 'haloJuga']);

// Route berparameter: {nama} dikirim ke method haloNama($nama)
Route::get('/halo/{nama}', [SiteController::class, 'haloNama']);
