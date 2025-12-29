<?php

use Illuminate\Support\Facades\Route;
use Integration\OrderIngestion\OrderController;
use Integration\PromoCodeValidation\PromoCodeController;
use Integration\RefundProcessing\RefundController;

Route::post('/orders', OrderController::class);
Route::post('/orders/{external_id}/refunds', RefundController::class);
Route::get('/promo-codes/{code}', PromoCodeController::class);
