<?php

namespace App\Providers;

use App\Models\Property;
use App\Services\PublicCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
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
        Model::preventLazyLoading(! $this->app->isProduction());

        $forgetCities = function (): void {
            Cache::forget(PublicCatalog::CITIES_CACHE);
        };

        Property::saved($forgetCities);
        Property::deleted($forgetCities);
        Property::restored($forgetCities);
    }
}
