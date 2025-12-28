<?php

use Illuminate\Support\Facades\Route;
use AffiliatePortal\Dashboard\DashboardController;
use AffiliatePortal\OrdersEarnings\OrdersEarningsController;
use AffiliatePortal\MyCodes\MyPromoCodesController;

Route::prefix('reports')->group(function () {
    Route::get('/summary', [DashboardController::class, 'summary']);
    Route::get('/earnings', [OrdersEarningsController::class, 'earnings']);
});

Route::get('/my-codes', [MyPromoCodesController::class, 'index']);
