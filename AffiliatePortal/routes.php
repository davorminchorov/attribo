<?php

use AffiliatePortal\Dashboard\DashboardController;
use AffiliatePortal\MyCodes\MyPromoCodesController;
use AffiliatePortal\OrdersEarnings\OrdersEarningsController;
use Illuminate\Support\Facades\Route;

Route::prefix('reports/affiliate')->group(function (): void {
    Route::get('/summary', [DashboardController::class, 'summary']);
    Route::get('/earnings', [OrdersEarningsController::class, 'earnings']);
});

Route::prefix('affiliate')->group(function (): void {
    Route::get('/my-codes', [MyPromoCodesController::class, 'index']);
});
