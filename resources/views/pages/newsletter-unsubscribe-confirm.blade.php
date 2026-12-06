@extends('layouts.app')
@section('title', 'Unsubscribe')

@section('content')
<main class="bg-slate-50 min-h-screen flex items-center justify-center">
    <div class="max-w-lg mx-auto px-6 py-20 text-center">
        <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-slate-200 text-slate-500 mb-6">
            <span class="material-symbols-outlined text-4xl">unsubscribe</span>
        </div>
        <h1 class="text-3xl font-serif font-bold text-slate-900 mb-3">Unsubscribe from Hello Alibaug Insights?</h1>
        <p class="text-slate-500 mb-8">You'll stop receiving our emails. You can resubscribe any time from the homepage.</p>

        {{-- A button, not a link: mail scanners that open links must not unsubscribe people. --}}
        <form method="POST" action="{{ route('newsletter.unsubscribe.confirm', $token) }}">
            @csrf
            <button type="submit"
                    class="inline-flex items-center gap-2 bg-primary text-white px-6 py-3 rounded-xl font-bold hover:bg-primary/90 transition-colors">
                <span class="material-symbols-outlined text-[18px]">unsubscribe</span> Yes, unsubscribe me
            </button>
        </form>
    </div>
</main>
@endsection
