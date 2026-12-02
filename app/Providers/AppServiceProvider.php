<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Cart;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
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
        // Only the owner (admin) changes payment details and shop info.
        Gate::define('manage-settings', fn (User $user) => $user->isAdmin());

        // Cart count for the shop header.
        View::composer('components.shop-layout', function ($view) {
            $view->with('cartCount', app(Cart::class)->count());
        });
    }
}
