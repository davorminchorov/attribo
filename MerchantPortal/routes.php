<?php

use Illuminate\Support\Facades\Route;
use MerchantPortal\ContractConfiguration\MerchantPortalAffiliateContractController;
use MerchantPortal\PromoCodeManagement\MerchantPortalPromoCodeController;
use MerchantPortal\UnattributedOrdersQueue\MerchantPortalUnattributedOrderController;
use MerchantPortal\NeedsReviewQueue\MerchantPortalNeedsReviewOrderController;
use MerchantPortal\Reporting\MerchantPortalReportingController;

Route::apiResource('affiliate-contracts', MerchantPortalAffiliateContractController::class);
Route::apiResource('promo-codes', MerchantPortalPromoCodeController::class);

Route::prefix('ops')->group(function () {
    Route::get('/unattributed-orders', [MerchantPortalUnattributedOrderController::class, 'index']);
    Route::post('/orders/{order}/resolve-attribution', [MerchantPortalUnattributedOrderController::class, 'resolve']);

    Route::get('/needs-review-orders', [MerchantPortalNeedsReviewOrderController::class, 'index']);
    Route::post('/orders/{order}/resolve-review', [MerchantPortalNeedsReviewOrderController::class, 'resolve']);
});

Route::prefix('reports/merchant')->group(function () {
    Route::get('/summary', [MerchantPortalReportingController::class, 'summary']);
    Route::get('/affiliates', [MerchantPortalReportingController::class, 'affiliateMetrics']);
    Route::get('/promo-codes', [MerchantPortalReportingController::class, 'promoCodeMetrics']);
    Route::get('/export-commissions', [MerchantPortalReportingController::class, 'exportCommissions']);
});
