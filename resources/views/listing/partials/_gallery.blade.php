@php
    $images      = $listing->images->filter(fn($i) => ($i->image_type ?? 'gallery') !== 'menu')->values();
    $totalImages = $images->count();
    $mainImage   = $images->first();
    $gridImages  = $images->skip(1)->take(4)->values();
    // Templates that show Instagram posts further down the page pass
    // 'instagramInGallery' => false; the gallery then skips them entirely.
    $instagramEmbeds = ($instagramInGallery ?? true) ? $listing->instagramEmbeds() : [];
    $hideEmptyBox    = ! ($instagramInGallery ?? true) && count($listing->instagramEmbeds()) > 0;
    $extraCount  = max(0, $totalImages - 5);

    // One descriptive alt text per photo, used everywhere that photo appears
    // (grid, lightbox, thumbnail strip) — good for Google Images and screen readers.
    $areaName = $listing->area->name ?? null;
    $altFor = fn ($image, int $i) => $image->caption
        ?? $image->alt_text
        ?? ($listing->title . ' — photo ' . ($i + 1) . ' of ' . $totalImages
            . ($areaName && $areaName !== 'Alibaug' ? ', ' . $areaName : '') . ', Alibaug');
@endphp

<div class="mb-6" x-data="{ current: 0, open: false }"
     @keydown.escape.window="open = false"
     @keydown.arrowleft.window="if(open) current = current > 0 ? current - 1 : {{ max(0, $totalImages - 1) }}"
     @keydown.arrowright.window="if(open) current = current < {{ max(0, $totalImages - 1) }} ? current + 1 : 0">

    @if($totalImages === 0 && count($instagramEmbeds))
        @include('listing.partials._instagram-embeds', ['embeds' => $instagramEmbeds, 'wrapperClass' => ''])
    @elseif($totalImages === 0 && $hideEmptyBox)
        {{-- Photos come from Instagram further down the page --}}
    @elseif($totalImages === 0)
        <div class="aspect-[16/9] bg-slate-100 rounded-3xl flex flex-col items-center justify-center text-slate-300">
            <span class="material-symbols-outlined text-6xl mb-2">image</span>
            <p class="text-sm">No photos yet</p>
        </div>
    @elseif(($galleryLayout ?? 'grid') === 'mosaic')
        {{-- One large photo with up to four beside it, badges on top and a
             "View all photos" button (real estate pages). --}}
        @php
            $side     = $images->skip(1)->take(4)->values();
            $sideCols = match ($side->count()) { 0 => 0, 1, 2 => 1, default => 2 };
        @endphp
        {{-- Phone: swipe through every photo, with a counter. Never auto-advances. --}}
        <div class="sm:hidden relative -mx-4" x-data="{ idx: 0 }">
            <div class="flex overflow-x-auto snap-x snap-mandatory [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
                 @scroll.debounce.50ms="idx = Math.round($el.scrollLeft / $el.clientWidth)">
                @foreach($images as $k => $image)
                    <button type="button" @click="open = true; current = {{ $k }}" aria-label="Open photo {{ $k + 1 }} of {{ $totalImages }}"
                            class="snap-center flex-shrink-0 w-full aspect-[4/3]">
                        <img src="{{ $image->url }}" alt="{{ $altFor($image, $k) }}" @if($k === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async"
                             class="w-full h-full object-cover">
                    </button>
                @endforeach
            </div>
            @if(! empty($galleryBadges))
                <div class="absolute top-3 left-4 flex flex-wrap gap-2 pointer-events-none">
                    @foreach($galleryBadges as $badge)
                        <span class="inline-flex items-center gap-1.5 bg-white/95 text-slate-900 text-xs font-semibold px-3 py-1.5 rounded-full shadow-sm">
                            @if(! empty($badge['icon']))
                                <span class="material-symbols-outlined text-[15px]" style="font-variation-settings:'FILL' 1" aria-hidden="true">{{ $badge['icon'] }}</span>
                            @endif
                            {{ $badge['label'] }}
                        </span>
                    @endforeach
                </div>
            @endif
            @if($totalImages > 1)
                <span class="absolute bottom-3 right-4 bg-black/60 text-white text-xs font-semibold px-2.5 py-1 rounded-full pointer-events-none">
                    <span x-text="idx + 1">1</span>/{{ $totalImages }}
                </span>
            @endif
        </div>

        <div class="hidden sm:grid relative gap-2 rounded-2xl overflow-hidden h-[380px] lg:h-[460px]
                    {{ $sideCols === 0 ? 'grid-cols-1' : ($sideCols === 1 ? 'sm:grid-cols-3' : 'sm:grid-cols-4') }} grid-rows-2">
            <button type="button" @click="open = true; current = 0" aria-label="Open photo 1 of {{ $totalImages }}"
                    class="relative row-span-2 overflow-hidden group {{ $sideCols === 0 ? '' : 'sm:col-span-2' }}">
                <img src="{{ $mainImage->url }}" alt="{{ $altFor($mainImage, 0) }}" fetchpriority="high" decoding="async"
                     class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-500">
            </button>
            @foreach($side as $j => $image)
                @php
                    // With three side photos, the last one spans the bottom row.
                    $span = ($side->count() === 3 && $j === 2) ? 'col-span-2' : '';
                    $rows = ($side->count() === 1) ? 'row-span-2' : '';
                @endphp
                <button type="button" @click="open = true; current = {{ $j + 1 }}" aria-label="Open photo {{ $j + 2 }} of {{ $totalImages }}"
                        class="relative hidden sm:block overflow-hidden group {{ $span }} {{ $rows }}">
                    <img src="{{ $image->url }}" alt="{{ $altFor($image, $j + 1) }}" loading="lazy" decoding="async"
                         class="w-full h-full object-cover group-hover:scale-[1.04] transition-transform duration-500">
                    @if($loop->last && $extraCount > 0)
                        <span class="absolute inset-0 bg-black/50 flex items-center justify-center text-white text-lg font-bold">+{{ $extraCount }} more</span>
                    @endif
                </button>
            @endforeach

            @if(! empty($galleryBadges))
                <div class="absolute top-3 left-3 flex flex-wrap gap-2 pointer-events-none">
                    @foreach($galleryBadges as $badge)
                        <span class="inline-flex items-center gap-1.5 bg-white/95 text-slate-900 text-xs sm:text-sm font-semibold px-3 py-1.5 rounded-full shadow-sm">
                            @if(! empty($badge['icon']))
                                <span class="material-symbols-outlined text-[16px]" style="font-variation-settings:'FILL' 1" aria-hidden="true">{{ $badge['icon'] }}</span>
                            @endif
                            {{ $badge['label'] }}
                        </span>
                    @endforeach
                </div>
            @endif

            <button type="button" @click="open = true; current = 0"
                    class="absolute bottom-3 right-3 inline-flex items-center gap-1.5 bg-white/95 hover:bg-white text-slate-900 text-xs sm:text-sm font-semibold px-3.5 py-2 rounded-lg shadow-md transition-colors">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">photo_library</span>
                View all {{ $totalImages }} {{ Str::plural('photo', $totalImages) }}
            </button>
        </div>
    @elseif($totalImages === 1)
        <div class="aspect-[4/3] rounded-2xl overflow-hidden cursor-zoom-in" @click="open = true; current = 0">
            <img src="{{ $mainImage->url }}" alt="{{ $altFor($mainImage, 0) }}" fetchpriority="high" decoding="async" class="w-full h-full object-cover hover:scale-105 transition-transform duration-500">
        </div>
    @else
        @php
            $visibleImages = $images->take(5)->values();
            $extraCount    = max(0, $totalImages - 5);
        @endphp
        <div class="grid gap-2"
             style="grid-template-columns: repeat({{ min($totalImages, 5) <= 3 ? min($totalImages, 5) : (min($totalImages, 5) <= 4 ? 4 : 5) }}, 1fr);">
            @foreach($visibleImages as $i => $image)
                @php 
                    $isLast = ($i === $visibleImages->count() - 1);
                    $imgAlt = $altFor($image, $i);
                @endphp
                <div class="relative cursor-zoom-in overflow-hidden group rounded-xl aspect-square"
                     @click="open = true; current = {{ $i }}">
                    {{-- First photo is the page's main image: load it first. The
                         rest of the grid is lazy so it never competes with it. --}}
                    <img src="{{ $image->url }}" alt="{{ $imgAlt }}"
                         @if($i === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async"
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    @if($isLast && $extraCount > 0)
                        <div class="absolute inset-0 bg-black/55 flex flex-col items-center justify-center text-white backdrop-blur-[1px]">
                            <span class="material-symbols-outlined text-3xl mb-1" style="font-variation-settings:'FILL' 1">photo_library</span>
                            <span class="text-2xl font-bold">+{{ $extraCount }}</span>
                            <span class="text-xs font-medium mt-1 opacity-80">more photos</span>
                        </div>
                    @else
                        <div class="absolute inset-0 bg-black/0 group-hover:bg-black/10 transition-colors duration-300"></div>
                    @endif
                </div>
            @endforeach
        </div>

        @if($totalImages > 5)
        <div class="flex justify-end mt-2">
            <button @click="open = true; current = 0"
                class="flex items-center gap-2 text-sm font-bold text-slate-700 border border-slate-300 bg-white hover:bg-slate-50 px-4 py-2 rounded-xl shadow-sm transition-all">
                <span class="material-symbols-outlined text-[18px]">grid_view</span>
                View all {{ $totalImages }} photos
            </button>
        </div>
        @endif
    @endif

    @if($totalImages > 0 && count($instagramEmbeds))
        @include('listing.partials._instagram-embeds', ['embeds' => $instagramEmbeds, 'wrapperClass' => 'mt-6'])
    @endif

    {{-- Fullscreen Gallery Lightbox --}}
    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         role="dialog" aria-modal="true" aria-label="Photo gallery"
         class="fixed inset-0 z-[60] flex flex-col overflow-hidden">

        <div class="absolute inset-0 z-0" @click="open = false">
            @foreach($images as $idx => $image)
                <div x-show="current === {{ $idx }}"
                     x-transition:enter="transition-opacity ease-out duration-500" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                     class="absolute inset-0"
                     style="background-image: url('{{ $image->url }}'); background-size: cover; background-position: center; filter: blur(28px) saturate(1.4); transform: scale(1.15);"></div>
            @endforeach
            <div class="absolute inset-0 bg-black/65"></div>
            <div class="absolute inset-0" style="background: radial-gradient(ellipse at center, transparent 40%, rgba(0,0,0,0.7) 100%);"></div>
        </div>

        <div class="relative z-20 flex items-center justify-between px-5 py-3 flex-shrink-0"
             style="background: rgba(0,0,0,0.25); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255,255,255,0.08);">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg overflow-hidden border border-white/20 flex-shrink-0">
                    @if($images->first())
                        <img src="{{ $images->first()->url }}" alt="" loading="lazy" decoding="async" class="w-full h-full object-cover opacity-70">
                    @endif
                </div>
                <div>
                    <p class="text-white font-bold text-sm leading-none truncate max-w-[220px]">{{ $listing->title }}</p>
                    <p class="text-white/50 text-xs mt-0.5">
                        <span class="text-white/80 font-bold" x-text="current + 1"></span>
                        <span> of {{ $totalImages }} photos</span>
                    </p>
                </div>
            </div>
            <button type="button" @click="open = false" aria-label="Close gallery"
                class="w-9 h-9 rounded-full flex items-center justify-center text-white/70 hover:text-white transition-colors"
                style="background: rgba(255,255,255,0.1); backdrop-filter: blur(4px);">
                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">close</span>
            </button>
        </div>

        <div class="relative z-10 flex-1 flex items-center justify-center min-h-0 px-16 py-4" @click.self="open = false">
            @foreach($images as $idx => $image)
                {{-- Lazy: the lightbox is hidden until opened, so none of these
                     full-size photos should download with the page. --}}
                <img x-show="current === {{ $idx }}"
                     src="{{ $image->url }}" alt="{{ $altFor($image, $idx) }}" loading="lazy" decoding="async"
                     class="max-w-full max-h-full object-contain select-none"
                     style="border-radius: 12px; box-shadow: 0 32px 80px rgba(0,0,0,0.7), 0 0 0 1px rgba(255,255,255,0.06);"
                     x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-[0.96]" x-transition:enter-end="opacity-100 scale-100">
            @endforeach
            <button type="button" aria-label="Previous photo" @click="current = current > 0 ? current - 1 : {{ $totalImages - 1 }}"
                class="absolute left-3 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full text-white flex items-center justify-center transition-all duration-200 group"
                style="background: rgba(255,255,255,0.12); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.15);">
                <span class="material-symbols-outlined text-[26px] group-hover:scale-110 transition-transform" aria-hidden="true">chevron_left</span>
            </button>
            <button type="button" aria-label="Next photo" @click="current = current < {{ $totalImages - 1 }} ? current + 1 : 0"
                class="absolute right-3 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full text-white flex items-center justify-center transition-all duration-200 group"
                style="background: rgba(255,255,255,0.12); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.15);">
                <span class="material-symbols-outlined text-[26px] group-hover:scale-110 transition-transform" aria-hidden="true">chevron_right</span>
            </button>
        </div>

        <div class="relative z-20 flex-shrink-0 px-4 py-3"
             style="background: rgba(0,0,0,0.30); backdrop-filter: blur(12px); border-top: 1px solid rgba(255,255,255,0.08);">
            <div class="flex gap-2 justify-center overflow-x-auto scrollbar-none">
                @foreach($images as $idx => $image)
                    <button type="button" @click="current = {{ $idx }}" aria-label="Show photo {{ $idx + 1 }} of {{ $totalImages }}"
                        :aria-current="current === {{ $idx }} ? 'true' : 'false'"
                        class="flex-shrink-0 w-16 h-11 rounded-lg overflow-hidden transition-all duration-200"
                        :class="current === {{ $idx }} ? 'ring-2 ring-white opacity-100 scale-105' : 'ring-1 ring-white/20 opacity-40 hover:opacity-75'">
                        <img src="{{ $image->url }}" alt="{{ $altFor($image, $idx) }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                    </button>
                @endforeach
            </div>
        </div>
    </div>
</div>
