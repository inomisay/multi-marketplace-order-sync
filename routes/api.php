<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OrderController;

// Get current user info (requires API token)
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Fetch all orders from Trendyol as JSON - public API
Route::get('/orders', [OrderController::class, 'index']);
