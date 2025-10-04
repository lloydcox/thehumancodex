<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Laravel\Passport\Passport;

/**
 * The application's authentication and authorization service provider.
 *
 * This provider is responsible for registering the application's model policies
 * and setting up the routes required for API authentication via Laravel Passport.
 */
class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * These mappings are used to link models to their corresponding authorization policies,
     * which control access to model resources.
     *
     * @var array
     */
    protected $policies = [
        'App\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * This method registers the application's policies and initializes
     * the Laravel Passport routes for issuing and revoking API tokens.
     *
     * @return void
     */
    public function boot(): void
    {
        $this->registerPolicies();

        Passport::routes();
    }
}
