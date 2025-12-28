<?php

use Illuminate\Support\Facades\Route;
use Integration\OrderIngestion\IntegrationOrderController;
use Integration\RefundProcessing\IntegrationRefundController;
use Integration\PromoCodeValidation\IntegrationPromoCodeController;

Route::post('/orders', [IntegrationOrderController::class, 'store']);
Route::post('/orders/{external_id}/refunds', [IntegrationRefundController::class, 'refund']);
Route::get('/promo-codes/{code}', [IntegrationPromoCodeController::class, 'show']);
