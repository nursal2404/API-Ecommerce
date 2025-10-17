<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\WebhookController;

Route::post('register', [AuthController::class,'register']);
Route::post('login', [AuthController::class,'login']);

// Public product
Route::get('products', [ProductController::class,'index']);
Route::get('products/{id}', [ProductController::class,'show']);

// Protected by access key and sanctum token
Route::middleware(['verify.access','auth:sanctum'])->group(function(){
    Route::get('/cart', [OrderController::class, 'index']);
    Route::post('/cart', [OrderController::class, 'store']);
    Route::delete('/cart/{id}', [OrderController::class, 'destroy']);
    Route::post('checkout', [CheckoutController::class,'checkout']);
    Route::post('payments/{order}', [CheckoutController::class,'pay']); // optional
});

// Webhook should be accessible publicly but verify signature
Route::post('payments/webhook/midtrans', [WebhookController::class,'handleMidtrans']);