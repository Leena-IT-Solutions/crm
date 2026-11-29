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
        // Automatically enforce HTTPS URLs on public SSL / reverse-proxy servers while keeping HTTP on localhost
        if (! $this->app->runningInConsole() && (request()->isSecure() || request()->header('X-Forwarded-Proto') === 'https')) {
            URL::forceScheme('https');
        }
    }
}
