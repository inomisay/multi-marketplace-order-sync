<?php

use Illuminate\Support\Facades\Route;

// Home page
Route::get('/', function () {
    return view('welcome');
});

// Switch language between Turkish and English
Route::get('/language/{lang}', function ($lang) {
    if (in_array($lang, ['en', 'tr'])) {
        session(['locale' => $lang]);
    }
    return back();
});

// Orders dashboard
Route::get('/orders', [\App\Http\Controllers\OrderController::class, 'index']);
Route::get('/orders/{id}', [\App\Http\Controllers\OrderController::class, 'show'])->name('orders.show');

// Dashboard alias
Route::get('/dashboard', [\App\Http\Controllers\OrderController::class, 'index']);
