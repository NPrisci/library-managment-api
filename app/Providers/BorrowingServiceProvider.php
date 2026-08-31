<?php

namespace App\Providers;

use App\Services\BorrowingService;
use Illuminate\Support\ServiceProvider;

class BorrowingServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton('borrowing', function ($app) {
            return new BorrowingService();
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
