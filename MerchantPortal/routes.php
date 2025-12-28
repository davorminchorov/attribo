<?php

use Illuminate\Support\Facades\Route;
use MerchantPortal\ContractConfiguration\AffiliateContractController;
use MerchantPortal\NeedsReviewQueue\NeedsReviewOrderController;
use MerchantPortal\PromoCodeManagement\PromoCodeController;
use MerchantPortal\Reporting\ReportingController;
use MerchantPortal\UnattributedOrdersQueue\UnattributedOrderController;

Route::apiResource('affiliate-contracts', AffiliateContractController::class);
Route::apiResource('promo-codes', PromoCodeController::class);

Route::prefix('ops')->group(function (): void {
    Route::get('/unattributed-orders', [UnattributedOrderController::class, 'index']);
    Route::post('/orders/{order}/resolve-attribution', [UnattributedOrderController::class, 'resolve']);

    Route::get('/needs-review-orders', [NeedsReviewOrderController::class, 'index']);
    Route::post('/orders/{order}/resolve-review', [NeedsReviewOrderController::class, 'resolve']);
});

Route::prefix('reports/merchant')->group(function (): void {
    Route::get('/summary', [ReportingController::class, 'summary']);
    Route::get('/affiliates', [ReportingController::class, 'affiliateMetrics']);
    Route::get('/promo-codes', [ReportingController::class, 'promoCodeMetrics']);
    Route::get('/export-commissions', [ReportingController::class, 'exportCommissions']);
});
