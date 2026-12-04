<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Services\ListingService;

class ListingController extends Controller
{
    public function __construct(protected ListingService $listingService) {}

    public function show(string $category, string $slug)
    {
        $listing = $this->listingService->getListingBySlug($slug);
        $isPreview = false;

        // Admins (any listing) and owners (their own) may preview a listing that
        // isn't approved yet, so they can review the full page before deciding.
        if (!$listing) {
            $candidate = $this->listingService->getListingBySlugAnyStatus($slug);
            $user = auth()->user();
            if ($candidate && $user && ($user->isAdmin() || $candidate->created_by === $user->id)) {
                $listing = $candidate;
                $isPreview = true;
            }
        }

        if (!$listing) {
            abort(404);
        }

        // The category segment must match the listing's real category, otherwise
        // /anything/{slug} would serve duplicate content. 301 to the canonical URL.
        $canonicalCategory = $listing->category?->slug;
        if ($canonicalCategory && $canonicalCategory !== $category) {
            $url = route('listing.show', [$canonicalCategory, $listing->slug]);
            if ($qs = request()->getQueryString()) {
                $url .= '?' . $qs;
            }
            return redirect()->to($url, 301);
        }

        if ($isPreview) {
            // Don't inflate view counts or recently-viewed history for previews.
            $relatedListings = collect();
            $recentlyViewed = collect();
            return view('listing.show', compact('listing', 'relatedListings', 'recentlyViewed', 'isPreview'));
        }

        $listing->incrementViews();

        // Handle Recently Viewed session
        $recentlyViewedIds = session()->get('recently_viewed', []);
        
        // Remove current listing from history to prepend it, enforcing unique queue
        if (($key = array_search($listing->id, $recentlyViewedIds)) !== false) {
            unset($recentlyViewedIds[$key]);
        }
        
        array_unshift($recentlyViewedIds, $listing->id);
        // Keep only top 8
        $recentlyViewedIds = array_slice($recentlyViewedIds, 0, 8);
        session()->put('recently_viewed', $recentlyViewedIds);

        // Fetch the recently viewed models excluding the current one
        $recentlyViewed = empty($recentlyViewedIds) ? collect() : Listing::whereIn('id', $recentlyViewedIds)
            ->where('id', '!=', $listing->id)
            ->approved()
            ->with(['images', 'area', 'category'])
            ->withCount('approvedReviews')
            ->withAvg('approvedReviews', 'rating')
            ->get()
            ->sortBy(fn($model) => array_search($model->id, $recentlyViewedIds));

        $relatedListings = Listing::approved()
            ->where('category_id', $listing->category_id)
            ->where('id', '!=', $listing->id)
            ->with(['images', 'area', 'category'])
            ->withCount('approvedReviews')
            ->withAvg('approvedReviews', 'rating')
            ->limit(4)
            ->get();

        return view('listing.show', compact('listing', 'relatedListings', 'recentlyViewed', 'isPreview'));
    }
}
