<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(\App\Bus\CommandBus::class, \App\Bus\LaravelCommandBus::class);
        $this->app->bind(\App\Bus\QueryBus::class, \App\Bus\LaravelQueryBus::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
