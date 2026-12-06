            @if($hasDiningPanel)
                <section id="dining-info" class="border-t border-slate-200 pt-8 space-y-6">
                    <h2 class="font-serif text-2xl font-bold text-slate-900 flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary" aria-hidden="true">restaurant</span>
                        Dining Info
                    </h2>

                    {{-- Hours, reservation policy, closed days --}}
                    @if($opensAt || $closesAt || $resvPolicy || count($closedOn))
                        <div class="flex flex-wrap gap-3 text-sm">
                            @if($hoursDisplay)
                                <span class="inline-flex items-center gap-1.5 bg-slate-100 rounded-full px-3 py-1.5 font-medium text-slate-700">
                                    <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">schedule</span>
                                    {{ $hoursDisplay }}
                                </span>
                            @endif
                            @if($resvPolicy)
                                <span class="inline-flex items-center gap-1.5 bg-slate-100 rounded-full px-3 py-1.5 font-medium text-slate-700">
                                    <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">event_available</span>
                                    {{ $resvLabels[$resvPolicy] ?? $resvPolicy }}
                                </span>
                            @endif
                            @if(count($closedOn))
                                <span class="inline-flex items-center gap-1.5 bg-red-50 border border-red-100 rounded-full px-3 py-1.5 font-medium text-red-700">
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">event_busy</span>
                                    Closed: {{ implode(', ', array_map(fn($d) => $dayLabels[$d] ?? $d, $closedOn)) }}
                                </span>
                            @endif
                        </div>
                    @endif

                    {{-- Dining Options --}}
                    @if(count($diningOpts))
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-2.5">Order / Dine Options</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach($diningOpts as $opt)
                                    @if(isset($diningOptLabels[$opt]))
                                        <span class="inline-flex items-center gap-1.5 bg-primary/10 text-primary rounded-xl px-3 py-1.5 text-sm font-semibold">
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">{{ $diningOptLabels[$opt][0] }}</span>
                                            {{ $diningOptLabels[$opt][1] }}
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Specialty & Vibe --}}
                    @if(count($specialties) || count($vibes))
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            @if(count($specialties))
                                <div>
                                    <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-2.5">Specialty</p>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($specialties as $sp)
                                            @if(isset($specialtyLabels[$sp]))
                                                <span class="inline-flex items-center gap-1 bg-amber-50 border border-amber-100 text-amber-800 rounded-full px-3 py-1 text-xs font-bold">
                                                    <span class="material-symbols-outlined text-[13px]" aria-hidden="true">restaurant_menu</span>
                                                    {{ $specialtyLabels[$sp] }}
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            @if(count($vibes))
                                <div>
                                    <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-2.5">Vibe</p>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($vibes as $vb)
                                            @if(isset($vibeLabels[$vb]))
                                                <span class="inline-flex items-center gap-1.5 bg-violet-50 border border-violet-100 text-violet-800 rounded-full px-3 py-1 text-xs font-bold">
                                                    <span class="material-symbols-outlined text-[13px]" aria-hidden="true">{{ $vibeLabels[$vb][0] }}</span>
                                                    {{ $vibeLabels[$vb][1] }}
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Facilities & Atmosphere --}}
                    @if(count($diningFacil))
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-2.5">Facilities &amp; Atmosphere</p>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                @foreach($diningFacil as $fac)
                                    @if(isset($facilityLabels[$fac]))
                                        <div class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-100 bg-slate-50/60">
                                            <span class="material-symbols-outlined text-primary text-[20px] flex-shrink-0" aria-hidden="true">{{ $facilityLabels[$fac][0] }}</span>
                                            <span class="text-sm text-slate-700 font-medium leading-tight">{{ $facilityLabels[$fac][1] }}</span>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Must-Try Dishes --}}
                    @if($mustTry)
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-2.5">Must-Try Dishes</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach(array_filter(array_map('trim', explode(',', $mustTry))) as $dish)
                                    <span class="inline-flex items-center gap-1 bg-amber-50 border border-amber-200 text-amber-800 rounded-full px-3 py-1 text-sm font-semibold">
                                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">local_dining</span>
                                        {{ $dish }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Dietary Options + Payment Methods --}}
                    @if(count($dietaryOpts) || count($paymentMethods))
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            @if(count($dietaryOpts))
                                <div>
                                    <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-2.5">Dietary Options</p>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($dietaryOpts as $d)
                                            @if(isset($dietaryLabels[$d]))
                                                <span class="inline-flex items-center gap-1.5 bg-emerald-50 border border-emerald-100 text-emerald-800 rounded-full px-3 py-1 text-xs font-bold">
                                                    <span class="material-symbols-outlined text-[13px]" aria-hidden="true">{{ $dietaryLabels[$d][0] }}</span>
                                                    {{ $dietaryLabels[$d][1] }}
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            @if(count($paymentMethods))
                                <div>
                                    <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-2.5">Payment Accepted</p>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($paymentMethods as $pm)
                                            @if(isset($paymentLabels[$pm]))
                                                <span class="inline-flex items-center gap-1.5 bg-blue-50 border border-blue-100 text-blue-800 rounded-full px-3 py-1 text-xs font-bold">
                                                    <span class="material-symbols-outlined text-[13px]" aria-hidden="true">{{ $paymentLabels[$pm][0] }}</span>
                                                    {{ $paymentLabels[$pm][1] }}
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                </section>
            @endif
