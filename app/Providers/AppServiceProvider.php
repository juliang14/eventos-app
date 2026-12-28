<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // En el servidor todos los enlaces salen con https, también los que
        // se generan desde la cola (donde no hay petición de la cual deducirlo).
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
