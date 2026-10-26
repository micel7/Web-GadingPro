<?php

namespace App\Providers;

use App\Models\PropertyView;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        View::composer(['components.dashboard-sidebar', 'components.workspace-shortcuts'], function ($view) {
            $unread = auth()->user()?->role === 'agent'
                ? PropertyView::forAgent(auth()->id())->whereNull('agent_read_at')->count()
                : 0;
            $view->with('unreadLeads', $unread);
        });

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
