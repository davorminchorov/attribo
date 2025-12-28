<?php

use Illuminate\Support\Facades\Route;
use MerchantPortal\ContractConfiguration\DestroyAffiliateContractController;
use MerchantPortal\ContractConfiguration\IndexAffiliateContractController;
use MerchantPortal\ContractConfiguration\ShowAffiliateContractController;
use MerchantPortal\ContractConfiguration\StoreAffiliateContractController;
use MerchantPortal\ContractConfiguration\UpdateAffiliateContractController;
use MerchantPortal\NeedsReviewQueue\IndexNeedsReviewOrderController;
use MerchantPortal\NeedsReviewQueue\ResolveNeedsReviewOrderController;
use MerchantPortal\PromoCodeManagement\DestroyPromoCodeController;
use MerchantPortal\PromoCodeManagement\IndexPromoCodeController;
use MerchantPortal\PromoCodeManagement\ShowPromoCodeController;
use MerchantPortal\PromoCodeManagement\StorePromoCodeController;
use MerchantPortal\PromoCodeManagement\UpdatePromoCodeController;
use MerchantPortal\Reporting\ExportCommissionsController;
use MerchantPortal\Reporting\GetAffiliateMetricsController;
use MerchantPortal\Reporting\GetPromoCodeMetricsController;
use MerchantPortal\Reporting\GetWorkspaceSummaryController;
use MerchantPortal\UnattributedOrdersQueue\IndexUnattributedOrderController;
use MerchantPortal\UnattributedOrdersQueue\ResolveUnattributedOrderController;

Route::prefix('affiliate-contracts')->group(function (): void {
    Route::get('/', IndexAffiliateContractController::class)->name('affiliate-contracts.index');
    Route::post('/', StoreAffiliateContractController::class)->name('affiliate-contracts.store');
    Route::get('/{affiliateContract}', ShowAffiliateContractController::class)->name('affiliate-contracts.show');
    Route::put('/{affiliateContract}', UpdateAffiliateContractController::class)->name('affiliate-contracts.update');
    Route::patch('/{affiliateContract}', UpdateAffiliateContractController::class);
    Route::delete('/{affiliateContract}', DestroyAffiliateContractController::class)->name('affiliate-contracts.destroy');
});

Route::prefix('promo-codes')->group(function (): void {
    Route::get('/', IndexPromoCodeController::class)->name('promo-codes.index');
    Route::post('/', StorePromoCodeController::class)->name('promo-codes.store');
    Route::get('/{promoCode}', ShowPromoCodeController::class)->name('promo-codes.show');
    Route::put('/{promoCode}', UpdatePromoCodeController::class)->name('promo-codes.update');
    Route::patch('/{promoCode}', UpdatePromoCodeController::class);
    Route::delete('/{promoCode}', DestroyPromoCodeController::class)->name('promo-codes.destroy');
});

Route::prefix('ops')->group(function (): void {
    Route::get('/unattributed-orders', IndexUnattributedOrderController::class);
    Route::post('/orders/{order}/resolve-attribution', ResolveUnattributedOrderController::class);

    Route::get('/needs-review-orders', IndexNeedsReviewOrderController::class);
    Route::post('/orders/{order}/resolve-review', ResolveNeedsReviewOrderController::class);
});

Route::prefix('reports')->group(function (): void {
    Route::get('/summary', GetWorkspaceSummaryController::class);
    Route::get('/affiliates', GetAffiliateMetricsController::class);
    Route::get('/promo-codes', GetPromoCodeMetricsController::class);
    Route::get('/export-commissions', ExportCommissionsController::class);
});
