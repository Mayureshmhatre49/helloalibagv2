@extends('layouts.app')
@section('title', 'Contact Hello Alibaug: Visits, Listings & Support')
@section('meta_description', 'Contact the Hello Alibaug team by form, email or WhatsApp with questions about visiting Alibaug, a listing, or adding your own business to the guide.')
@section('jsonld')
@include('partials.schema.breadcrumbs', ['crumbs' => [
    ['label' => 'Home', 'url' => route('home')],
    ['label' => 'Contact Us', 'url' => route('page.contact')],
]])
@endsection

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="text-center mb-10">
        <h1 class="text-4xl font-serif font-bold text-text-main mb-3">Contact Us</h1>
        <p class="text-text-secondary">Got a question or feedback? We'd love to hear from you.</p>
    </div>

    @if(session('success'))
        <div class="bg-green-50 border border-green-200 text-green-700 rounded-xl p-4 mb-6 flex items-center gap-2">
            <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <div class="md:col-span-2">
            <div class="bg-white rounded-2xl border border-border-light p-6">
                <form method="POST" action="{{ route('page.contact.submit') }}" class="space-y-4">
                    @csrf
                    {{-- Honeypot: hidden from humans, bots fill these --}}
                    <div style="display:none" aria-hidden="true">
                        <input type="text" name="website" value="" tabindex="-1" autocomplete="off">
                        <input type="text" name="phone_verify" value="" tabindex="-1" autocomplete="off">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-text-main mb-1">Name *</label>
                            <input type="text" name="name" value="{{ old('name', auth()->user()->name ?? '') }}" required class="w-full border border-border-light rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none">
                            @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-text-main mb-1">Email *</label>
                            <input type="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}" required class="w-full border border-border-light rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none">
                            @error('email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-text-main mb-1">Subject *</label>
                        <input type="text" name="subject" value="{{ old('subject') }}" required class="w-full border border-border-light rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none">
                        @error('subject') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-text-main mb-1">Message *</label>
                        <textarea name="message" rows="5" required class="w-full border border-border-light rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none resize-none">{{ old('message') }}</textarea>
                        @error('message') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <x-turnstile />
                    <p class="text-xs text-slate-500 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[14px] text-primary" aria-hidden="true">schedule</span>
                        We usually respond within 1 business day.
                    </p>
                    <button type="submit" class="bg-primary text-white px-6 py-3 rounded-xl font-bold text-sm hover:bg-primary-dark transition-colors">Send Message</button>
                </form>
            </div>
        </div>
        <div class="space-y-4">
            @if(\App\Support\SiteChat::enabled())
            <a href="{{ \App\Support\SiteChat::url() }}" target="_blank" rel="noopener" data-site-chat class="block bg-white rounded-2xl border border-border-light p-5 hover:border-[#25D366] transition-colors">
                <span class="material-symbols-outlined text-[#25D366] text-2xl mb-2 block" aria-hidden="true">chat</span>
                <h2 class="font-bold text-text-main text-sm mb-1">WhatsApp</h2>
                <p class="text-sm text-text-secondary">{{ \App\Support\SiteChat::display() }} · usually the quickest way to reach us</p>
            </a>
            @endif
            <div class="bg-white rounded-2xl border border-border-light p-5">
                <span class="material-symbols-outlined text-primary text-2xl mb-2 block" aria-hidden="true">mail</span>
                <h2 class="font-bold text-text-main text-sm mb-1">Email</h2>
                <p class="text-sm text-text-secondary">hello@helloalibaug.com</p>
            </div>
            <div class="bg-white rounded-2xl border border-border-light p-5">
                <span class="material-symbols-outlined text-primary text-2xl mb-2 block" aria-hidden="true">location_on</span>
                <h2 class="font-bold text-text-main text-sm mb-1">Address</h2>
                <p class="text-sm text-text-secondary">Alibaug, Raigad, Maharashtra 402201</p>
            </div>
        </div>
    </div>
</div>
@endsection
