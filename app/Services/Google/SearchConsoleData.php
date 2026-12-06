<?php

namespace App\Services\Google;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Google Search numbers (clicks, impressions, search terms) from the Search Console API.
 * Google's search data runs about two days behind; the most recent days fill in later.
 */
class SearchConsoleData
{
    public function __construct(private ServiceAccount $account) {}

    public function configured(): bool
    {
        return $this->account->configured() && filled($this->site());
    }

    /** "sc-domain:helloalibaug.com" (domain property) or "https://helloalibaug.com/" (URL-prefix property). */
    public function site(): ?string
    {
        $site = trim((string) config('services.google_data.search_console_site'));

        return $site === '' ? null : $site;
    }

    /** ['data' => [...]] on success, ['error' => '...'] when Google refused. */
    public function report(int $days, bool $fresh = false): array
    {
        $key = 'gsc-report:'.md5($this->site()).':'.$days.':'.now()->toDateString();
        if ($fresh) {
            Cache::forget($key);
        }

        if ($cached = Cache::get($key)) {
            return $cached;
        }

        try {
            $result = ['data' => $this->build($days), 'fetched_at' => now()];
            Cache::put($key, $result, now()->addMinutes((int) config('services.google_data.cache_minutes', 60)));

            return $result;
        } catch (GoogleDataException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private function build(int $days): array
    {
        $today = CarbonImmutable::now(config('services.google_data.timezone', 'Asia/Kolkata'))->startOfDay();
        $from = $today->subDays($days - 1);
        $prevFrom = $from->subDays($days);
        $prevTo = $from->subDay();

        $cur = $this->query($from, $today)[0] ?? [];
        $prev = $this->query($prevFrom, $prevTo)[0] ?? [];

        $daily = [];
        foreach ($this->query($from, $today, ['date'], 500) as $r) {
            $daily[$r['keys'][0]] = $r;
        }
        $chart = ['labels' => [], 'clicks' => [], 'impressions' => []];
        for ($day = $from; $day->lte($today); $day = $day->addDay()) {
            $r = $daily[$day->toDateString()] ?? [];
            $chart['labels'][] = $day->format('d M');
            $chart['clicks'][] = (int) ($r['clicks'] ?? 0);
            $chart['impressions'][] = (int) ($r['impressions'] ?? 0);
        }

        $rows = fn (array $dims) => array_map(fn ($r) => [
            'key' => $r['keys'][0],
            'clicks' => (int) $r['clicks'],
            'impressions' => (int) $r['impressions'],
            'ctr' => round($r['ctr'] * 100, 1),
            'position' => round($r['position'], 1),
        ], $this->query($from, $today, $dims, 10));

        return [
            'totals' => [
                'clicks' => $this->compare($cur['clicks'] ?? 0, $prev['clicks'] ?? 0),
                'impressions' => $this->compare($cur['impressions'] ?? 0, $prev['impressions'] ?? 0),
                'ctr' => isset($cur['ctr']) ? round($cur['ctr'] * 100, 1) : null,
                'position' => isset($cur['position']) ? round($cur['position'], 1) : null,
                'previous_position' => isset($prev['position']) ? round($prev['position'], 1) : null,
            ],
            'daily' => $chart,
            'queries' => $rows(['query']),
            'pages' => $rows(['page']),
        ];
    }

    private function compare(float|int $now, float|int $prev): array
    {
        return [
            'value' => (int) $now,
            'previous' => (int) $prev,
            'change' => $prev > 0 ? (int) round(($now - $prev) / $prev * 100) : null,
        ];
    }

    private function query(CarbonImmutable $from, CarbonImmutable $to, array $dimensions = [], int $limit = 1): array
    {
        $body = [
            'startDate' => $from->toDateString(),
            'endDate' => $to->toDateString(),
            'dataState' => 'all',
            'rowLimit' => $limit,
        ];
        if ($dimensions) {
            $body['dimensions'] = $dimensions;
        }

        $response = Http::withToken($this->account->token())
            ->timeout(20)
            ->post('https://searchconsole.googleapis.com/webmasters/v3/sites/'.rawurlencode($this->site()).'/searchAnalytics/query', $body);

        if (! $response->ok()) {
            $status = $response->status();
            Log::error('google.search_console.error', ['status' => $status, 'error' => $response->json('error.message')]);
            throw new GoogleDataException(match (true) {
                $status === 403 => 'Search Console refused access. In Search Console → Settings → Users and permissions, add '.($this->account->email() ?? 'the service account').' (Restricted is enough), and check that SEARCH_CONSOLE_SITE matches the property exactly.',
                $status === 429 => 'Search Console is limiting requests right now. Try again in an hour.',
                default => 'Search Console could not send the numbers right now (error '.$status.').',
            });
        }

        return $response->json('rows') ?? [];
    }
}
