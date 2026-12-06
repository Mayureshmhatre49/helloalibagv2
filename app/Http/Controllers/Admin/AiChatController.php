<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiChat;
use Illuminate\Http\Request;

/** Read what visitors ask the "Ask AI" assistant (stored anonymously). */
class AiChatController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q'));

        $chats = AiChat::query()
            ->with('messages')
            ->when($q !== '', fn ($query) => $query->whereHas('messages', fn ($m) => $m->where('content', 'like', '%' . $q . '%')))
            ->orderByDesc('last_message_at')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'today' => AiChat::where('last_message_at', '>=', now()->startOfDay())->count(),
            'week' => AiChat::where('last_message_at', '>=', now()->subDays(7))->count(),
            'month' => AiChat::where('last_message_at', '>=', now()->subDays(30))->count(),
        ];

        return view('admin.ai-chats.index', [
            'chats' => $chats,
            'q' => $q,
            'stats' => $stats,
            'keepDays' => (int) config('services.anthropic.site_assistant.keep_chats_days', 180),
            'storing' => (bool) config('services.anthropic.site_assistant.store_chats', true),
        ]);
    }

    /** Remove a chat early, e.g. if a visitor typed something personal. */
    public function destroy(AiChat $chat)
    {
        $chat->delete();

        return redirect()->back()->with('success', 'Chat deleted.');
    }
}
