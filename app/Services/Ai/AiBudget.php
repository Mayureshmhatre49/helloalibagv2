<?php

namespace App\Services\Ai;

use App\Models\AiUsage;

/**
 * Site-wide spend guard and ledger for Claude API calls. The API credit is
 * shared with other sites, so once today's estimated spend reaches the cap
 * every AI feature stops until midnight (server time). The Console spend
 * limit on the helloalibaug workspace is the backstop.
 */
class AiBudget
{
    public function spentTodayUsd(?string $feature = null): float
    {
        return (float) AiUsage::where('created_at', '>=', now()->startOfDay())
            ->when($feature, fn ($q) => $q->where('feature', $feature))
            ->sum('cost_usd');
    }

    public function spentThisMonthUsd(): float
    {
        return (float) AiUsage::where('created_at', '>=', now()->startOfMonth())->sum('cost_usd');
    }

    public function dailyCapUsd(): float
    {
        return (float) config('services.anthropic.daily_budget_usd', 0.50);
    }

    public function hasRoom(): bool
    {
        return $this->spentTodayUsd() < $this->dailyCapUsd();
    }

    /** Record one call's token usage and return its estimated cost in USD. */
    public function record(
        int $inputTokens,
        int $outputTokens,
        string $feature = 'listing_writer',
        ?int $userId = null,
        string $model = '',
        string $outcome = 'ok',
    ): float {
        $usd = $inputTokens / 1_000_000 * (float) config('services.anthropic.price_input_per_mtok', 0.10)
             + $outputTokens / 1_000_000 * (float) config('services.anthropic.price_output_per_mtok', 0.50);

        AiUsage::create([
            'feature' => $feature,
            'user_id' => $userId,
            'model' => $model ?: (string) config('services.anthropic.model'),
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'cost_usd' => round($usd, 6),
            'outcome' => $outcome,
        ]);

        return $usd;
    }
}
