<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomepageController;
use App\Http\Controllers\MyProductController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::get('/homepage', [HomepageController::class, 'index']);
Route::get('/homepage/banner', [HomepageController::class, 'banner']);
Route::get('/homepage/best-sellers', [HomepageController::class, 'bestSellers']);
Route::get('/homepage/deals', [HomepageController::class, 'deals']);
Route::get('/homepage/genres', [HomepageController::class, 'genres']);

Route::get('/products', [ProductController::class, 'index']);
// Outside /products so that no product slug can collide with them.
Route::get('/filters', [ProductController::class, 'filters']);
Route::get('/suggestions', [ProductController::class, 'suggestions']);
// Anything that is not a slug is a 404 before it reaches the database.
Route::get('/products/{slug}', [ProductController::class, 'show'])->where('slug', '[a-z0-9-]+');
Route::get('/products/{slug}/similar', [ProductController::class, 'similar'])->where('slug', '[a-z0-9-]+');

Route::get('/offers', [OfferController::class, 'index']);

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

// Used from the email link, possibly signed out. The GET changes nothing, the POST checks the signature.
Route::post('/email/verify', [AuthController::class, 'verifyEmail'])->middleware('throttle:60,1');
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'openVerificationLink'])
    ->where('id', '[0-9]{1,18}')->middleware('throttle:60,1')->name('verification.verify');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:forgot-password');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:reset-password');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/email/resend', [AuthController::class, 'resendVerification'])->middleware('throttle:resend-verification');
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/user', [AuthController::class, 'updateName'])->middleware('throttle:60,1');
    Route::post('/user/top-up', [AuthController::class, 'topUp'])->middleware('throttle:top-up');
    Route::post('/user/password', [AuthController::class, 'changePassword'])->middleware('throttle:change-password');

    Route::get('/wishlist', [MyProductController::class, 'wishlist']);
    Route::get('/products/{slug}/me', [MyProductController::class, 'show'])->where('slug', '[a-z0-9-]+');
    Route::post('/products/{slug}/wishlist', [MyProductController::class, 'setWishlisted'])->where('slug', '[a-z0-9-]+')->middleware('throttle:60,1');
    Route::post('/products/{slug}/vote', [MyProductController::class, 'setVote'])->where('slug', '[a-z0-9-]+')->middleware('throttle:60,1');

    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:orders');
    // Longer numbers do not fit the id column.
    Route::get('/orders/{id}', [OrderController::class, 'show'])->where('id', '[0-9]{1,18}');
    Route::post('/orders/{id}/pay', [OrderController::class, 'pay'])->where('id', '[0-9]{1,18}')->middleware('throttle:orders');
    Route::post('/orders/{id}/cancel', [OrderController::class, 'cancel'])->where('id', '[0-9]{1,18}')->middleware('throttle:orders');
});
