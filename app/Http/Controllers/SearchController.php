<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Amenity;
use App\Models\Tag;
use App\Services\SearchService;
use App\Services\CategoryService;
use App\Services\ListingService;

class SearchController extends Controller
{
    public function __construct(
        protected SearchService $searchService,
        protected CategoryService $categoryService,
    ) {}

    public function index()
    {
        // Sanitised here too, not only in the service: the view echoes these
        // back into the filter form, so ?q[]=x must not reach it as an array.
        $query = is_string(request('q')) ? trim(request('q')) : '';
        $filters = ListingService::sanitizeFilters(
            request()->only(['category_id', 'area_id', 'min_price', 'max_price', 'amenities', 'sort', 'verified_only', 'tags'])
        );

        $results = $this->searchService->search($query, $filters);
        $categories = $this->categoryService->getAllActive();
        $areas = Area::where('is_active', true)->orderBy('name')->get();
        $amenities = Amenity::orderBy('sort_order')->get();
        $tags = Tag::orderBy('sort_order')->get();

        return view('search.index', compact('results', 'query', 'categories', 'filters', 'areas', 'amenities', 'tags'));
    }
}
