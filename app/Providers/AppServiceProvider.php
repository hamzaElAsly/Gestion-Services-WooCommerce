<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('clear-product-catalog', static function (User $user): bool {
            return in_array(
                mb_strtolower(trim((string) $user->email)),
                config('catalog.clear_admin_emails', []),
                true,
            );
        });
    }
}
