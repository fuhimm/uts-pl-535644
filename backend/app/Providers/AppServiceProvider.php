<?php

namespace App\Providers;

use App\Services\PrometheusMetrics;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PrometheusMetrics::class, function (): PrometheusMetrics {
            return new PrometheusMetrics();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
