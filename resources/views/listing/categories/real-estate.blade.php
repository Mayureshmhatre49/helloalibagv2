{{--
  Category partial: Real Estate (properties and real estate businesses)
  Included from listing/show.blade.php
  Layout: photo mosaic, sticky section menu, title with fact chips, a "Talk to"
  strip, then sections; a sticky enquiry card on the right.
  Variables available: $listing, $avgRating, $reviewCount, $catSlug, $priceLabel,
                       $relatedListings, $recentlyViewed, $dynAttrs
--}}

@php
    $attr = fn (string $key) => $listing->listingAttributes->where('attribute_key', $key)->first()?->attribute_value;

    $listingType        = strtolower((string) $attr('listing_type'));
    $isBusiness         = $listingType === 'business';
    $rePropertyType     = $attr('re_property_type');
    $areaSqft           = $attr('area_sqft');
    $facing             = $attr('facing');
    $constructionStatus = $attr('construction_status');
    $reraNumber         = $attr('rera_number');
    $coverageArea       = $attr('coverage_area');
    $experience         = $attr('experience');
    $availability       = $attr('availability');
    $opensAt            = $attr('opens_at');
    $closesAt           = $attr('closes_at');

    $typeLabel = match ($listingType) {
        'sale', 'for sale'  => 'For Sale',
        'rent', 'for rent'  => 'For Rent',
        'lease', 'long lease' => 'Long Lease',
        'business'          => 'Real Estate Business',
        default             => null,
    };
    $propertyLabel = $rePropertyType ? ([
        'plot' => 'Plot / Land', 'villa' => 'Villa', 'apartment' => 'Apartment',
        'farmhouse' => 'Farmhouse', 'commercial' => 'Commercial',
    ][strtolower($rePropertyType)] ?? \Illuminate\Support\Str::headline($rePropertyType)) : null;
    $availabilityLabel = $availability ? ([
        'daily' => 'Open daily', 'weekends' => 'Weekends only', 'on_demand' => 'By appointment',
    ][$availability] ?? \Illuminate\Support\Str::headline($availability)) : null;
    $fmtTime = function ($t) {
        try { return $t ? \Carbon\Carbon::parse($t)->format('g:i A') : null; } catch (\Throwable $e) { return $t; }
    };
    $hours = ($opensAt && $closesAt) ? $fmtTime($opensAt) . ' – ' . $fmtTime($closesAt) : null;

    // Fact chips under the title.
    $chips = array_values(array_filter($isBusiness ? [
        $coverageArea      ? ['icon' => 'map',          'label' => $coverageArea] : null,
        $availabilityLabel ? ['icon' => 'event_available', 'label' => $availabilityLabel] : null,
        $hours             ? ['icon' => 'schedule',     'label' => $hours] : null,
    ] : [
        $propertyLabel      ? ['icon' => 'villa',        'label' => $propertyLabel] : null,
        $areaSqft           ? ['icon' => 'square_foot',  'label' => number_format((float) $areaSqft) . ' sq ft'] : null,
        $constructionStatus ? ['icon' => 'construction', 'label' => $constructionStatus] : null,
        $facing             ? ['icon' => 'explore',      'label' => $facing . ' facing'] : null,
    ]));

    // "At a glance" cards.
    $facts = array_values(array_filter($isBusiness ? [
        $coverageArea      ? ['icon' => 'map',             'label' => 'Works in',     'value' => $coverageArea] : null,
        $experience        ? ['icon' => 'workspace_premium','label' => 'Experience',  'value' => $experience] : null,
        $availabilityLabel ? ['icon' => 'event_available', 'label' => 'Availability', 'value' => $availabilityLabel] : null,
        $hours             ? ['icon' => 'schedule',        'label' => 'Office hours', 'value' => $hours] : null,
    ] : [
        $typeLabel          ? ['icon' => 'sell',         'label' => 'Listing',       'value' => $typeLabel] : null,
        $propertyLabel      ? ['icon' => 'villa',        'label' => 'Property type', 'value' => $propertyLabel] : null,
        $areaSqft           ? ['icon' => 'square_foot',  'label' => 'Area',          'value' => number_format((float) $areaSqft) . ' sq ft'] : null,
        $facing             ? ['icon' => 'explore',      'label' => 'Facing',        'value' => $facing] : null,
        $constructionStatus ? ['icon' => 'construction', 'label' => 'Construction',  'value' => $constructionStatus] : null,
        $reraNumber         ? ['icon' => 'verified',     'label' => 'RERA no.',      'value' => $reraNumber] : null,
    ]));

    $badges = array_values(array_filter([
        $listing->is_verified ? ['icon' => 'verified', 'label' => 'Verified'] : null,
        $typeLabel ? ['icon' => $isBusiness ? 'apartment' : 'home', 'label' => $typeLabel] : null,
        $listing->is_featured ? ['icon' => 'star', 'label' => 'Featured'] : null,
    ]));

    $amenities  = $listing->amenities;
    $sections   = array_values(array_filter([
        ['id' => 'overview', 'label' => 'Overview'],
        $facts ? ['id' => 'at-a-glance', 'label' => 'At a glance'] : null,
        $listing->description ? ['id' => 'about', 'label' => 'About'] : null,
        $amenities->isNotEmpty() ? ['id' => 'features', 'label' => 'Features'] : null,
        ['id' => 'location', 'label' => 'Location'],
        ['id' => 'guest-reviews', 'label' => 'Reviews'],
        ['id' => 'faqs', 'label' => "FAQ's"],
    ]));

    $waNumber = $listing->whatsapp ? substr(preg_replace('/\D/', '', $listing->whatsapp), -10) : null;
    $waText   = urlencode("Hi, I found {$listing->title} on Hello Alibaug and would like to know more.");
    $telHref  = $listing->phone ? 'tel:' . preg_replace('/[^0-9+]/', '', $listing->phone) : null;
@endphp

<div class="bg-white pb-24 lg:pb-12">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">

    @include('listing.partials._breadcrumb')

    {{-- ── PHOTOS ─────────────────────────────────────────────────────────── --}}
    @include('listing.partials._gallery', ['galleryLayout' => 'mosaic', 'galleryBadges' => $badges])

    <div class="flex flex-col lg:flex-row gap-10 lg:items-start">

        {{-- ━━ MAIN ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━ --}}
        <div class="flex-1 min-w-0 w-full">

            {{-- Section menu: sticks under the site header while scrolling --}}
            <nav aria-label="Page sections"
                 class="sticky top-16 z-30 bg-white border-b border-slate-200 -mx-4 px-4 sm:mx-0 sm:px-0 mb-6"
                 x-data="{ active: 'overview', top: 64 }"
                 :style="'top:' + top + 'px'"
                 @resize.window.debounce.150ms="top = document.querySelector('header')?.offsetHeight ?? 64; document.documentElement.style.scrollPaddingTop = (top + 60) + 'px'"
                 x-init="
                    top = document.querySelector('header')?.offsetHeight ?? 64;
                    document.documentElement.style.scrollPaddingTop = (top + 60) + 'px';
                    const obs = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) active = e.target.id }), { rootMargin: '-140px 0px -60% 0px' });
                    @js(array_column($sections, 'id')).forEach(id => { const el = document.getElementById(id); el && obs.observe(el) });
                 ">
                <div class="flex gap-6 overflow-x-auto overflow-y-hidden [scrollbar-width:none] [&::-webkit-scrollbar]:hidden text-sm">
                    @foreach($sections as $s)
                        <a href="#{{ $s['id'] }}"
                           class="whitespace-nowrap py-3.5 border-b-2 -mb-px transition-colors"
                           :class="active === '{{ $s['id'] }}' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-800'">
                            {{ $s['label'] }}
                        </a>
                    @endforeach
                </div>
            </nav>

            <div class="space-y-10">

                {{-- Overview --}}
                <section id="overview">
                    <h1 class="font-serif text-3xl sm:text-4xl font-bold text-slate-900 leading-tight">{{ $listing->title }}</h1>
                    <p class="text-sm text-slate-500 mt-1.5">
                        {{ $listing->area?->name ? $listing->area->name . ', ' : '' }}Alibaug, Maharashtra
                    </p>

                    @if($avgRating > 0)
                        <div class="flex items-center gap-2 mt-3 text-sm">
                            <span class="material-symbols-outlined text-amber-400 text-[18px]" style="font-variation-settings:'FILL' 1" aria-hidden="true">star</span>
                            <span class="font-bold text-slate-900">{{ $avgRating }}</span><span class="text-slate-400">/5</span>
                            <span class="text-slate-300">|</span>
                            <a href="#guest-reviews" class="text-primary font-semibold hover:underline">{{ $reviewCount }} {{ Str::plural('review', $reviewCount) }}</a>
                        </div>
                    @endif

                    @if($chips)
                        <div class="flex flex-wrap gap-2.5 mt-5">
                            @foreach($chips as $chip)
                                <span class="inline-flex items-center gap-2 border border-slate-200 rounded-lg px-3 py-2 text-sm text-slate-700">
                                    <span class="material-symbols-outlined text-[18px] text-slate-500" aria-hidden="true">{{ $chip['icon'] }}</span>
                                    {{ $chip['label'] }}
                                </span>
                            @endforeach
                        </div>
                    @endif

                    @if($amenities->isNotEmpty())
                        <div class="flex flex-wrap items-start gap-x-6 gap-y-4 mt-6">
                            @foreach($amenities->take(5) as $amenity)
                                <div class="flex flex-col items-center text-center w-16">
                                    <span class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center mb-1.5">
                                        <span class="material-symbols-outlined text-slate-700 text-[20px]" aria-hidden="true">{{ $amenity->icon }}</span>
                                    </span>
                                    <span class="text-xs text-slate-600 leading-tight">{{ $amenity->name }}</span>
                                </div>
                            @endforeach
                            @if($amenities->count() > 5)
                                <a href="#features" class="self-center text-sm font-semibold text-primary hover:underline">+{{ $amenities->count() - 5 }} more</a>
                            @endif
                        </div>
                    @endif

                    {{-- Talk to them --}}
                    @if($telHref || $waNumber)
                        <div class="mt-7 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-sky-50 border border-sky-100 rounded-xl px-4 py-3.5">
                            <p class="flex items-center gap-2 text-slate-800 font-semibold">
                                <span class="material-symbols-outlined text-[20px] text-slate-600" aria-hidden="true">support_agent</span>
                                {{ $isBusiness ? 'Talk to ' . Str::before($listing->title, ',') : 'Ask about this property' }}
                            </p>
                            <div class="flex gap-2">
                                @if($telHref)
                                    <a href="{{ $telHref }}" class="inline-flex items-center gap-1.5 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold px-4 py-2 rounded-lg transition-colors">
                                        <span class="material-symbols-outlined text-[17px]" aria-hidden="true">call</span> Call
                                    </a>
                                @endif
                                @if($waNumber)
                                    <a href="https://wa.me/91{{ $waNumber }}?text={{ $waText }}" target="_blank" rel="noopener"
                                       class="inline-flex items-center gap-1.5 bg-[#25D366] hover:bg-[#1db954] text-white text-sm font-semibold px-4 py-2 rounded-lg transition-colors">
                                        <span class="material-symbols-outlined text-[17px]" aria-hidden="true">chat</span> WhatsApp
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif

                    <x-listing-tags :listing="$listing" class="mt-5" />
                </section>

                {{-- At a glance --}}
                @if($facts)
                    <section id="at-a-glance" class="border-t border-slate-200 pt-8">
                        <h2 class="font-serif text-2xl font-bold text-slate-900 mb-5">At a glance</h2>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            @foreach($facts as $fact)
                                <div class="border border-slate-200 rounded-xl p-4">
                                    <span class="material-symbols-outlined text-slate-700 text-[22px]" aria-hidden="true">{{ $fact['icon'] }}</span>
                                    <p class="text-sm font-semibold text-slate-900 mt-2 break-words">{{ $fact['value'] }}</p>
                                    <p class="text-xs text-slate-500 mt-0.5">{{ $fact['label'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- About --}}
                @if($listing->description)
                    <section id="about" class="border-t border-slate-200 pt-8"
                             x-data="{ expanded: false, hasOverflow: false }"
                             x-init="$nextTick(() => { hasOverflow = $refs.desc.scrollHeight > $refs.desc.clientHeight })">
                        <h2 class="font-serif text-2xl font-bold text-slate-900 mb-4">{{ $isBusiness ? 'About this business' : 'About this property' }}</h2>
                        <div x-ref="desc" :class="expanded ? '' : 'max-h-40 overflow-hidden'"
                             class="text-slate-600 text-[15px] leading-relaxed whitespace-pre-line">{{ $listing->description }}</div>
                        <button type="button" x-show="hasOverflow || expanded" x-cloak @click="expanded = !expanded"
                                class="mt-2 text-sm font-semibold text-primary hover:underline" x-text="expanded ? 'Read less' : 'Read more'">Read more</button>
                    </section>
                @endif

                {{-- Features --}}
                @if($amenities->isNotEmpty())
                    <section id="features" class="border-t border-slate-200 pt-8">
                        <h2 class="font-serif text-2xl font-bold text-slate-900 mb-5">{{ $isBusiness ? 'What they offer' : 'Features' }}</h2>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-6 gap-y-4">
                            @foreach($amenities as $amenity)
                                <div class="flex items-center gap-3 text-sm text-slate-700">
                                    <span class="material-symbols-outlined text-slate-600 text-[20px]" aria-hidden="true">{{ $amenity->icon }}</span>
                                    {{ $amenity->name }}
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                <section id="location" class="border-t border-slate-200 pt-8 [&>div]:!border-0 [&>div]:!shadow-none [&>div]:!p-0">
                    @include('listing.partials._map')
                </section>

                <section id="guest-reviews" class="border-t border-slate-200 pt-8 [&>div]:!border-0 [&>div]:!shadow-none [&>div]:!p-0">
                    @include('listing.partials._reviews')
                </section>

                <section id="faqs" class="border-t border-slate-200 pt-8 [&>section]:!border-0 [&>section]:!shadow-none [&>section]:!p-0">
                    <x-listing-faq :listing="$listing" />
                </section>
            </div>
        </div>

        {{-- ━━ SIDEBAR ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━ --}}
        <aside class="w-full lg:w-[370px] flex-shrink-0 min-w-0 lg:mt-14" id="inquiry-section">
            <div class="lg:sticky lg:top-24 space-y-4">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-xl shadow-slate-200/60 overflow-hidden">

                    <div class="bg-amber-50/70 border-b border-amber-100 px-6 py-5">
                        @if($isBusiness)
                            <p class="text-lg font-bold text-slate-900">Get a free quote</p>
                            <p class="text-sm text-slate-600 mt-0.5">Tell {{ Str::before($listing->title, ',') }} about your plot or project.</p>
                        @elseif($listing->price)
                            <p class="text-3xl font-extrabold text-slate-900 tracking-tight">₹{{ number_format($listing->price) }}
                                @if($priceLabel)<span class="text-sm font-normal text-slate-500">{{ $priceLabel }}</span>@endif
                            </p>
                            @if($areaSqft && (float) $areaSqft > 0)
                                <p class="text-xs text-slate-500 mt-1">≈ ₹{{ number_format(round($listing->price / (float) $areaSqft)) }} per sq ft</p>
                            @endif
                        @else
                            <p class="text-2xl font-bold text-slate-900">Price on request</p>
                            @if($typeLabel)<p class="text-sm text-slate-600 mt-0.5">{{ $typeLabel }}</p>@endif
                        @endif
                    </div>

                    <div class="p-6">
                        @include('listing.partials._inquiry-errors')
                        <form method="POST" action="{{ route('listing.inquiry.store', $listing) }}" class="space-y-2.5">
                            @csrf
                            @php
                                $field = fn ($name) => 'w-full border ' . ($errors->has($name) ? 'border-red-300 focus:ring-red-200 focus:border-red-400' : 'border-slate-200 focus:ring-primary/20 focus:border-primary') . ' rounded-xl px-3.5 py-2.5 text-sm text-slate-800 focus:ring-2 outline-none placeholder:text-slate-500';
                            @endphp
                            <input type="text" name="name" value="{{ old('name', auth()->user()->name ?? '') }}" required placeholder="Your name *" class="{{ $field('name') }}">
                            @error('name')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
                            <input type="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}" required placeholder="Email address *" class="{{ $field('email') }}">
                            @error('email')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
                            <input type="tel" name="phone" value="{{ old('phone') }}" placeholder="Phone number" class="{{ $field('phone') }}">
                            @error('phone')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
                            @unless($isBusiness)
                                <label class="block">
                                    <span class="block text-[11px] font-semibold text-slate-500 mb-1 px-1">Preferred visit date</span>
                                    <input type="date" name="check_in" value="{{ old('check_in') }}" min="{{ date('Y-m-d') }}" class="{{ $field('check_in') }}">
                                </label>
                                @error('check_in')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
                            @endunless
                            <textarea name="message" rows="3" required minlength="10" maxlength="2000"
                                      placeholder="{{ $isBusiness ? 'What are you planning? Plot size, location, budget… *' : 'Your questions or requirements… *' }}"
                                      class="{{ $field('message') }} resize-none">{{ old('message') }}</textarea>
                            @error('message')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
                            <x-turnstile />
                            <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white py-3 rounded-xl text-sm font-bold transition-colors">
                                {{ $isBusiness ? 'Get Quote' : 'Schedule a Visit' }}
                            </button>
                        </form>
                        <p class="text-[11px] text-slate-500 mt-3 leading-snug">
                            {{ $isBusiness ? 'Your request goes to the business by email; they reply to you directly.' : 'The owner will confirm the visit and contact you directly.' }}
                        </p>
                    </div>

                    @if($telHref || $waNumber)
                        <div class="border-t border-slate-100 px-6 py-4 flex items-center justify-between gap-3">
                            <span class="text-sm font-semibold text-slate-700">Prefer to talk?</span>
                            <div class="flex gap-2">
                                @if($telHref)
                                    <a href="{{ $telHref }}" aria-label="Call" class="w-10 h-10 rounded-full bg-primary/10 text-primary hover:bg-primary/20 flex items-center justify-center">
                                        <span class="material-symbols-outlined text-[19px]" aria-hidden="true">call</span>
                                    </a>
                                @endif
                                @if($waNumber)
                                    <a href="https://wa.me/91{{ $waNumber }}?text={{ $waText }}" target="_blank" rel="noopener" aria-label="WhatsApp"
                                       class="w-10 h-10 rounded-full bg-[#25D366]/10 text-[#25D366] hover:bg-[#25D366]/20 flex items-center justify-center">
                                        <span class="material-symbols-outlined text-[19px]" aria-hidden="true">chat</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                @include('listing.partials._owner-card')
            </div>
        </aside>
    </div>

    @include('listing.partials._related')

</div>
</div>

{{-- Mobile bar --}}
<div class="lg:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-slate-200 px-4 py-3 z-40 shadow-[0_-4px_24px_rgba(0,0,0,0.08)]">
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
            @if(! $isBusiness && $listing->price)
                <span class="text-lg font-extrabold text-slate-900">₹{{ number_format($listing->price) }}</span>
            @else
                <span class="text-sm font-semibold text-slate-700">{{ $isBusiness ? 'Free quote' : 'Price on request' }}</span>
            @endif
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
            @if($telHref)
                <a href="{{ $telHref }}" aria-label="Call" class="flex items-center justify-center w-11 h-11 rounded-xl bg-primary/10 text-primary">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">call</span>
                </a>
            @endif
            @if($waNumber)
                <a href="https://wa.me/91{{ $waNumber }}?text={{ $waText }}" target="_blank" rel="noopener" aria-label="WhatsApp"
                   class="flex items-center justify-center w-11 h-11 rounded-xl bg-[#25D366]/10 text-[#25D366]">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">chat</span>
                </a>
            @endif
            <button type="button" onclick="document.getElementById('inquiry-section').scrollIntoView({behavior: 'smooth'})"
                    class="bg-slate-900 text-white font-bold px-5 py-2.5 rounded-xl text-sm">
                {{ $isBusiness ? 'Get Quote' : 'Schedule Visit' }}
            </button>
        </div>
    </div>
</div>
