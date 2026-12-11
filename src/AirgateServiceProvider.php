<?php

namespace Koderia\Airgate;

use Illuminate\Support\ServiceProvider;

class AirgateServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/airgate.php', 'airgate');

        $this->app->singleton('airgate', function ($app): AirgateClient {
            return new AirgateClient($app['config']->get('airgate', []));
        });

        $this->app->alias('airgate', AirgateClient::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/airgate.php' => config_path('airgate.php'),
            ], 'airgate-config');
        }
    }
}
