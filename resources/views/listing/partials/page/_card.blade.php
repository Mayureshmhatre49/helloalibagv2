{{--
  Sticky enquiry card (desktop) — also where the phone bar's main button scrolls to.
  Params:
    $cardTitle, $cardSubtitle      heading (used when $cardPrice is empty)
    $cardPrice, $cardPriceUnit     e.g. 12000 / "per night"
    $cardPriceNote                 small line under the price
    $formDates   'none' | 'single' | 'range'
    $dateLabel, $date2Label        labels for the date fields
    $guestsLabel                   show a number field for people when set
    $messagePlaceholder, $ctaLabel, $cardNote
 
--}}
@php
    $formDates = $formDates ?? 'none';
    $labelClass = 'block text-[11px] font-semibold text-slate-600 mb-1 px-1';
    $recipientName = \App\Support\ListingName::short($listing->title);
    $field = fn ($name) => 'w-full border ' . ($errors->has($name) ? 'border-red-300 focus:ring-red-200 focus:border-red-400' : 'border-slate-200 focus:ring-primary/20 focus:border-primary') . ' rounded-xl px-3.5 py-2.5 text-sm text-slate-800 focus:ring-2 outline-none placeholder:text-slate-500';
@endphp
<aside class="w-full lg:w-[370px] flex-shrink-0 min-w-0 lg:mt-14" id="inquiry-section">
    <div class="lg:sticky lg:top-24 space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl shadow-slate-200/60 overflow-hidden">

            <div class="bg-amber-50/70 border-b border-amber-100 px-6 py-5">
                @if(! empty($cardPrice))
                    <p class="text-3xl font-extrabold text-slate-900 tracking-tight">
                        ₹{{ number_format((float) $cardPrice) }}
                        @if(! empty($cardPriceUnit))<span class="text-sm font-normal text-slate-500">{{ $cardPriceUnit }}</span>@endif
                    </p>
                    @if(! empty($cardPriceNote))<p class="text-xs text-slate-500 mt-1">{{ $cardPriceNote }}</p>@endif
                @else
                    <p class="text-lg font-bold text-slate-900">{{ $cardTitle ?? 'Send an enquiry' }}</p>
                    @if(! empty($cardSubtitle))<p class="text-sm text-slate-600 mt-0.5">{{ $cardSubtitle }}</p>@endif
                @endif
            </div>

            <div class="p-6">
                @include('listing.partials._inquiry-errors')
                <form method="POST" action="{{ route('listing.inquiry.store', $listing) }}" class="space-y-2.5">
                    @csrf
                    <label class="block">
                        <span class="{{ $labelClass }}">Your name <span class="text-red-500" aria-hidden="true">*</span></span>
                        <input type="text" name="name" value="{{ old('name', auth()->user()->name ?? '') }}" required autocomplete="name" class="{{ $field('name') }}">
                    </label>
                    @error('name')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
                    <label class="block">
                        <span class="{{ $labelClass }}">Email <span class="text-red-500" aria-hidden="true">*</span></span>
                        <input type="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}" required autocomplete="email" class="{{ $field('email') }}">
                    </label>
                    @error('email')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
                    <label class="block">
                        <span class="{{ $labelClass }}">Phone <span class="font-normal text-slate-500">(optional)</span></span>
                        <input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" class="{{ $field('phone') }}">
                    </label>
                    @error('phone')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror

                    @if($formDates !== 'none')
                        <div class="grid {{ $formDates === 'range' ? 'grid-cols-2' : 'grid-cols-1' }} gap-2.5">
                            <label class="block">
                                <span class="{{ $labelClass }}">{{ $dateLabel ?? 'Date' }}</span>
                                <input type="date" name="check_in" value="{{ old('check_in') }}" min="{{ date('Y-m-d') }}" class="{{ $field('check_in') }}">
                            </label>
                            @if($formDates === 'range')
                                <label class="block">
                                    <span class="{{ $labelClass }}">{{ $date2Label ?? 'Until' }}</span>
                                    <input type="date" name="check_out" value="{{ old('check_out') }}" min="{{ date('Y-m-d') }}" class="{{ $field('check_out') }}">
                                </label>
                            @endif
                        </div>
                        @error('check_in')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
                        @error('check_out')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
                    @endif

                    @if(! empty($guestsLabel))
                        <label class="block">
                            <span class="{{ $labelClass }}">{{ $guestsLabel }}</span>
                            <input type="number" name="guests" value="{{ old('guests') }}" min="1" max="5000" class="{{ $field('guests') }}">
                        </label>
                        @error('guests')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
                    @endif

                    <label class="block">
                        <span class="{{ $labelClass }}">Message <span class="text-red-500" aria-hidden="true">*</span></span>
                        <textarea name="message" rows="3" required minlength="10" maxlength="2000"
                                  placeholder="{{ rtrim($messagePlaceholder ?? 'Your questions or requirements…', ' *') }}"
                                  class="{{ $field('message') }} resize-none">{{ old('message') }}</textarea>
                    </label>
                    @error('message')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
                    <label class="flex items-start gap-2.5 px-1 pt-1 text-xs text-slate-600 leading-snug cursor-pointer">
                        <input type="checkbox" name="consent" value="1" required @checked(old('consent'))
                               class="mt-0.5 size-4 flex-shrink-0 rounded border-slate-300 text-primary focus:ring-primary">
                        <span>Send my name, email, phone and message to {{ $recipientName }} so they can reply. See our <a href="{{ route('page.privacy') }}" target="_blank" class="underline hover:text-primary">Privacy Policy</a>.</span>
                    </label>
                    @error('consent')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
                    <x-turnstile />
                    <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white py-3 rounded-xl text-sm font-bold transition-colors">
                        {{ $ctaLabel ?? 'Send enquiry' }}
                    </button>
                </form>
                <p class="text-[11px] text-slate-500 mt-3 leading-snug">
                    {{ $cardNote ?? 'Your request goes to the business by email; they reply to you directly. Hello Alibaug takes no payment or commission.' }}
                </p>
            </div>

            @if($telHref || $waHref)
                <div class="border-t border-slate-100 px-6 py-4 flex items-center justify-between gap-3">
                    <span class="text-sm font-semibold text-slate-700">Prefer to talk?</span>
                    <div class="flex gap-2">
                        @if($telHref)
                            <a href="{{ $telHref }}" data-lead="call" data-lead-id="{{ $listing->id }}" aria-label="Call" class="w-10 h-10 rounded-full bg-primary/10 text-primary hover:bg-primary/20 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[19px]" aria-hidden="true">call</span>
                            </a>
                        @endif
                        @if($waHref)
                            <a href="{{ $waHref }}" data-lead="whatsapp" data-lead-id="{{ $listing->id }}" target="_blank" rel="noopener" aria-label="WhatsApp"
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
