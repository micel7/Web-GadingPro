<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        View::composer('*', function ($view) {
            if (
                auth()->check() &&
                in_array(auth()->user()->role, ['customer', 'external_agent'], true)
            ) {
                $request = request();
                if (! $request->attributes->has('favoriteIds')) {
                    $request->attributes->set(
                        'favoriteIds',
                        auth()->user()->favorites()->pluck('properties.id')->all(),
                    );
                }
                $view->with('favoriteIds', $request->attributes->get('favoriteIds'));
            }
        });
    }
}
