<?php

namespace App\Providers;

use App\Models\NcrNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        view()->composer('layouts.navigation', function ($view) {
            $view->with('unreadNotificationCount', Auth::check()
                ? NcrNotification::where('user_id', Auth::id())->where('is_read', false)->count()
                : 0);
        });
    }
}
