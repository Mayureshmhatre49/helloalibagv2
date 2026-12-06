{{-- Phone-only bottom bar, at most three actions. Params: $barLabel (left text),
     $barPrice (optional number) + $barPriceUnit, $barCta (button label),
     $barCtaHref (optional; default scrolls to the enquiry card). --}}
<div class="lg:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-slate-200 px-4 py-3 z-40 shadow-[0_-4px_24px_rgba(0,0,0,0.08)]">
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
            @if(! empty($barPrice))
                <span class="text-lg font-extrabold text-slate-900">₹{{ number_format((float) $barPrice) }}</span>
                @if(! empty($barPriceUnit))<span class="text-xs text-slate-500">{{ $barPriceUnit }}</span>@endif
            @else
                <span class="text-sm font-semibold text-slate-700">{{ $barLabel ?? '' }}</span>
            @endif
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
            @if($telHref)
                <a href="{{ $telHref }}" data-lead="call" data-lead-id="{{ $listing->id }}" aria-label="Call" class="flex items-center justify-center w-11 h-11 rounded-xl bg-primary/10 text-primary">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">call</span>
                </a>
            @endif
            @if($waHref)
                <a href="{{ $waHref }}" data-lead="whatsapp" data-lead-id="{{ $listing->id }}" target="_blank" rel="noopener" aria-label="WhatsApp"
                   class="flex items-center justify-center w-11 h-11 rounded-xl bg-[#25D366]/10 text-[#25D366]">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">chat</span>
                </a>
            @endif
            @if(! empty($barCtaHref))
                <a href="{{ $barCtaHref }}" target="_blank" rel="noopener" class="bg-slate-900 text-white font-bold px-5 py-2.5 rounded-xl text-sm">{{ $barCta }}</a>
            @else
                <button type="button" onclick="document.getElementById('inquiry-section').scrollIntoView({behavior: 'smooth'})"
                        class="bg-slate-900 text-white font-bold px-5 py-2.5 rounded-xl text-sm">{{ $barCta ?? 'Enquire' }}</button>
            @endif
        </div>
    </div>
</div>
