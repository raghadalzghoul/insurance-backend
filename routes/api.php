<?php

use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PolicyController;
use App\Http\Controllers\Api\PriceController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/prices', [PriceController::class, 'index']);
    Route::get('/addresses/{shortAddress}', [AddressController::class, 'show'])
        ->where('shortAddress', '[A-Za-z]{4}[0-9]{4}');
    Route::post('/policies', [PolicyController::class, 'store']);
});
