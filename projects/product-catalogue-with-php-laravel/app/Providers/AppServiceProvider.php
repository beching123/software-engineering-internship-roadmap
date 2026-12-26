<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Use our own pagination design (resources/views/vendor/pagination/store.blade.php).
        Paginator::defaultView('vendor.pagination.store');
        Paginator::defaultSimpleView('vendor.pagination.store');
    }
}
