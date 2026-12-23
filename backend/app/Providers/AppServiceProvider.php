<?php

namespace App\Providers;

use App\Services\SiteSettingService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public const RELEASE_STAMP = '2026-12-23-easy-submenu-voucher-limit-v6';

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
        if ($this->app->runningUnitTests()) {
            return;
        }

        $stampFile = storage_path('framework/cache/dm_release_stamp.txt');
        if (@file_get_contents($stampFile) !== self::RELEASE_STAMP) {
            try {
                // Note: never delete the route cache here — RouteServiceProvider
                // requires it later in this same request. Route cache is rebuilt on deploy.
                Artisan::call('view:clear');
                Cache::forget(SiteSettingService::CACHE_KEY);
                if (function_exists('opcache_reset')) {
                    @opcache_reset();
                }
                $dir = dirname($stampFile);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }
                @file_put_contents($stampFile, self::RELEASE_STAMP);
            } catch (\Throwable) {
                // Ignore if filesystem or cache store is unavailable during boot
            }
        }
    }
}
