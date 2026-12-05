@extends('layouts.app')
@section('title', 'Remove ' . $invite->listing->title . ' — Hello Alibaug')
@section('robots', 'noindex, nofollow')

@section('content')
<div class="max-w-xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
    <div class="bg-white rounded-2xl border border-border-light p-6 sm:p-8">
        @if($invite->removal_requested_at)
            <span class="material-symbols-outlined text-emerald-500 text-4xl" aria-hidden="true">check_circle</span>
            <h1 class="text-2xl sm:text-3xl font-serif font-bold text-text-main mt-3 mb-2">Your listing has been removed</h1>
            <p class="text-text-secondary">
                <strong class="text-text-main">{{ $invite->listing->title }}</strong> no longer appears on Hello Alibaug.
                If you change your mind, reply to our email and we'll put it back.
            </p>
        @else
            <h1 class="text-2xl sm:text-3xl font-serif font-bold text-text-main mb-2">Remove your listing?</h1>
            <p class="text-text-secondary mb-6">
                This takes <strong class="text-text-main">{{ $invite->listing->title }}</strong> off Hello Alibaug straight away.
                You can ask us to put it back at any time by replying to our email.
            </p>
            <form method="POST" action="{{ route('listing.removal.destroy', $invite->token) }}" class="flex flex-col sm:flex-row gap-3">
                @csrf
                <button type="submit" class="w-full sm:w-auto bg-red-600 hover:bg-red-700 text-white font-bold px-6 py-3 rounded-xl text-sm transition-colors">
                    Yes, remove my listing
                </button>
                @if($invite->listing->status === 'approved')
                    <a href="{{ route('listing.show', [$invite->listing->category->slug, $invite->listing->slug]) }}"
                       class="w-full sm:w-auto text-center border border-border-light text-text-main font-bold px-6 py-3 rounded-xl text-sm hover:bg-slate-50">
                        Keep it, view my page
                    </a>
                @endif
            </form>
        @endif
    </div>
</div>
@endsection
