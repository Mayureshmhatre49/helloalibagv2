<?php

namespace App\Http\Controllers;

use App\Services\LandingPageService;

class LandingController extends Controller
{
    /**
     * Landing pages with fewer approved listings than this are thin near-duplicates
     * of each other: render them noindex and keep them out of the sitemap
     * (GenerateSitemap::addLandingPages uses the same threshold).
     */
    public const MIN_INDEXABLE_LISTINGS = 3;

    public function __construct(protected LandingPageService $service) {}

    public function show(string $slug)
    {
        $ctx = $this->service->resolve($slug);
        abort_unless($ctx, 404);

        $listings = $this->service->listings($ctx);
        $copy = $this->service->copy($ctx, $listings->total());
        $faqs = $this->service->faqs($ctx, $listings);
        $related = $this->service->relatedLinks($ctx);

        $robots = $listings->total() >= self::MIN_INDEXABLE_LISTINGS ? 'index, follow' : 'noindex, follow';
        $canonical = self::canonicalFor($ctx);

        return view('landing.show', compact('ctx', 'listings', 'copy', 'faqs', 'related', 'robots', 'canonical'));
    }

    /**
     * The one address search engines should index for this landing page.
     *
     * - "/eat-in-alibaug" lists exactly what the "/eat" category page lists, so
     *   it points at the category page rather than competing with it.
     * - Aliases ("/restaurants-in-mandwa", "/villas-in-kihim") render the same
     *   page as "/eat-in-mandwa" and "/stay-in-kihim", so they point at that.
     *   Price ranges keep the "villas" form the sitemap uses.
     */
    public static function canonicalFor(array $ctx): string
    {
        $category = $ctx['category'];
        if ($ctx['area'] === null && $ctx['bucket_key'] === null) {
            return route('category.show', $category);
        }

        $noun = $ctx['bucket_key'] && $category->slug === 'stay' ? 'villas' : $category->slug;
        $slug = ($ctx['bucket_key'] ? $ctx['bucket_key'] . '-' : '') . $noun . '-in-' . ($ctx['area']->slug ?? 'alibaug');

        return url('/' . $slug);
    }
}
