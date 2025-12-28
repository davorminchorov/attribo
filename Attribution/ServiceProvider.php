<?php

namespace Attribution;

use Attribution\Events\OrderAttributed;
use Attribution\Listeners\AttributeOrderOnIngestion;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;
use Integration\Events\OrderIngested;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        // Attribution Repositories
        $this->app->bind(
            PromoCodeRepositoryInterface::class,
            EloquentPromoCodeRepository::class
        );
        $this->app->bind(
            OrderAttributionRepositoryInterface::class,
            EloquentOrderAttributionRepository::class
        );
    }

    public function boot(): void
    {
        // Register domain event listeners
        Event::listen(OrderIngested::class, AttributeOrderOnIngestion::class);
    }
}
