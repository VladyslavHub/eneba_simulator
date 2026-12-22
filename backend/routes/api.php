<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/filters', [ProductController::class, 'filters']);
Route::get('/products/suggestions', [ProductController::class, 'suggestions']);
// Anything that is not a slug is a 404 before it reaches the database.
Route::get('/products/{slug}', [ProductController::class, 'show'])->where('slug', '[a-z0-9-]+');

Route::get('/user', fn (Request $request) => $request->user())->middleware('auth:sanctum');
