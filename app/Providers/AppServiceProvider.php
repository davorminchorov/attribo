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
        $this->app->bind(CommandBus::class, LaravelCommandBus::class);
        $this->app->bind(QueryBus::class, LaravelQueryBus::class);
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
