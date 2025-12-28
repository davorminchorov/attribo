<?php

namespace AffiliatePortal;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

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
        // Policies will be registered here as we migrate affiliate slices
    }

    protected function registerRoutes(): void
    {
        Route::prefix('api/affiliate')
            ->middleware(['api', 'auth:sanctum'])
            ->group(__DIR__ . '/routes.php');
    }
}
