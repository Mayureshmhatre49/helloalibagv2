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

        return view('landing.show', compact('ctx', 'listings', 'copy', 'faqs', 'related', 'robots'));
    }
}
