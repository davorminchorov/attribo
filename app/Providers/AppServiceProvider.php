<?php

namespace App\Providers;

use App\Bus\CommandBus;
use App\Bus\LaravelCommandBus;
use App\Bus\LaravelQueryBus;
use App\Bus\QueryBus;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
