<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\BlogPost;
use App\Models\Listing;
use App\Services\CategoryService;
use App\Services\ListingService;

class HomeController extends Controller
{
    public function __construct(
        protected ListingService $listingService,
        protected CategoryService $categoryService,
    ) {}

    public function index()
    {
        // Only categories that have something to show.
        $categories      = $this->categoryService->getCategoryWithCounts()
            ->filter(fn ($c) => $c->listings_count > 0)->values();
        $featuredListings = $this->listingService->getFeaturedListings(8);
        $featuredListings->loadCount('approvedReviews');

        $areas = Area::where('is_active', true)->get();

        $recentPosts = BlogPost::where('status', 'published')
            ->with('category')
            ->latest('published_at')
            ->take(3)
            ->get();

        $totalListings = Listing::where('status', 'approved')->count();

        // Collections: one card per category that has an approved listing with a
        // photo, shown with that listing's own photo (no stock images of places
        // we don't list). Featured and verified listings are picked first.
        $collectionDefs = [
            'stay'        => ['label' => 'Stays',       'title' => 'Villas & Stays'],
            'eat'         => ['label' => 'Dining',      'title' => 'Restaurants & Cafés'],
            'explore'     => ['label' => 'Experiences', 'title' => 'Things to Do'],
            'real-estate' => ['label' => 'Real Estate', 'title' => 'Builders, Interiors & Advisers'],
        ];
        $collections = collect($collectionDefs)->map(function ($def, $slug) {
            $listing = Listing::approved()
                ->whereHas('category', fn ($q) => $q->where('slug', $slug))
                ->whereHas('images')
                ->with('images')
                ->orderByDesc('is_featured')->orderByDesc('is_verified')->latest()
                ->first();
            $count = Listing::approved()->whereHas('category', fn ($q) => $q->where('slug', $slug))->count();

            return $listing ? $def + [
                'slug' => $slug, 'image' => $listing->getPrimaryImageUrl(),
                'alt' => $listing->getPrimaryImage()?->alt_text ?: $listing->title, 'count' => $count,
            ] : null;
        })->filter()->values();

        // Real estate spotlight: photos from real estate listings, not stock images.
        $spotlightImages = \App\Models\ListingImage::whereHas('listing', fn ($q) => $q->approved()
                ->whereHas('category', fn ($c) => $c->where('slug', 'real-estate')))
            ->orderByDesc('is_primary')->orderBy('sort_order')
            ->take(2)->get();
        $totalAreas    = Area::where('is_active', true)->count();

        return view('home', compact(
            'categories',
            'featuredListings',
            'areas',
            'recentPosts',
            'totalListings',
            'totalAreas',
            'collections',
            'spotlightImages',
        ));
    }
}
