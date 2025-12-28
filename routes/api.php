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

    Route::prefix('ops')->group(function () {
        Route::get('/unattributed-orders', [\App\Http\Controllers\Ops\UnattributedOrderController::class, 'index']);
        Route::post('/orders/{order}/resolve-attribution', [\App\Http\Controllers\Ops\UnattributedOrderController::class, 'resolve']);

        Route::get('/needs-review-orders', [\App\Http\Controllers\Ops\NeedsReviewOrderController::class, 'index']);
        Route::post('/orders/{order}/resolve-review', [\App\Http\Controllers\Ops\NeedsReviewOrderController::class, 'resolve']);
    });
});

Route::prefix('integrations')->middleware('auth.workspace')->group(function () {
    Route::post('/orders', [\App\Http\Controllers\Integrations\OrderController::class, 'store']);
    Route::post('/orders/{external_id}/refunds', [\App\Http\Controllers\Integrations\OrderController::class, 'refund']);
    Route::get('/promo-codes/{code}', [\App\Http\Controllers\Integrations\PromoCodeController::class, 'show']);
});
