@extends('layouts.app')
@php
    // Category names are short ("Eat", "Stay"), so the title says what people search for.
    $categoryTitle = [
        'stay' => 'Villas & Stays in Alibaug',
        'eat' => 'Restaurants & Cafes in Alibaug',
        'explore' => 'Things to Do in Alibaug',
        'events' => 'Events & Venues in Alibaug',
        'services' => 'Local Services in Alibaug',
        'real-estate' => 'Real Estate & Property in Alibaug',
    ][$category->slug] ?? ($category->name . ' in Alibaug');
    $categoryDescription = 'Discover the best ' . strtolower($category->name) . ' in Alibaug — browse verified listings with photos, prices, reviews and exact locations on Hello Alibaug.';
@endphp
@section('title', $categoryTitle)
@section('meta_description', $categoryDescription)
@section('jsonld')
@include('partials.schema.breadcrumbs', ['crumbs' => [
    ['label' => 'Home', 'url' => route('home')],
    ['label' => $category->name, 'url' => route('category.show', $category)],
]])
@include('partials.schema.collection', [
    'name' => $category->name . ' in Alibaug',
    'description' => $categoryDescription,
    'url' => route('category.show', $category),
    'items' => $listings->map(fn ($l) => ['name' => $l->title, 'url' => route('listing.show', [$category->slug, $l->slug])])->all(),
])
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-8">
        <h1 class="text-3xl sm:text-4xl font-bold text-text-main mb-3">{{ $category->name }} in Alibaug</h1>
        <p class="text-text-secondary text-lg mb-4">{{ $category->description }}</p>
        
        <div class="prose max-w-none text-sm text-text-secondary leading-relaxed">
            @if($category->slug === 'stay')
                <p>Discover the finest luxury villas, boutique hotels, and serene farmhouses in Alibaug. Whether you're looking for a beachfront property in Mandwa, a heritage home in Awas, or a modern private pool villa in Nagaon, our curated collection of Stays ensures a perfect coastal getaway. Experience unparalleled hospitality, world-class amenities, and wake up to the sound of waves. Filter by your preferred area, budget, or specific amenities like pet-friendly homes to find your ideal vacation rental.</p>
            @elseif($category->slug === 'eat')
                <p>Alibaug's culinary scene is a vibrant mix of authentic Konkani seafood, cozy beachside cafes, and premium fine-dining restaurants. Explore our handpicked guide to the best places to eat in Alibaug. From traditional thalis in local eateries to sunset cocktails at luxury resort lounges, find the perfect spot for every craving. Don't miss the local specialties like Pomfret fry, Surmai thali, and fresh Sol Kadhi. Filter by cuisine to discover your next unforgettable meal.</p>
            @elseif($category->slug === 'real-estate')
                <p>Looking to own a piece of paradise? Explore premium real estate listings in Alibaug. From expansive beachfront plots in Kashid to ready-to-move-in luxury villas in Kihim and Zirad, Alibaug is India's most sought-after destination for second homes and smart investments. Our verified real estate listings connect you directly with trusted sellers and agents. Browse through land parcels, agricultural estates, and modern bungalows to find your dream coastal property.</p>
            @else
                <p>Welcome to our comprehensive guide for {{ strtolower($category->name) }} in Alibaug. Discover the best local recommendations, curated specifically for travelers seeking premium experiences. Use our intuitive filters to find exactly what you're looking for, read verified reviews from past guests, and connect directly with local businesses to make the most of your coastal getaway.</p>
            @endif
        </div>
    </div>

    <div class="flex flex-col lg:flex-row gap-8">
        {{-- Filter Sidebar --}}
        <aside class="lg:w-72 flex-shrink-0" x-data="{ filtersOpen: false }">
            <button @click="filtersOpen = !filtersOpen" class="lg:hidden w-full flex items-center justify-between bg-white rounded-xl border border-border-light px-4 py-3 mb-4">
                <span class="text-sm font-medium">Filters</span>
                <span class="material-symbols-outlined text-[20px]" x-text="filtersOpen ? 'expand_less' : 'expand_more'" aria-hidden="true">expand_more</span>
            </button>

            <form method="GET" action="{{ route('category.show', $category) }}" class="space-y-6" :class="filtersOpen ? 'block' : 'hidden lg:block'">
                <div class="bg-white rounded-2xl border border-border-light p-5">
                    {{-- Search within category --}}
                    <div class="mb-5">
                        <label for="filter-search" class="block text-sm font-medium text-text-main mb-2">Search</label>
                        <input type="text" id="filter-search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search listings..." class="w-full rounded-lg border-border-light text-sm px-3 py-2 focus:border-primary focus:ring-primary">
                    </div>

                    {{-- Area Filter --}}
                    <div class="mb-5">
                        <label for="filter-area" class="block text-sm font-medium text-text-main mb-2">Area</label>
                        <select id="filter-area" name="area_id" class="w-full rounded-lg border-border-light text-sm px-3 py-2 focus:border-primary focus:ring-primary">
                            <option value="">All Areas</option>
                            @foreach($areas as $area)
                                <option value="{{ $area->id }}" {{ ($filters['area_id'] ?? '') == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Price Range --}}
                    <div class="mb-5">
                        <label for="filter-min-price" class="block text-sm font-medium text-text-main mb-2">Price Range</label>
                        <div class="flex gap-2">
                            <input type="number" id="filter-min-price" name="min_price" aria-label="Minimum price" value="{{ $filters['min_price'] ?? '' }}" placeholder="Min" class="w-1/2 rounded-lg border-border-light text-sm px-3 py-2 focus:border-primary focus:ring-primary">
                            <input type="number" id="filter-max-price" name="max_price" aria-label="Maximum price" value="{{ $filters['max_price'] ?? '' }}" placeholder="Max" class="w-1/2 rounded-lg border-border-light text-sm px-3 py-2 focus:border-primary focus:ring-primary">
                        </div>
                    </div>

                    {{-- Sort --}}
                    <div class="mb-5">
                        <label for="filter-sort" class="block text-sm font-medium text-text-main mb-2">Sort By</label>
                        <select id="filter-sort" name="sort" class="w-full rounded-lg border-border-light text-sm px-3 py-2 focus:border-primary focus:ring-primary">
                            <option value="newest" {{ ($filters['sort'] ?? '') == 'newest' ? 'selected' : '' }}>Newest</option>
                            <option value="price_asc" {{ ($filters['sort'] ?? '') == 'price_asc' ? 'selected' : '' }}>Price: Low → High</option>
                            <option value="price_desc" {{ ($filters['sort'] ?? '') == 'price_desc' ? 'selected' : '' }}>Price: High → Low</option>
                            <option value="rating" {{ ($filters['sort'] ?? '') == 'rating' ? 'selected' : '' }}>Top Rated</option>
                            <option value="popular" {{ ($filters['sort'] ?? '') == 'popular' ? 'selected' : '' }}>Most Popular</option>
                        </select>
                    </div>

                    <button type="submit" class="w-full bg-primary text-white py-2.5 rounded-lg text-sm font-medium hover:bg-primary-dark transition-colors">Apply Filters</button>
                    <a href="{{ route('category.show', $category) }}" class="block text-center text-sm text-text-secondary mt-2 hover:text-primary">Clear Filters</a>
                </div>
            </form>
        </aside>

        {{-- Listings Grid --}}
        <div class="flex-1">
            @if($listings->count() > 0)
                <p class="text-sm text-text-secondary mb-4">{{ $listings->total() }} {{ \Illuminate\Support\Str::plural('listing', $listings->total()) }} found</p>
                <h2 class="sr-only">{{ $category->name }} listings in Alibaug</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
                    @foreach($listings as $listing)
                        @include('components.listing-card', ['listing' => $listing])
                    @endforeach
                </div>

                <div class="mt-8">
                    {{ $listings->links() }}
                </div>

                {{-- Internal links to programmatic category-in-area landing pages --}}
                @php
                    $catAreaLinks = \App\Models\Area::where('is_active', true)
                        ->whereHas('listings', fn ($q) => $q->approved()->where('category_id', $category->id))
                        ->orderBy('name')
                        ->get();
                @endphp
                @if ($catAreaLinks->isNotEmpty())
                    <div class="mt-12 pt-10 border-t border-border-light">
                        <p class="text-text-secondary text-xs uppercase tracking-[0.18em] font-bold mb-2">Browse by area</p>
                        <h2 class="text-slate-900 font-serif font-bold text-2xl md:text-3xl tracking-tight mb-6">{{ $category->name }} by neighborhood</h2>
                        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach ($catAreaLinks as $linkArea)
                                <a href="{{ url('/' . $category->slug . '-in-' . $linkArea->slug) }}"
                                   class="group bg-white border border-border-light hover:border-primary/40 hover:shadow-md rounded-xl px-4 py-3 flex items-center gap-3 transition-all">
                                    <div class="w-9 h-9 rounded-lg bg-primary/10 flex items-center justify-center flex-shrink-0">
                                        <span class="material-symbols-outlined text-primary text-[18px]">location_on</span>
                                    </div>
                                    <span class="text-slate-900 font-bold text-sm flex-1">{{ $category->name }} in {{ $linkArea->name }}</span>
                                    <span class="material-symbols-outlined text-slate-400 group-hover:text-primary group-hover:translate-x-0.5 transition-all text-[18px]">arrow_forward</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @else
                <div class="text-center py-16 bg-white rounded-2xl border border-border-light">
                    <span class="material-symbols-outlined text-5xl text-gray-300 mb-3">search_off</span>
                    <p class="text-text-main font-medium mb-1">No listings found</p>
                    <p class="text-sm text-text-secondary mb-4">Try adjusting your filters or check back later.</p>
                    @if($category->slug === 'events')
                        <a href="{{ route('subscription.plans') }}" class="inline-block bg-primary hover:bg-primary/90 text-white px-6 py-2.5 rounded-lg text-sm font-bold transition-colors">Be the first to list an event</a>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
