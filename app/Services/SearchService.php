<?php

namespace App\Services;

use App\Models\Listing;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SearchService
{
    public function search(mixed $query = '', array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $builder = Listing::approved()
            ->with(['category', 'area', 'images', 'amenities', 'tags'])
            // Card rating + review count without one query per card.
            ->withCount('approvedReviews')
            ->withAvg('approvedReviews', 'rating');

        // Junk query strings (?q[]=x, ?amenities=abc…) are ignored, not a 500.
        $query = is_string($query) ? trim($query) : '';
        $filters = ListingService::sanitizeFilters($filters);

        if (!empty($query)) {
            $builder->search($query);
        }

        if (!empty($filters['category_id'])) {
            $builder->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['area_id'])) {
            $builder->where('area_id', $filters['area_id']);
        }

        if (!empty($filters['min_price'])) {
            $builder->where('price', '>=', $filters['min_price']);
        }

        if (!empty($filters['max_price'])) {
            $builder->where('price', '<=', $filters['max_price']);
        }

        if (!empty($filters['amenities'])) {
            $builder->whereHas('amenities', function ($q) use ($filters) {
                $q->whereIn('amenities.id', $filters['amenities']);
            });
        }

        if (!empty($filters['verified_only'])) {
            $builder->where('is_verified', true);
        }

        if (!empty($filters['tags'])) {
            $builder->whereHas('tags', function ($q) use ($filters) {
                $q->whereIn('tags.id', $filters['tags']);
            });
        }

        // Featured first, then the chosen sort.
        ListingService::applySort($builder, $filters['sort'] ?? null);

        return $builder->paginate($perPage)->withQueryString();
    }
}
