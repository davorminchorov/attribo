<?php

namespace App\Providers;

use App\Bus\CommandBus;
use App\Bus\LaravelCommandBus;
use App\Bus\LaravelQueryBus;
use App\Bus\QueryBus;
use Attribution\Events\OrderAttributed;
use Attribution\Listeners\AttributeOrderOnIngestion;
use Commission\Listeners\AdjustCommissionOnRefund;
use Commission\Listeners\RecordCommissionOnAttribution;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Integration\Events\OrderIngested;
use Integration\Events\OrderRefunded;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // CQRS Infrastructure
        $this->app->bind(CommandBus::class, LaravelCommandBus::class);
        $this->app->bind(QueryBus::class, LaravelQueryBus::class);

        // Database Infrastructure
        $this->app->bind(
            \App\Database\TransactionManagerInterface::class,
            \App\Database\LaravelTransactionManager::class
        );

        // Event Infrastructure
        $this->app->bind(
            \App\Bus\EventDispatcherInterface::class,
            \App\Bus\LaravelEventDispatcher::class
        );

        // Time Infrastructure
        $this->app->singleton(
            \App\Time\ClockInterface::class,
            \App\Time\SystemClock::class
        );

        // Attribution Repositories
        $this->app->bind(
            \Attribution\PromoCodeRepositoryInterface::class,
            \Attribution\EloquentPromoCodeRepository::class
        );
        $this->app->bind(
            \Attribution\OrderAttributionRepositoryInterface::class,
            \Attribution\EloquentOrderAttributionRepository::class
        );

        // Commission Repositories
        $this->app->bind(
            \Commission\OrderRepositoryInterface::class,
            \Commission\EloquentOrderRepository::class
        );
        $this->app->bind(
            \Commission\CommissionEntryRepositoryInterface::class,
            \Commission\EloquentCommissionEntryRepository::class
        );
        $this->app->bind(
            \Commission\AffiliateContractRepositoryInterface::class,
            \Commission\EloquentAffiliateContractRepository::class
        );

        // Integration Repositories
        $this->app->bind(
            \Integration\OrderRepositoryInterface::class,
            \Integration\EloquentOrderRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register domain event listeners
        Event::listen(OrderIngested::class, AttributeOrderOnIngestion::class);
        Event::listen(OrderAttributed::class, RecordCommissionOnAttribution::class);
        Event::listen(OrderRefunded::class, AdjustCommissionOnRefund::class);
    }
}
