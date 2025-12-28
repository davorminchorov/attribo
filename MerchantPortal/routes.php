<?php

use Illuminate\Support\Facades\Route;
use MerchantPortal\ContractConfiguration\MerchantPortalAffiliateContractController;
use MerchantPortal\PromoCodeManagement\MerchantPortalPromoCodeController;

Route::apiResource('affiliate-contracts', MerchantPortalAffiliateContractController::class);
Route::apiResource('promo-codes', MerchantPortalPromoCodeController::class);
