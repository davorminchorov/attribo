<?php

use Illuminate\Support\Facades\Route;
use MerchantPortal\ContractConfiguration\AffiliateContractController;
use MerchantPortal\PromoCodeManagement\PromoCodeController;
use MerchantPortal\UnattributedOrdersQueue\UnattributedOrderController;
use MerchantPortal\NeedsReviewQueue\NeedsReviewOrderController;
use MerchantPortal\Reporting\ReportingController;

Route::apiResource('affiliate-contracts', AffiliateContractController::class);
Route::apiResource('promo-codes', PromoCodeController::class);

Route::prefix('ops')->group(function () {
    Route::get('/unattributed-orders', [UnattributedOrderController::class, 'index']);
    Route::post('/orders/{order}/resolve-attribution', [UnattributedOrderController::class, 'resolve']);

    Route::get('/needs-review-orders', [NeedsReviewOrderController::class, 'index']);
    Route::post('/orders/{order}/resolve-review', [NeedsReviewOrderController::class, 'resolve']);
});

Route::prefix('reports/merchant')->group(function () {
    Route::get('/summary', [ReportingController::class, 'summary']);
    Route::get('/affiliates', [ReportingController::class, 'affiliateMetrics']);
    Route::get('/promo-codes', [ReportingController::class, 'promoCodeMetrics']);
    Route::get('/export-commissions', [ReportingController::class, 'exportCommissions']);
});
