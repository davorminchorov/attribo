<?php

namespace Commission;

use Attribution\Events\OrderAttributed;
use Commission\Listeners\AdjustCommissionOnRefund;
use Commission\Listeners\RecordCommissionOnAttribution;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;
use Integration\Events\OrderRefunded;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        // Commission Repositories
        $this->app->bind(
            OrderRepositoryInterface::class,
            EloquentOrderRepository::class
        );
        $this->app->bind(
            CommissionEntryRepositoryInterface::class,
            EloquentCommissionEntryRepository::class
        );
        $this->app->bind(
            AffiliateContractRepositoryInterface::class,
            EloquentAffiliateContractRepository::class
        );
    }

    public function boot(): void
    {
        // Register domain event listeners
        Event::listen(OrderAttributed::class, RecordCommissionOnAttribution::class);
        Event::listen(OrderRefunded::class, AdjustCommissionOnRefund::class);
    }
}
