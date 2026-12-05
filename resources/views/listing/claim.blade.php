@extends('layouts.app')
@section('title', 'Claim ' . $listing->title . ' — Hello Alibaug')
@section('robots', 'noindex, nofollow')

@php
    $input = 'w-full border border-border-light rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none';
    $listingUrl = route('listing.show', [$listing->category->slug, $listing->slug]);
@endphp

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">

    <a href="{{ $listingUrl }}" class="inline-flex items-center gap-1 text-sm text-text-secondary hover:text-primary mb-6">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span> Back to listing
    </a>

    <h1 class="text-3xl sm:text-4xl font-serif font-bold text-text-main mb-2">Claim this business</h1>
    <p class="text-text-secondary mb-8">
        <strong class="text-text-main">{{ $listing->title }}</strong>
        · {{ $listing->category?->name }} · {{ $listing->area?->name ?? 'Alibaug' }}
    </p>

    @error('claim')
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 mb-6" role="alert">{{ $message }}</div>
    @enderror

    @if($myClaim && $myClaim->isPending())
        <div class="bg-white rounded-2xl border border-border-light p-6">
            <h2 class="font-bold text-text-main mb-1 flex items-center gap-2">
                <span class="material-symbols-outlined text-amber-500" aria-hidden="true">hourglass_top</span> Your claim is being reviewed
            </h2>
            <p class="text-sm text-text-secondary">You sent it on {{ $myClaim->created_at->format('j M Y') }}. We'll call the business to confirm and email you at {{ auth()->user()->email }} once it's done, usually within 2 working days.</p>
        </div>
    @elseif($myClaim && $myClaim->status === 'approved')
        <div class="bg-white rounded-2xl border border-border-light p-6">
            <h2 class="font-bold text-text-main mb-2">You manage this listing</h2>
            <a href="{{ route('owner.dashboard') }}" class="inline-flex items-center gap-2 bg-primary text-white font-bold text-sm px-5 py-3 rounded-xl">Open your dashboard</a>
        </div>
    @elseif(! $claimable)
        <div class="bg-white rounded-2xl border border-border-light p-6">
            <h2 class="font-bold text-text-main mb-1">This listing is already managed by its owner</h2>
            <p class="text-sm text-text-secondary">If you believe this is wrong, please <a href="{{ route('page.contact') }}" class="text-primary underline">contact us</a>.</p>
        </div>
    @elseif($pendingOther)
        <div class="bg-white rounded-2xl border border-border-light p-6">
            <h2 class="font-bold text-text-main mb-1">Someone has already claimed this listing</h2>
            <p class="text-sm text-text-secondary">That claim is being reviewed. If you are the owner, please <a href="{{ route('page.contact') }}" class="text-primary underline">contact us</a> and we'll look into it.</p>
        </div>
    @else
        @if($myClaim && $myClaim->status === 'rejected')
            <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-4 mb-6 text-sm">
                Your earlier claim was not approved{{ $myClaim->admin_note ? ': ' . $myClaim->admin_note : '.' }} You can send a new one with more proof.
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="md:col-span-2 bg-white rounded-2xl border border-border-light p-6">
                <form method="POST" action="{{ route('listing.claim.store', $listing) }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="claimant_name" class="block text-sm font-medium text-text-main mb-1">Your full name *</label>
                            <input id="claimant_name" type="text" name="claimant_name" value="{{ old('claimant_name', auth()->user()->name) }}" required maxlength="120" class="{{ $input }}">
                            @error('claimant_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="claimant_role" class="block text-sm font-medium text-text-main mb-1">Your role *</label>
                            <select id="claimant_role" name="claimant_role" required class="{{ $input }}">
                                @foreach($roles as $val => $label)
                                    <option value="{{ $val }}" @selected(old('claimant_role') === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('claimant_role') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="business_phone" class="block text-sm font-medium text-text-main mb-1">Business phone *</label>
                            <input id="business_phone" type="tel" name="business_phone" value="{{ old('business_phone') }}" required maxlength="30" class="{{ $input }}" placeholder="+91 98xxx xxxxx">
                            @error('business_phone') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="business_email" class="block text-sm font-medium text-text-main mb-1">Business email *</label>
                            <input id="business_email" type="email" name="business_email" value="{{ old('business_email', auth()->user()->email) }}" required maxlength="255" class="{{ $input }}">
                            @error('business_email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label for="proof" class="block text-sm font-medium text-text-main mb-1">Proof you run the business <span class="text-text-secondary font-normal">(recommended)</span></label>
                        <input id="proof" type="text" name="proof" value="{{ old('proof') }}" maxlength="500" class="{{ $input }}" placeholder="GST or FSSAI number, official website, or the business's Instagram">
                        @error('proof') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="message" class="block text-sm font-medium text-text-main mb-1">Anything else? <span class="text-text-secondary font-normal">(optional)</span></label>
                        <textarea id="message" name="message" rows="3" maxlength="2000" class="{{ $input }}">{{ old('message') }}</textarea>
                        @error('message') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex items-start gap-2 text-sm text-text-main">
                        <input type="checkbox" name="confirm" value="1" @checked(old('confirm')) required class="mt-1 rounded border-slate-300 text-primary focus:ring-primary">
                        <span>I confirm I am authorised to manage this business, and I understand Hello Alibaug may call the business to verify this.</span>
                    </label>
                    @error('confirm') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror
                    <button type="submit" class="w-full sm:w-auto bg-primary text-white font-bold text-sm px-6 py-3 rounded-xl hover:opacity-90">Send claim</button>
                </form>
            </div>

            <aside class="space-y-4 text-sm">
                <div class="bg-slate-50 rounded-2xl border border-border-light p-5">
                    <h2 class="font-bold text-text-main mb-3">What you get</h2>
                    <ul class="space-y-2 text-text-secondary">
                        <li class="flex gap-2"><span class="material-symbols-outlined text-primary text-[18px]" aria-hidden="true">photo_library</span> Add your own photos</li>
                        <li class="flex gap-2"><span class="material-symbols-outlined text-primary text-[18px]" aria-hidden="true">edit</span> Keep details, prices and timings right</li>
                        <li class="flex gap-2"><span class="material-symbols-outlined text-primary text-[18px]" aria-hidden="true">mail</span> Guest enquiries come straight to you</li>
                        <li class="flex gap-2"><span class="material-symbols-outlined text-primary text-[18px]" aria-hidden="true">verified</span> A Verified badge on your listing</li>
                    </ul>
                </div>
                <div class="bg-slate-50 rounded-2xl border border-border-light p-5">
                    <h2 class="font-bold text-text-main mb-2">How it works</h2>
                    <p class="text-text-secondary">We call the business on the number on the listing to confirm, usually within 2 working days. Claiming is free.</p>
                </div>
            </aside>
        </div>
    @endif
</div>
@endsection
