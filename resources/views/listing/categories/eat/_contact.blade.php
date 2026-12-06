                <div class="bg-white rounded-2xl border border-slate-200 shadow-xl shadow-slate-200/50 p-6">

                    {{-- Today's status, hours and cost for two: what diners check first --}}
                    <div class="mb-4 pb-4 border-b border-slate-100 space-y-1.5">
                        @if($status)
                            <p class="font-bold {{ $status['open'] ? 'text-emerald-600' : 'text-red-600' }}">{{ $status['text'] }}</p>
                        @endif
                        @if($hoursDisplay)
                            <p class="text-sm text-slate-600 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-slate-400" aria-hidden="true">schedule</span>
                                {{ $hoursDisplay }}@if(count($closedOn)) · closed {{ implode(', ', array_map(fn($d) => $dayLabels[$d] ?? $d, $closedOn)) }}@endif
                            </p>
                        @endif
                        @if($avgCostForTwo)
                            <p class="text-2xl font-extrabold text-slate-900 pt-1">₹{{ number_format((float) $avgCostForTwo) }} <span class="text-sm font-normal text-slate-500">for two (approx.)</span></p>
                        @endif
                        @if($avgRating > 0)
                            <p class="flex items-center gap-1 text-sm">
                                <span class="material-symbols-outlined text-amber-400 text-[14px]" style="font-variation-settings:'FILL' 1" aria-hidden="true">star</span>
                                <span class="font-bold text-slate-800">{{ $avgRating }}</span>
                                <span class="text-slate-500">· {{ $reviewCount }} {{ Str::plural('review', $reviewCount) }}</span>
                            </p>
                        @endif
                    </div>

                    {{-- Direct contact: guests book with the restaurant themselves --}}
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-3">Contact the restaurant</p>
                    <div class="space-y-2.5">
                        @if($listing->phone)
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $listing->phone) }}" data-lead="call" data-lead-id="{{ $listing->id }}"
                               class="w-full flex items-center justify-center gap-2 bg-slate-900 hover:bg-slate-800 text-white py-3 rounded-xl text-sm font-bold transition-colors shadow-md">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">call</span>
                                Call {{ $listing->phone }}
                            </a>
                        @endif
                        @if($waHref)
                            <a href="{{ $waHref }}" data-lead="whatsapp" data-lead-id="{{ $listing->id }}"
                               target="_blank" rel="noopener"
                               class="w-full flex items-center justify-center gap-2 bg-[#25D366]/10 text-[#128C4A] hover:bg-[#25D366]/20 py-3 rounded-xl text-sm font-bold transition-colors">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chat</span>
                                WhatsApp
                            </a>
                        @endif
                        <a href="{{ $mapsUrl }}" target="_blank" rel="noopener"
                           class="w-full flex items-center justify-center gap-2 border border-slate-200 text-slate-700 hover:bg-slate-50 py-3 rounded-xl text-sm font-bold transition-colors">
                            <span class="material-symbols-outlined text-[18px] text-primary" aria-hidden="true">directions</span>
                            Get Directions
                        </a>
                        @if($listing->email)
                            <a href="mailto:{{ $listing->email }}"
                               class="w-full flex items-center justify-center gap-2 border border-slate-200 text-slate-700 hover:bg-slate-50 py-3 rounded-xl text-sm font-bold transition-colors">
                                <span class="material-symbols-outlined text-[18px] text-primary" aria-hidden="true">mail</span>
                                Email
                            </a>
                        @endif
                    </div>

                    @if($listing->address)
                        <p class="flex items-start gap-1.5 text-xs text-slate-600 mt-4">
                            <span class="material-symbols-outlined text-[16px] text-slate-400 flex-shrink-0" aria-hidden="true">location_on</span>
                            <span>{{ $listing->address }}{{ $listing->area ? ', ' . $listing->area->name : '' }}, Alibaug</span>
                        </p>
                    @endif

                    <p class="flex items-start gap-1.5 text-[11px] text-slate-500 mt-3 leading-snug">
                        <span class="material-symbols-outlined text-[13px] mt-0.5 flex-shrink-0" aria-hidden="true">info</span>
                        @if($resvPolicy === 'required' || $resvPolicy === 'recommended')
                            Booking ahead is {{ $resvPolicy }}. Call the restaurant directly to reserve a table.
                        @else
                            Book or ask questions directly with the restaurant.
                        @endif
                    </p>
                </div>

