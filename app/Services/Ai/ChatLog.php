<?php

namespace App\Services\Ai;

use App\Models\AiChat;
use App\Support\Redactor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Saves each "Ask AI" question and answer, anonymously, so the team can see
 * what visitors ask and improve the site. Never stores who asked: no user,
 * IP or device. Failure to save never breaks the chat.
 */
class ChatLog
{
    public function enabled(): bool
    {
        return (bool) config('services.anthropic.site_assistant.store_chats', true);
    }

    public function record(?string $chatId, string $question, string $answer, ?string $pagePath): void
    {
        if (! $this->enabled() || ! $chatId) {
            return;
        }

        try {
            DB::transaction(function () use ($chatId, $question, $answer, $pagePath) {
                $chat = AiChat::firstOrCreate(['public_id' => $chatId], ['page_path' => $pagePath]);
                foreach ([['user', $question], ['assistant', $answer]] as [$role, $text]) {
                    $chat->messages()->create([
                        'role' => $role,
                        'content' => Redactor::redact($text),
                        'page_path' => $pagePath,
                    ]);
                }
                $chat->forceFill([
                    'message_count' => $chat->message_count + 2,
                    'last_message_at' => now(),
                ])->save();
            });
        } catch (\Throwable $e) {
            Log::warning('ai.site_assistant.chat_log_failed', ['error' => $e->getMessage()]);
        }
    }
}
