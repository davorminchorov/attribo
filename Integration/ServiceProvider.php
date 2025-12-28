<?php

namespace Integration;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        // Integration Repositories
        $this->app->bind(
            OrderRepositoryInterface::class,
            EloquentOrderRepository::class
        );
    }

    public function boot(): void
    {
        $this->registerPolicies();
        $this->registerRoutes();
    }

    protected function registerPolicies(): void
    {
        // Policies will be registered here as we migrate integration slices
    }

    protected function registerRoutes(): void
    {
        Route::prefix('api/integrations')
            ->middleware(['api', 'auth.workspace'])
            ->group(__DIR__.'/routes.php');
    }
}
