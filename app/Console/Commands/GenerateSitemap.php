<?php

namespace App\Console\Commands;

use App\Models\Area;
use App\Models\Category;
use App\Models\Guide;
use App\Models\Listing;
use App\Services\LandingPageService;
use App\Services\MapApiService;
use Illuminate\Console\Command;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';
    protected $description = 'Generate the sitemap.xml for the application';

    public function handle(): int
    {
        $this->info('Generating sitemap...');

        $sitemap = Sitemap::create();

        // Homepage
        $sitemap->add(Url::create('/')
            ->setPriority(1.0)
            ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY));

        // Every rule below mirrors the page's own robots decision: a page that
        // renders `noindex` while it has nothing to show (empty category, area,
        // landing page or guides index) is left out of the sitemap, so Google
        // never gets "please crawl this" and "don't index this" for one URL.

        // Evergreen utility pages
        $evergreenPages = ['weather.index', 'page.how-to-reach', 'page.ferry-schedule', 'page.beaches', 'page.local-markets', 'page.emergency'];
        if (Guide::published()->exists()) {
            $evergreenPages[] = 'guides.index';
        }
        if (app(MapApiService::class)->isEnabled()) {
            $evergreenPages[] = 'map.index';
        }
        foreach ($evergreenPages as $name) {
            $sitemap->add(Url::create(route($name))
                ->setPriority(0.7)
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY));
        }

        // About, contact, plans, legal pages and the blog index. Blog posts,
        // categories and tags are in sitemap-blog.xml.
        foreach (['blog.index', 'page.about', 'page.contact', 'subscription.plans', 'page.privacy', 'page.terms'] as $name) {
            $sitemap->add(Url::create(route($name))
                ->setPriority($name === 'blog.index' ? 0.7 : 0.4)
                ->setChangeFrequency($name === 'blog.index' ? Url::CHANGE_FREQUENCY_WEEKLY : Url::CHANGE_FREQUENCY_MONTHLY));
        }

        // Categories (only those with at least one approved listing)
        Category::where('is_active', true)
            ->whereHas('listings', fn ($q) => $q->approved())
            ->get()->each(function ($category) use ($sitemap) {
            $sitemap->add(Url::create(route('category.show', $category))
                ->setPriority(0.8)
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                ->setLastModificationDate($category->updated_at));
        });

        // Areas (only those with at least one approved listing)
        Area::where('is_active', true)
            ->whereHas('listings', fn ($q) => $q->approved())
            ->get()->each(function ($area) use ($sitemap) {
            $sitemap->add(Url::create(route('area.show', $area))
                ->setPriority(0.7)
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                ->setLastModificationDate($area->updated_at));
        });

        // Editorial Guides
        Guide::published()->get()->each(function ($guide) use ($sitemap) {
            $sitemap->add(Url::create(route('guides.show', $guide))
                ->setPriority(0.9)
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY)
                ->setLastModificationDate($guide->updated_at));
        });

        // Approved Listings
        Listing::approved()->with('category')->get()->each(function ($listing) use ($sitemap) {
            $sitemap->add(Url::create(route('listing.show', [$listing->category->slug, $listing->slug]))
                ->setPriority(0.7)
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                ->setLastModificationDate($listing->updated_at));
        });

        // Programmatic landing pages — every category × area combination that has
        // at least one approved listing. Plus Alibaug-wide + price-bucket variants.
        $this->addLandingPages($sitemap);

        $sitemap->writeToFile(public_path('sitemap.xml'));

        $this->info('Sitemap generated at public/sitemap.xml');

        return self::SUCCESS;
    }

    private function addLandingPages(Sitemap $sitemap): void
    {
        $categories = Category::where('is_active', true)->get();
        $areas = Area::where('is_active', true)->get();
        $landing = app(LandingPageService::class);

        // Uses the landing page's own resolver + listing query, so the sitemap
        // includes exactly the landing pages that render as indexable (at least
        // LandingController::MIN_INDEXABLE_LISTINGS approved listings).
        $addIfIndexable = function (string $slug, float $priority) use ($sitemap, $landing) {
            $ctx = $landing->resolve($slug);
            if (! $ctx || $landing->listings($ctx, 1)->total() < \App\Http\Controllers\LandingController::MIN_INDEXABLE_LISTINGS) {
                return;
            }
            // Leave out pages that name another address as canonical
            // ("/eat-in-alibaug" points at the "/eat" category page).
            if (\App\Http\Controllers\LandingController::canonicalFor($ctx) !== url('/' . $slug)) {
                return;
            }
            $sitemap->add(Url::create(url('/' . $slug))
                ->setPriority($priority)
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY));
        };

        foreach ($categories as $cat) {
            // Alibaug-wide
            $addIfIndexable($cat->slug . '-in-alibaug', 0.7);

            foreach ($areas as $area) {
                $addIfIndexable($cat->slug . '-in-' . $area->slug, 0.6);
            }
        }

        // Price-bucket variants only for "stay" (the highest-intent category).
        if ($categories->firstWhere('slug', 'stay')) {
            foreach (['budget', 'luxury', 'mid-range'] as $bucket) {
                $addIfIndexable($bucket . '-villas-in-alibaug', 0.65);
            }
        }
    }
}
