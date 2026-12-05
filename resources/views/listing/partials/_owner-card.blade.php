{{--
    "Listed by" card for the listing sidebar.
    Listings the Hello Alibaug team added (still owned by an admin and not
    verified) show a team card with a "Claim this business" link instead of
    the admin's personal name.
--}}
@if($listing->isClaimable())
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-3">Listed by</p>
        <div class="flex items-center gap-3 mb-4">
            <div class="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-primary" aria-hidden="true">auto_awesome</span>
            </div>
            <div class="flex-1 min-w-0">
                <p class="font-bold text-slate-900 text-sm">Hello Alibaug team</p>
                <p class="text-xs text-slate-500">Curated from public information</p>
            </div>
        </div>
        <div class="border-t border-slate-100 pt-4">
            <p class="text-sm font-bold text-slate-900 mb-1">Own or manage this business?</p>
            <p class="text-xs text-slate-500 mb-3">Claim it for free to add photos, update details and get enquiries directly.</p>
            <a href="{{ route('listing.claim', $listing) }}" rel="nofollow"
               class="w-full inline-flex items-center justify-center gap-2 border border-primary text-primary font-bold text-sm px-4 py-2.5 rounded-xl hover:bg-primary hover:text-white transition-colors">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">storefront</span> Claim this business
            </a>
        </div>
    </div>
@else
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-3">Listed by</p>
        <div class="flex items-center gap-3">
            <img src="{{ $listing->creator->getAvatarUrl() }}" alt="{{ $listing->creator->name }}" loading="lazy" decoding="async"
                 class="w-12 h-12 rounded-full object-cover border-2 border-white shadow">
            <div class="flex-1 min-w-0">
                <p class="font-bold text-slate-900 text-sm truncate">{{ $listing->creator->name }}</p>
                <p class="text-xs text-slate-500">Member since {{ $listing->creator->created_at->format('M Y') }}</p>
            </div>
            @if($listing->is_verified)
                <span class="material-symbols-outlined text-primary text-[20px]" title="Verified listing" role="img" aria-label="Verified listing"
                      style="font-variation-settings:'FILL' 1">verified</span>
            @endif
        </div>
    </div>
@endif
