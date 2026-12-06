<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Cache;

/**
 * Site-wide daily spend guard for Claude API calls. The API credit is shared
 * with other sites, so once today's estimate reaches the cap every AI feature
 * stops until midnight (server time). The Console spend limit is the backstop.
 */
class AiBudget
{
    private function key(): string
    {
        return 'ai.spend_microusd.' . now()->toDateString();
    }

    public function spentTodayUsd(): float
    {
        return ((int) Cache::get($this->key(), 0)) / 1_000_000;
    }

    public function hasRoom(): bool
    {
        return $this->spentTodayUsd() < (float) config('services.anthropic.daily_budget_usd', 0.50);
    }

    /** Record one call's token usage and return its estimated cost in USD. */
    public function record(int $inputTokens, int $outputTokens): float
    {
        $usd = $inputTokens / 1_000_000 * (float) config('services.anthropic.price_input_per_mtok', 0.10)
             + $outputTokens / 1_000_000 * (float) config('services.anthropic.price_output_per_mtok', 0.50);

        $key = $this->key();
        Cache::add($key, 0, now()->addDays(2));
        Cache::increment($key, (int) ceil($usd * 1_000_000));

        return $usd;
    }
}
