@extends('layouts.admin')
@section('page-title', 'AI chats')

@section('content')
<p class="text-sm text-text-secondary -mt-2 mb-6">
    What visitors ask the “Ask AI” assistant. Stored without who asked (no name, account, IP or device); phone numbers and emails are blanked before saving.
    Chats are deleted after {{ $keepDays }} days.
    @unless($storing)
        <strong class="text-amber-700">Saving new chats is switched off (AI_SITE_ASSISTANT_STORE_CHATS=false).</strong>
    @endunless
</p>

<div class="grid grid-cols-3 gap-3 mb-6 max-w-xl">
    @foreach(['today' => 'Today', 'week' => 'Last 7 days', 'month' => 'Last 30 days'] as $k => $label)
        <div class="bg-white rounded-2xl border border-border-light p-4 shadow-sm">
            <p class="text-xs text-slate-500">{{ $label }}</p>
            <p class="text-2xl font-bold text-slate-900">{{ number_format($stats[$k]) }}</p>
            <p class="text-xs text-slate-400">chats</p>
        </div>
    @endforeach
</div>

<form method="GET" class="mb-6 flex gap-2 max-w-xl">
    <input type="search" name="q" value="{{ $q }}" placeholder="Search questions and answers…"
           class="flex-1 rounded-xl border border-border-light px-4 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none">
    <button class="rounded-xl bg-primary text-white px-4 py-2 text-sm font-semibold">Search</button>
    @if($q !== '')
        <a href="{{ route('admin.ai-chats.index') }}" class="rounded-xl border border-border-light px-4 py-2 text-sm font-semibold text-slate-600">Clear</a>
    @endif
</form>

@forelse($chats as $chat)
    <div class="bg-white rounded-2xl border border-border-light shadow-sm mb-4">
        <div class="flex items-center justify-between gap-3 px-5 py-3 border-b border-border-light text-xs text-slate-500">
            <span>
                {{ $chat->last_message_at?->format('j M Y, g:i a') }}
                · {{ intdiv($chat->message_count, 2) }} {{ \Illuminate\Support\Str::plural('question', intdiv($chat->message_count, 2)) }}
                @if($chat->page_path) · started on <a href="{{ url($chat->page_path) }}" target="_blank" class="text-primary hover:underline">{{ $chat->page_path }}</a>@endif
            </span>
            <form method="POST" action="{{ route('admin.ai-chats.destroy', $chat) }}" onsubmit="return confirm('Delete this chat?')">
                @csrf @method('DELETE')
                <button class="text-red-600 hover:underline font-semibold">Delete</button>
            </form>
        </div>
        <div class="px-5 py-4 space-y-3 text-sm">
            @foreach($chat->messages as $m)
                <div class="{{ $m->role === 'user' ? 'flex justify-end' : '' }}">
                    <div class="max-w-[80%] rounded-2xl px-3.5 py-2.5 whitespace-pre-wrap break-words {{ $m->role === 'user' ? 'bg-primary/10 text-slate-900' : 'bg-slate-50 border border-slate-200 text-slate-700' }}">{{ $m->content }}</div>
                </div>
            @endforeach
        </div>
    </div>
@empty
    <div class="bg-white rounded-2xl border border-border-light p-10 text-center text-sm text-slate-500">
        {{ $q !== '' ? 'No chats match that search.' : 'No chats yet. They appear here as visitors use “Ask AI”.' }}
    </div>
@endforelse

{{ $chats->links() }}
@endsection
