<?php

namespace App\Providers;

use App\Providers\Contracts\NotificationProviderResolverInterface;
use App\Providers\NotificationProviderResolver;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(NotificationProviderResolverInterface::class, NotificationProviderResolver::class);
    }

    public function boot(): void
    {
        // Reserved for future bootstrapping.
    }
}
