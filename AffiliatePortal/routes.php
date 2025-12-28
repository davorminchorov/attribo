<?php

use Illuminate\Support\Facades\Route;
use AffiliatePortal\Dashboard\AffiliatePortalDashboardController;
use AffiliatePortal\OrdersEarnings\AffiliatePortalOrdersEarningsController;
use AffiliatePortal\MyCodes\AffiliatePortalMyPromoCodesController;

Route::prefix('reports')->group(function () {
    Route::get('/summary', [AffiliatePortalDashboardController::class, 'summary']);
    Route::get('/earnings', [AffiliatePortalOrdersEarningsController::class, 'earnings']);
});

Route::get('/my-codes', [AffiliatePortalMyPromoCodesController::class, 'index']);
