<?php

namespace App\Providers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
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
        if ($this->app->routesAreCached() && !Route::has('admin.appearance.storefront')) {
            try {
                @unlink($this->app->getCachedRoutesPath());
                Artisan::call('view:clear');
            } catch (\Throwable) {
                // Ignore if filesystem is read-only during boot
            }
        }
    }
}
