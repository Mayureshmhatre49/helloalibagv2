{{-- Title block. Params: $chips [['icon','label']], $talkLabel (strip heading),
     optional $statusLine ['open' => bool|null, 'text' => string]. --}}
<h1 class="font-serif text-3xl sm:text-4xl font-bold text-slate-900 leading-tight">{{ $listing->title }}</h1>
<p class="text-sm text-slate-500 mt-1.5">
    {{ $listing->area?->name ? $listing->area->name . ', ' : '' }}Alibaug, Maharashtra
</p>

<div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-3 text-sm">
    @if($avgRating > 0)
        <span class="inline-flex items-center gap-1">
            <span class="material-symbols-outlined text-amber-400 text-[18px]" style="font-variation-settings:'FILL' 1" aria-hidden="true">star</span>
            <span class="font-bold text-slate-900">{{ $avgRating }}</span><span class="text-slate-400">/5</span>
        </span>
        <a href="#guest-reviews" class="text-primary font-semibold hover:underline">{{ $reviewCount }} {{ Str::plural('review', $reviewCount) }}</a>
    @else
        <span class="inline-flex items-center bg-slate-100 text-slate-600 px-2.5 py-0.5 rounded-full text-xs font-medium">New on Hello Alibaug</span>
    @endif
    @if(! empty($statusLine))
        <span class="font-semibold {{ $statusLine['open'] === true ? 'text-emerald-600' : ($statusLine['open'] === false ? 'text-red-600' : 'text-slate-600') }}">{{ $statusLine['text'] }}</span>
    @endif
</div>

{{-- When the page was checked and last changed, so visitors can judge how current it is. --}}
<p class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-2 text-xs text-slate-500">
    @if($listing->is_verified && $listing->verified_at)
        <span class="inline-flex items-center gap-1 text-primary font-semibold">
            <span class="material-symbols-outlined text-[15px]" style="font-variation-settings:'FILL' 1" aria-hidden="true">verified</span>
            Verified by Hello Alibaug on {{ $listing->verified_at->timezone('Asia/Kolkata')->format('j M Y') }}
        </span>
    @endif
    @if($listing->updated_at)
        <span>Details last updated {{ $listing->updated_at->timezone('Asia/Kolkata')->format('j M Y') }}</span>
    @endif
</p>

@if(! empty($chips))
    <div class="flex flex-wrap gap-2.5 mt-5">
        @foreach($chips as $chip)
            <span class="inline-flex items-center gap-2 border border-slate-200 rounded-lg px-3 py-2 text-sm text-slate-700">
                <span class="material-symbols-outlined text-[18px] text-slate-500" aria-hidden="true">{{ $chip['icon'] }}</span>
                {{ $chip['label'] }}
            </span>
        @endforeach
    </div>
@endif

@if($listing->amenities->isNotEmpty() && ($showHighlights ?? true))
    <div class="flex flex-wrap items-start gap-x-6 gap-y-4 mt-6">
        @foreach($listing->amenities->take(5) as $amenity)
            <div class="flex flex-col items-center text-center w-16">
                <span class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center mb-1.5">
                    <span class="material-symbols-outlined text-slate-700 text-[20px]" aria-hidden="true">{{ $amenity->icon }}</span>
                </span>
                <span class="text-xs text-slate-600 leading-tight">{{ $amenity->name }}</span>
            </div>
        @endforeach
        @if($listing->amenities->count() > 5)
            <a href="#features" class="self-center text-sm font-semibold text-primary hover:underline">+{{ $listing->amenities->count() - 5 }} more</a>
        @endif
    </div>
@endif

@if(($telHref || $waHref) && ($talkLabel ?? null))
    <div class="mt-7 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-sky-50 border border-sky-100 rounded-xl px-4 py-3.5">
        <p class="flex items-center gap-2 text-slate-800 font-semibold">
            <span class="material-symbols-outlined text-[20px] text-slate-600" aria-hidden="true">support_agent</span>
            {{ $talkLabel }}
        </p>
        <div class="flex gap-2">
            @if($telHref)
                <a href="{{ $telHref }}" data-lead="call" data-lead-id="{{ $listing->id }}" class="inline-flex items-center gap-1.5 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold px-4 py-2 rounded-lg transition-colors">
                    <span class="material-symbols-outlined text-[17px]" aria-hidden="true">call</span> Call
                </a>
            @endif
            @if($waHref)
                <a href="{{ $waHref }}" data-lead="whatsapp" data-lead-id="{{ $listing->id }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-1.5 bg-[#25D366] hover:bg-[#1db954] text-white text-sm font-semibold px-4 py-2 rounded-lg transition-colors">
                    <span class="material-symbols-outlined text-[17px]" aria-hidden="true">chat</span> WhatsApp
                </a>
            @endif
        </div>
    </div>
@endif

<x-listing-tags :listing="$listing" class="mt-5" />
