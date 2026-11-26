<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Halaman uji tampilan (token dan komponen). Hanya di lingkungan lokal.
if (app()->isLocal()) {
    Route::view('/_ui', 'dev.ui')->name('dev.ui');
}
