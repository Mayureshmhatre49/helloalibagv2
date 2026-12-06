<?php

namespace App\Providers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use App\Models\Listing;
use App\Models\Category;
use App\Observers\ListingObserver;
use App\Observers\CategoryObserver;
use App\Services\MapApiService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Singleton so the map_api_settings row is fetched once per request,
        // no matter how many places (controllers, nav partials) check it.
        $this->app->singleton(MapApiService::class);

        $this->app->bind(\App\Contracts\ListingWriter::class, \App\Services\Ai\ClaudeListingWriter::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Listing::observe(ListingObserver::class);
        Category::observe(CategoryObserver::class);

        // Force canonical apex URL & HTTPS in production
        if ($this->app->environment('production')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
            \Illuminate\Support\Facades\URL::forceRootUrl(config('app.url'));
        }

        // The shared layout renders the active categories twice (header nav and
        // footer). Resolving them here means one cached lookup per request
        // instead of two DB queries on every single page view. Invalidated by
        // CategoryObserver, so the long TTL never serves stale categories.
        // Categories with no approved listings are left out of the menus, so
        // visitors never land on an empty "No listings found" page from the nav.
        View::composer('layouts.app', function ($view) {
            $view->with('navCategories', Cache::remember(
                Category::NAV_CACHE_KEY,
                now()->addDay(),
                fn () => Category::where('is_active', true)
                    ->withCount(['listings' => fn ($q) => $q->where('status', 'approved')])
                    ->orderBy('sort_order')->get()
                    ->filter(fn ($c) => $c->listings_count > 0)->values()
            ));
            $view->with('hasGuides', Cache::remember('nav.has_guides', now()->addMinutes(10),
                fn () => \App\Models\Guide::published()->exists()));
            // Buy & Sell stays out of the menus until someone has an item up.
            $view->with('hasMarketplace', Cache::remember('nav.has_marketplace', now()->addMinutes(10),
                fn () => \App\Models\Classified::active()->exists()));
            $view->with('mapEnabled', app(MapApiService::class)->isEnabled());
        });
    }
}
