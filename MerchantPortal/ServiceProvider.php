<?php

namespace MerchantPortal;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;
use MerchantPortal\ContractConfiguration\AffiliateContract;
use MerchantPortal\ContractConfiguration\AffiliateContractPolicy;
use MerchantPortal\PromoCodeManagement\PromoCode;
use MerchantPortal\PromoCodeManagement\PromoCodePolicy;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerPolicies();
        $this->registerRoutes();
    }

    protected function registerPolicies(): void
    {
        Gate::policy(AffiliateContract::class, AffiliateContractPolicy::class);
        Gate::policy(PromoCode::class, PromoCodePolicy::class);
    }

    protected function registerRoutes(): void
    {
        Route::prefix('api/merchant')
            ->middleware(['api', 'auth:sanctum'])
            ->group(__DIR__.'/routes.php');
    }
}
