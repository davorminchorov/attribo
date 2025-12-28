<?php

namespace MerchantPortal;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use MerchantPortal\ContractConfiguration\MerchantPortalAffiliateContract;
use MerchantPortal\ContractConfiguration\MerchantPortalAffiliateContractPolicy;
use MerchantPortal\PromoCodeManagement\MerchantPortalPromoCode;
use MerchantPortal\PromoCodeManagement\MerchantPortalPromoCodePolicy;

class MerchantPortalServiceProvider extends ServiceProvider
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
        Gate::policy(MerchantPortalAffiliateContract::class, MerchantPortalAffiliateContractPolicy::class);
        Gate::policy(MerchantPortalPromoCode::class, MerchantPortalPromoCodePolicy::class);
    }

    protected function registerRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['api', 'auth:sanctum'])
            ->group(__DIR__ . '/routes.php');
    }
}
