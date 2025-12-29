<?php

use AffiliatePortal\Dashboard\DashboardController;
use AffiliatePortal\MyCodes\MyPromoCodesController;
use AffiliatePortal\OrdersEarnings\OrdersEarningsController;
use Illuminate\Support\Facades\Route;

Route::prefix('reports')->group(function (): void {
    Route::get('/summary', DashboardController::class);
    Route::get('/earnings', OrdersEarningsController::class);
});

Route::get('/my-codes', MyPromoCodesController::class);
