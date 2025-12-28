<?php

use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;
use Commission\ServiceProvider;

return [
    AppServiceProvider::class,
    HorizonServiceProvider::class,
    ServiceProvider::class,
    MerchantPortal\ServiceProvider::class,
    AffiliatePortal\ServiceProvider::class,
    Integration\ServiceProvider::class,
];
