<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use App\Mail\Transport\GoogleAppsScriptTransport;
use Illuminate\Support\Facades\Mail;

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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Mail::extend('gas', function (array $config = []) {
            return new GoogleAppsScriptTransport(
                (string) ($config['endpoint'] ?? ''),
                (string) ($config['token'] ?? '')
            );
        });
    }
}
