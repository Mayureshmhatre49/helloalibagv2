{{-- Directions, Call, WhatsApp and order/reserve links (end of the overview). --}}
    @php
        $hasAnyPlatformUrl = false;
        foreach ($quickPlatformOrder as $pk) {
            if (in_array($pk, $activePlatforms) && ($urlMap[$platformDefs[$pk]['url_key'] ?? ''] ?? '')) {
                $hasAnyPlatformUrl = true; break;
            }
        }
    @endphp
    <div class="mt-6">
        <div class="flex flex-wrap gap-2.5">
            {{-- Primary: Directions --}}
            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener"
               class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary text-white font-bold text-sm hover:bg-primary/90 transition-colors shadow-sm shadow-primary/20">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">directions</span>
                Get Directions
            </a>

            {{-- Call --}}
            @if($listing->phone)
                <a href="{{ $telHref }}" data-lead="call" data-lead-id="{{ $listing->id }}"
                   class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 font-bold text-sm hover:bg-slate-200 transition-colors">
                    <span class="material-symbols-outlined text-[18px] text-primary" aria-hidden="true">call</span>
                    Call Now
                </a>
            @endif

            {{-- WhatsApp --}}
            @if($waHref)
                <a href="{{ $waHref }}" data-lead="whatsapp" data-lead-id="{{ $listing->id }}" rel="noopener"
                   target="_blank"
                   class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#25D366]/10 text-[#25D366] font-bold text-sm hover:bg-[#25D366]/20 transition-colors">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chat</span>
                    WhatsApp
                </a>
            @endif

            {{-- Platform order links --}}
            @foreach($quickPlatformOrder as $pk)
                @if(in_array($pk, $activePlatforms) && isset($platformDefs[$pk]))
                    @php
                        $qpd = $platformDefs[$pk];
                        $qurl = $urlMap[$qpd['url_key']] ?? '';
                        $qact = $quickPlatformActions[$pk] ?? 'View';
                    @endphp
                    @if($qurl)
                        <a href="{{ $qurl }}" target="_blank" rel="noopener"
                           class="flex items-center gap-2 px-4 py-2.5 rounded-xl font-bold text-sm transition-colors border"
                           style="background-color: {{ $qpd['bg'] }}; color: {{ $qpd['text'] }}; border-color: {{ $qpd['color'] }}30;">
                            <span class="w-4 h-4 rounded flex items-center justify-center text-white text-[9px] font-black flex-shrink-0"
                                  style="background-color: {{ $qpd['color'] }}">{{ strtoupper(substr($qpd['label'], 0, 1)) }}</span>
                            {{ $qact }} on {{ $qpd['label'] }}
                        </a>
                    @endif
                @endif
            @endforeach
        </div>
    </div>
