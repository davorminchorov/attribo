<?php

use App\Http\Controllers\AffiliateContractController;
use App\Http\Controllers\PromoCodeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('affiliate-contracts', AffiliateContractController::class);
    Route::apiResource('promo-codes', PromoCodeController::class);
});
