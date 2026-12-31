<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Menu;
use Illuminate\Support\Facades\View;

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
        // Only the navbar shows menus. Doing this for every view slowed down each page, the admin most of all.
        View::composer('partials.navbar', function ($view) {

            $site = request()->routeIs('site.page') ? View::shared('site') : null;

            $cacheKey = 'menus_for_site_' . ($site?->id ?? 'global');

            $menus = cache()->remember($cacheKey, 3600, function () use ($site) {

                // try site menus first
                if ($site) {
                    $siteMenus = Menu::where('site_id', $site->id)
                        ->active()
                        ->get();

                    if ($siteMenus->isNotEmpty()) {
                        return $siteMenus;
                    }
                }

                // fallback → global menus (site_id NULL)
                return Menu::whereNull('site_id')
                    ->active()
                    ->get();
            });

            $view->with('globalMenus', $menus->loadMissing('page:id,slug'));
        });
    }
}
