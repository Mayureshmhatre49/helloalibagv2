<?php

namespace App\Http\Controllers;

use App\Services\Ai\AssistantUnavailable;
use App\Services\Ai\ChatLog;
use App\Services\Ai\SiteAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * "Ask AI" chat endpoint. The browser keeps the conversation and sends the
 * recent turns each time. Each question and answer is also saved
 * anonymously (ChatLog) to improve the site; token counts go to ai_usage.
 */
class AssistantController extends Controller
{
    private const MAX_TURNS = 12;

    public function chat(Request $request, SiteAssistant $assistant, ChatLog $log): JsonResponse
    {
        if (! $assistant->isAvailable()) {
            return response()->json(['error' => 'The assistant is switched off right now.'], 503);
        }

        $data = $request->validate([
            'messages' => ['required', 'array', 'min:1', 'max:40'],
            'messages.*.role' => ['required', 'in:user,assistant'],
            'messages.*.content' => ['required', 'string', 'max:2000'],
            'page' => ['nullable', 'string', 'max:300'],
            'chat' => ['nullable', 'uuid'],
        ]);

        $messages = $this->normalise($data['messages']);
        if ($messages === null) {
            return response()->json(['error' => 'Please type a question (up to 500 characters).'], 422);
        }

        // Per-visitor daily cap. The key is a keyed hash, never the raw IP.
        $key = 'ai.assistant.visitor:' . now()->toDateString() . ':'
            . hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));
        $limit = (int) config('services.anthropic.site_assistant.per_visitor_daily', 40);
        Cache::add($key, 0, now()->endOfDay());
        if (Cache::increment($key) > $limit) {
            return response()->json(['error' => "You've reached today's limit for the assistant. Our team is happy to help on WhatsApp."], 429);
        }

        if (! $assistant->hasBudget()) {
            return response()->json(['error' => 'The assistant is resting for today. Our team is happy to help on WhatsApp.'], 503);
        }

        $page = $this->cleanPath($data['page'] ?? null);
        try {
            // Starter questions are answered without the page, so one answer serves every page.
            $reply = $assistant->cachedAnswer($messages, fn () => $assistant->reply(
                $messages, count($messages) === 1 && in_array($messages[0]['content'], SiteAssistant::SUGGESTIONS, true) ? null : $page,
            ));
        } catch (AssistantUnavailable) {
            return response()->json(['error' => 'The assistant is busy right now. Please try again in a minute.'], 503);
        }

        // Anonymous copy of this question and answer, to improve the site.
        $log->record($data['chat'] ?? null, end($messages)['content'], $reply, $page);

        return response()->json(['reply' => $reply]);
    }

    /**
     * Keep the last turns, starting with a user message and alternating roles,
     * ending with the new question. Returns null if there is no usable question.
     *
     * @return array<int, array{role: string, content: string}>|null
     */
    private function normalise(array $raw): ?array
    {
        $last = end($raw);
        $question = trim((string) ($last['content'] ?? ''));
        if (($last['role'] ?? '') !== 'user' || $question === '' || mb_strlen($question) > 500) {
            return null;
        }

        $out = [];
        foreach (array_slice($raw, -self::MAX_TURNS) as $m) {
            $text = trim(mb_substr((string) $m['content'], 0, 2000));
            if ($text === '') {
                continue;
            }
            if ($out && end($out)['role'] === $m['role']) {
                $out[array_key_last($out)]['content'] .= "\n\n" . $text;
            } else {
                $out[] = ['role' => $m['role'], 'content' => $text];
            }
        }
        while ($out && $out[0]['role'] !== 'user') {
            array_shift($out);
        }

        return $out ?: null;
    }

    private function cleanPath(?string $path): ?string
    {
        if (! is_string($path) || ! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return null;
        }

        return mb_substr(strtok($path, '?#') ?: '/', 0, 200);
    }
}
