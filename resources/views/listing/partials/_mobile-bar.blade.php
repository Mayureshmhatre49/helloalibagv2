{{-- Mobile sticky bottom bar --}}
<div class="lg:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-slate-200 px-3 sm:px-4 py-3 z-40 shadow-[0_-4px_24px_rgba(0,0,0,0.08)] pb-[calc(0.75rem+env(safe-area-inset-bottom))]">
    <div class="flex items-center gap-2 sm:gap-3">
        <div class="min-w-0 flex-1">
            @if($listing->price)
                <div class="flex items-baseline gap-1 min-w-0">
                    <span class="text-lg font-bold text-slate-900 whitespace-nowrap">₹{{ number_format($listing->price) }}</span>
                    @if($priceLabel)
                        <span class="text-xs text-slate-500 truncate">{{ $priceLabel }}</span>
                    @endif
                </div>
            @else
                <span class="text-sm font-semibold text-slate-700 truncate block">{{ $mobileBarLabel ?? 'Contact for pricing' }}</span>
            @endif
            @if($avgRating > 0)
                <div class="flex items-center gap-0.5 mt-0.5">
                    <span class="material-symbols-outlined text-amber-400 text-[12px]" style="font-variation-settings:'FILL' 1" aria-hidden="true">star</span>
                    <span class="text-xs font-bold text-slate-700">{{ $avgRating }}</span>
                    <span class="text-xs text-slate-500">({{ $reviewCount }})</span>
                </div>
            @endif
        </div>
        <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
            @if($listing->phone)
                <a href="tel:{{ $listing->phone }}" aria-label="Call"
                   class="flex items-center justify-center w-11 h-11 rounded-xl bg-primary/10 text-primary hover:bg-primary/20 transition-colors flex-shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">call</span>
                </a>
            @endif
            @if($listing->whatsapp)
                <a href="https://wa.me/91{{ $listing->whatsapp }}?text={{ urlencode('Hi, I\'m interested in ' . $listing->title) }}"
                   target="_blank" aria-label="WhatsApp"
                   class="flex items-center justify-center w-11 h-11 rounded-xl bg-[#25D366]/10 text-[#25D366] hover:bg-[#25D366]/20 transition-colors flex-shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">chat</span>
                </a>
            @endif
            @if(! empty($mobileCtaHref))
                <a href="{{ $mobileCtaHref }}" target="_blank" rel="noopener"
                   class="bg-primary hover:bg-primary/90 text-white font-bold px-4 sm:px-5 py-2.5 rounded-xl text-sm transition-colors shadow-sm shadow-primary/20 whitespace-nowrap">
                    {{ $mobileCta ?? 'Enquire Now' }}
                </a>
            @else
                <button onclick="document.getElementById('inquiry-section').scrollIntoView({behavior: 'smooth'})"
                        class="bg-primary hover:bg-primary/90 text-white font-bold px-4 sm:px-5 py-2.5 rounded-xl text-sm transition-colors shadow-sm shadow-primary/20 whitespace-nowrap">
                    {{ $mobileCta ?? 'Enquire Now' }}
                </button>
            @endif
        </div>
    </div>
</div>
