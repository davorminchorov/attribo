<?php

use App\Http\Controllers\AffiliateContractController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::apiResource('affiliate-contracts', AffiliateContractController::class);
