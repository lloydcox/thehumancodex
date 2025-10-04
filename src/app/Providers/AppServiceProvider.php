<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

/**
 * The main service provider for the application.
 *
 * This provider is used to bootstrap application services and register
 * bindings into the service container.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * This method is called after all other service providers have been registered,
     * meaning you have access to all other services that have been registered by the framework.
     * Here, it sets the default string length for database migrations to ensure compatibility
     * with older versions of MySQL that use the utf8mb4 character set.
     *
     * @return void
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
    }

    /**
     * Register any application services.
     *
     * This method is used to bind any services into the container. It is called
     * before the `boot` method.
     *
     * @return void
     */
    public function register(): void
    {
        //
    }
}
