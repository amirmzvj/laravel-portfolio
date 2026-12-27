<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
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
        // Persian RTL pagination everywhere (the default Tailwind view is
        // unstyled here because Tailwind is not loaded).
        Paginator::defaultView('vendor.pagination.nova');
        Paginator::defaultSimpleView('vendor.pagination.nova');
    }
}
