{{-- Full amenity list. Param: $featuresHeading. --}}
@if($listing->amenities->isNotEmpty())
    <section id="features" class="border-t border-slate-200 pt-8">
        <h2 class="font-serif text-2xl font-bold text-slate-900 mb-5">{{ $featuresHeading ?? 'Amenities' }}</h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-6 gap-y-4">
            @foreach($listing->amenities as $amenity)
                <div class="flex items-center gap-3 text-sm text-slate-700">
                    <span class="material-symbols-outlined text-slate-600 text-[20px]" aria-hidden="true">{{ $amenity->icon }}</span>
                    {{ $amenity->name }}
                </div>
            @endforeach
        </div>
    </section>
@endif
