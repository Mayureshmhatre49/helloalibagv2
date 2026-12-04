{{--
  Shared sidebar partial.
  Variables:
    $sidebarCtaLabel  — primary button label (default "Send Inquiry")
    $sidebarShowDates — bool, show check-in/out date pickers
    $sidebarDateLabel — label for first date (default "Check-in")
    $sidebarDate2Label — label for second date (default "Check-out")
    $sidebarShowGuests — bool, show guests field
    $sidebarGuestsLabel — label (default "Number of guests")
    $sidebarShowQuote  — bool, show "Request a Quote" style layout
    $sidebarExtra      — additional blade slot included above inquiry form
--}}
@php
    $sidebarCtaLabel   = $sidebarCtaLabel   ?? 'Send Inquiry';
    $sidebarShowDates  = $sidebarShowDates  ?? false;
    $sidebarDateLabel  = $sidebarDateLabel  ?? 'Check-in';
    $sidebarDate2Label = $sidebarDate2Label ?? 'Check-out';
    $sidebarShowGuests = $sidebarShowGuests ?? false;
    $sidebarGuestsLabel = $sidebarGuestsLabel ?? 'Number of guests';
@endphp

<aside class="lg:w-[360px] flex-shrink-0" id="inquiry-section">
    <div class="lg:sticky lg:top-24 space-y-4">

        {{-- Price + CTA Card --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl shadow-slate-200/50 p-6">

            {{-- Price --}}
            @if($listing->price)
                <div class="mb-4 pb-4 border-b border-slate-100">
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-3xl font-bold text-slate-900">₹{{ number_format($listing->price) }}</span>
                        @if($priceLabel)
                            <span class="text-slate-500 text-sm">{{ $priceLabel }}</span>
                        @endif
                    </div>
                    @if($avgRating > 0)
                        <div class="flex items-center gap-1 mt-1">
                            <span class="material-symbols-outlined text-amber-400 text-[14px]" style="font-variation-settings:'FILL' 1">star</span>
                            <span class="text-sm font-bold text-slate-800">{{ $avgRating }}</span>
                            <span class="text-sm text-slate-500">· {{ $reviewCount }} {{ Str::plural('review', $reviewCount) }}</span>
                        </div>
                    @endif
                </div>
            @else
                <div class="mb-4 pb-4 border-b border-slate-100">
                    <p class="text-lg font-semibold text-slate-700">Contact for pricing</p>
                    @if($avgRating > 0)
                        <div class="flex items-center gap-1 mt-1">
                            <span class="material-symbols-outlined text-amber-400 text-[14px]" style="font-variation-settings:'FILL' 1">star</span>
                            <span class="text-sm font-bold text-slate-800">{{ $avgRating }}</span>
                            <span class="text-sm text-slate-500">· {{ $reviewCount }} {{ Str::plural('review', $reviewCount) }}</span>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Extra slot (e.g. quick stats for eat, capacity for events) --}}
            @isset($sidebarTopSlot)
                {!! $sidebarTopSlot !!}
            @endisset

            {{-- Contact Buttons --}}
            <div class="space-y-2.5 mb-5">
                @if($listing->phone)
                    <a href="tel:{{ $listing->phone }}"
                       class="flex items-center justify-center gap-2 w-full bg-white border-2 border-primary text-primary py-3 rounded-xl font-bold text-sm hover:bg-primary/5 transition-colors shadow-sm">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">call</span>
                        Call Now
                    </a>
                @endif
                @if($listing->whatsapp)
                    <a href="https://wa.me/91{{ $listing->whatsapp }}?text={{ urlencode('Hi, I\'m interested in ' . $listing->title . ' – ' . url()->current()) }}"
                       target="_blank"
                       class="flex items-center justify-center gap-2 w-full bg-white border-2 border-[#25D366] text-[#25D366] py-3 rounded-xl font-bold text-sm hover:bg-[#25D366]/5 transition-colors shadow-sm">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">chat</span>
                        Chat on WhatsApp
                    </a>
                @endif
                @if($listing->email && !$listing->phone && !$listing->whatsapp)
                    <a href="mailto:{{ $listing->email }}"
                       class="flex items-center justify-center gap-2 w-full bg-white border-2 border-slate-200 text-slate-700 py-3 rounded-xl font-bold text-sm hover:border-primary hover:text-primary transition-colors">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">mail</span>
                        Send Email
                    </a>
                @endif
            </div>

            {{-- Divider --}}
            <div class="relative flex items-center gap-3 mb-3">
                <div class="flex-1 h-px bg-slate-100"></div>
                <span class="text-xs text-slate-500 font-medium">or send an inquiry</span>
                <div class="flex-1 h-px bg-slate-100"></div>
            </div>

            {{-- Inquiry disclaimer — placed above the form so users understand the flow before filling it --}}
            <p class="flex items-start gap-1.5 text-[11px] text-slate-500 mb-4 leading-snug bg-slate-50 rounded-lg px-3 py-2.5 border border-slate-100">
                <span class="material-symbols-outlined text-[13px] mt-0.5 flex-shrink-0" aria-hidden="true">info</span>
                This sends an inquiry request. The owner will confirm availability and contact you directly. Payment is arranged with the property.
            </p>

            {{-- Inquiry Form --}}
            @include('listing.partials._inquiry-errors')
            <form method="POST" action="{{ route('listing.inquiry.store', $listing) }}" class="space-y-2.5">
                @csrf
                <div>
                    <label for="inquiry-name" class="sr-only">Your name (required)</label>
                    <input type="text" id="inquiry-name" name="name" value="{{ auth()->user()->name ?? old('name') }}" required
                           placeholder="Your name *"
                           class="w-full border {{ $errors->has('name') ? 'border-red-300 focus:ring-red-200 focus:border-red-400' : 'border-slate-200 focus:ring-primary/20 focus:border-primary' }} rounded-xl px-3.5 py-2.5 text-sm text-slate-800 focus:ring-2 outline-none placeholder:text-slate-500 bg-slate-50/50">
                    @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="inquiry-email" class="sr-only">Email address (required)</label>
                    <input type="email" id="inquiry-email" name="email" value="{{ auth()->user()->email ?? old('email') }}" required
                           placeholder="Email address *"
                           class="w-full border {{ $errors->has('email') ? 'border-red-300 focus:ring-red-200 focus:border-red-400' : 'border-slate-200 focus:ring-primary/20 focus:border-primary' }} rounded-xl px-3.5 py-2.5 text-sm text-slate-800 focus:ring-2 outline-none placeholder:text-slate-500 bg-slate-50/50">
                    @error('email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="inquiry-phone" class="sr-only">Phone number</label>
                    <input type="tel" id="inquiry-phone" name="phone" value="{{ old('phone') }}"
                           placeholder="Phone number"
                           class="w-full border {{ $errors->has('phone') ? 'border-red-300 focus:ring-red-200 focus:border-red-400' : 'border-slate-200 focus:ring-primary/20 focus:border-primary' }} rounded-xl px-3.5 py-2.5 text-sm text-slate-800 focus:ring-2 outline-none placeholder:text-slate-500 bg-slate-50/50">
                    @error('phone')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                @if($sidebarShowDates)
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="inquiry-check-in" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mb-1 px-1">{{ $sidebarDateLabel }}</label>
                            <input type="date" id="inquiry-check-in" name="check_in" value="{{ old('check_in') }}"
                                   class="w-full border {{ $errors->has('check_in') ? 'border-red-300' : 'border-slate-200' }} rounded-xl px-3 py-2.5 text-sm text-slate-700 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none bg-slate-50/50">
                            @error('check_in')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="inquiry-check-out" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mb-1 px-1">{{ $sidebarDate2Label }}</label>
                            <input type="date" id="inquiry-check-out" name="check_out" value="{{ old('check_out') }}"
                                   class="w-full border {{ $errors->has('check_out') ? 'border-red-300' : 'border-slate-200' }} rounded-xl px-3 py-2.5 text-sm text-slate-700 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none bg-slate-50/50">
                            @error('check_out')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                @endif

                @if($sidebarShowGuests)
                    <div>
                        <label for="inquiry-guests" class="sr-only">{{ $sidebarGuestsLabel }}</label>
                        <input type="number" id="inquiry-guests" name="guests" min="1" max="50" value="{{ old('guests') }}"
                               placeholder="{{ $sidebarGuestsLabel }}"
                               class="w-full border {{ $errors->has('guests') ? 'border-red-300' : 'border-slate-200' }} rounded-xl px-3.5 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none placeholder:text-slate-500 bg-slate-50/50">
                        @error('guests')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                @endif

                <div>
                    <label for="inquiry-message" class="sr-only">Message (required, at least 10 characters)</label>
                    <textarea id="inquiry-message" name="message" rows="3" required minlength="10" maxlength="2000"
                              placeholder="Tell us what you're looking for... * (min. 10 characters)"
                              class="w-full border {{ $errors->has('message') ? 'border-red-300 focus:ring-red-200 focus:border-red-400' : 'border-slate-200 focus:ring-primary/20 focus:border-primary' }} rounded-xl px-3.5 py-2.5 text-sm text-slate-800 focus:ring-2 outline-none resize-none placeholder:text-slate-500 bg-slate-50/50">{{ old('message') }}</textarea>
                    @error('message')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <x-turnstile />
                <button type="submit"
                        class="w-full bg-slate-900 hover:bg-slate-800 text-white py-3 rounded-xl text-sm font-bold transition-colors shadow-md">
                    {{ $sidebarCtaLabel }}
                </button>
            </form>

            <p class="flex items-start gap-1.5 text-[11px] text-slate-500 mt-3 leading-snug">
                <span class="material-symbols-outlined text-[13px] mt-0.5 flex-shrink-0" aria-hidden="true">schedule</span>
                Owners typically respond within 24 hours.
            </p>

            {{-- Trust signals --}}
            <div class="mt-4 pt-4 border-t border-slate-100 grid {{ $listing->is_verified ? 'grid-cols-3' : 'grid-cols-2' }} gap-2 text-center">
                @if($listing->is_verified)
                <div>
                    <span class="material-symbols-outlined text-primary text-[20px] block mb-0.5" aria-hidden="true">verified</span>
                    <p class="text-[10px] text-slate-500 leading-tight">Verified<br>Listing</p>
                </div>
                @endif
                <div>
                    <span class="material-symbols-outlined text-primary text-[20px] block mb-0.5" aria-hidden="true">lock</span>
                    <p class="text-[10px] text-slate-500 leading-tight">Secure<br>Inquiry</p>
                </div>
                <div>
                    <span class="material-symbols-outlined text-primary text-[20px] block mb-0.5" aria-hidden="true">support_agent</span>
                    <p class="text-[10px] text-slate-500 leading-tight">Local<br>Support</p>
                </div>
            </div>
        </div>

        {{-- Live Alibaug Weather --}}
        <x-weather-widget variant="inline" />

        {{-- Owner Card --}}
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

    </div>
</aside>
