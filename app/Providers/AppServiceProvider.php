<?php

namespace App\Providers;

use App\Models\Device;
use App\Models\PersonalAccessToken;
use App\Models\ProductVariant;
use App\Observers\DeviceObserver;
use App\Observers\ProductVariantObserver;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        Device::observe(DeviceObserver::class);
        ProductVariant::observe(ProductVariantObserver::class);
    }
}
