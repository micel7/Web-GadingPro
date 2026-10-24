<?php

namespace App\Providers;

use App\Models\PropertyView;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        View::composer(['components.filter', 'components.search-bar'], function ($view) {
            $options = Cache::remember('filter-districts-20261021', 86400, function () {
                $rows = json_decode(file_get_contents(resource_path('data/indonesia-locations.json')), true, 512, JSON_THROW_ON_ERROR);
                $options = [];
                foreach ($rows as $row) {
                    if ($row['area'] !== '') {
                        $options[$row['area']] = $row['area'];
                    }
                }
                asort($options, SORT_NATURAL | SORT_FLAG_CASE);

                return $options;
            });
            $view->with('locationOptions', $options);
        });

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
