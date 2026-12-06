<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An anonymous "Ask AI" conversation (see the ai_chats migration). */
class AiChat extends Model
{
    use Prunable;

    protected $fillable = ['public_id', 'page_path', 'message_count', 'last_message_at'];

    protected $casts = ['last_message_at' => 'datetime'];

    public function messages(): HasMany
    {
        return $this->hasMany(AiChatMessage::class)->orderBy('id');
    }

    /** Deleted by the daily model:prune run once they are older than the keep period. */
    public function prunable()
    {
        $days = (int) config('services.anthropic.site_assistant.keep_chats_days', 180);

        return static::where('last_message_at', '<', now()->subDays(max(1, $days)));
    }
}
