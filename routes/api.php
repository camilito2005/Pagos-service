<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PayPalController;


Route::post('/paypal/create-order', [PayPalController::class, 'createOrder']);
Route::post('/paypal/capture-order/{orderId}', [PayPalController::class, 'captureOrder']);
Route::get('/paypal/cancel', [PayPalController::class, 'cancel']);
