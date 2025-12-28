<?php

use Illuminate\Support\Facades\Route;
use Integration\OrderIngestion\OrderController;
use Integration\RefundProcessing\RefundController;
use Integration\PromoCodeValidation\PromoCodeController;

Route::post('/orders', [OrderController::class, 'store']);
Route::post('/orders/{external_id}/refunds', [RefundController::class, 'refund']);
Route::get('/promo-codes/{code}', [PromoCodeController::class, 'show']);
