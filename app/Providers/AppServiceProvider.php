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
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \App\Models\Application::observe(\App\Observers\ApplicationObserver::class);
        \App\Models\Bed::observe(\App\Observers\BedObserver::class);
    }
}
