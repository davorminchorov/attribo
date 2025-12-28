<?php

use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;
use Attribution\ServiceProvider as AttributionServiceProvider;
use Commission\ServiceProvider as CommissionServiceProvider;

return [
    AppServiceProvider::class,
    HorizonServiceProvider::class,
    AttributionServiceProvider::class,
    CommissionServiceProvider::class,
    MerchantPortal\ServiceProvider::class,
    AffiliatePortal\ServiceProvider::class,
    Integration\ServiceProvider::class,
];
