<?php

namespace App\Providers;

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;

/**
 * Configures the event broadcasting services for the application.
 *
 * This provider is the central place for registering all of the event broadcasting
 * channel authorization callbacks for the application.
 */
class BroadcastServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * This method registers the routes needed for broadcasting and includes the
     * channel authorization routes defined in `routes/channels.php`.
     *
     * @return void
     */
    public function boot(): void
    {
        Broadcast::routes();

        require base_path('routes/channels.php');
    }
}
