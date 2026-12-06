<?php

namespace App\Http\Controllers;

use App\Models\Amenity;
use App\Models\Area;
use App\Models\Category;
use App\Services\ListingService;

class CategoryController extends Controller
{
    public function __construct(protected ListingService $listingService) {}

    public function show(Category $category)
    {
        // A deactivated category is hidden from the nav; its page must go too.
        abort_unless($category->is_active, 404);

        $filters = ListingService::sanitizeFilters(
            request()->only(['search', 'area_id', 'min_price', 'max_price', 'amenities', 'sort'])
        );
        $listings = $this->listingService->getListingsByCategory($category, $filters);
        $areas = Area::where('is_active', true)->get();
        $amenities = Amenity::orderBy('sort_order')->get();

        $robots = $listings->total() > 0 ? 'index, follow' : 'noindex, follow';

        return view('category.show', compact('category', 'listings', 'areas', 'amenities', 'filters', 'robots'));
    }
}
