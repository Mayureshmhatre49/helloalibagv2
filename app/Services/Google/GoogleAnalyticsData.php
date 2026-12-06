<?php

namespace App\Services\Google;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Visitor numbers from the GA4 Data API for the admin Analytics page.
 * Every figure compares the chosen period with the same-length period before it.
 */
class GoogleAnalyticsData
{
    /** Business events the site sends (see App\Support\Analytics), in display order. */
    public const LEAD_EVENTS = [
        'generate_lead' => 'Leads (enquiry, WhatsApp, call)',
        'view_listing' => 'Listing views',
        'sign_up' => 'Sign-ups',
        'list_business_start' => '"List your business" started',
        'list_business_submit' => 'Listings submitted',
        'claim_listing' => 'Ownership claims',
        'newsletter_signup' => 'Newsletter sign-ups',
        'plan_interest' => 'Plan interest',
    ];

    public function __construct(private ServiceAccount $account) {}

    public function configured(): bool
    {
        return $this->account->configured() && filled($this->propertyId());
    }

    public function propertyId(): ?string
    {
        $id = trim((string) config('services.google_data.ga4_property_id'));

        return $id === '' ? null : preg_replace('/\D/', '', $id);
    }

    /** ['data' => [...]] on success, ['error' => '...'] when Google refused. */
    public function report(int $days, bool $fresh = false): array
    {
        $key = 'ga4-report:'.$this->propertyId().':'.$days.':'.now()->toDateString();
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
        $ranges = [
            ['startDate' => ($days - 1).'daysAgo', 'endDate' => 'today', 'name' => 'current'],
            ['startDate' => (2 * $days - 1).'daysAgo', 'endDate' => $days.'daysAgo', 'name' => 'previous'],
        ];
        $current = [$ranges[0]];

        // Totals for both periods.
        $totals = $this->byRange($this->run([
            'dateRanges' => $ranges,
            'metrics' => array_map(fn ($m) => ['name' => $m], ['activeUsers', 'newUsers', 'sessions', 'screenPageViews', 'engagementRate', 'userEngagementDuration']),
        ]));
        $cur = $totals['current'] ?? [];
        $prev = $totals['previous'] ?? [];
        $avg = fn (array $t) => ($t['activeUsers'] ?? 0) > 0 ? ($t['userEngagementDuration'] ?? 0) / $t['activeUsers'] : 0;

        // Business events for both periods.
        $eventRows = $this->run([
            'dateRanges' => $ranges,
            'dimensions' => [['name' => 'eventName']],
            'metrics' => [['name' => 'eventCount']],
            'dimensionFilter' => ['filter' => ['fieldName' => 'eventName', 'inListFilter' => ['values' => array_keys(self::LEAD_EVENTS)]]],
        ]);
        $events = [];
        foreach (self::LEAD_EVENTS as $name => $label) {
            $now = $this->pick($eventRows, [$name, 'current'], 'eventCount');
            $before = $this->pick($eventRows, [$name, 'previous'], 'eventCount');
            $events[$name] = ['label' => $label] + $this->compare($now, $before);
        }

        return [
            'totals' => [
                'users' => $this->compare($cur['activeUsers'] ?? 0, $prev['activeUsers'] ?? 0),
                'new_users' => $this->compare($cur['newUsers'] ?? 0, $prev['newUsers'] ?? 0),
                'sessions' => $this->compare($cur['sessions'] ?? 0, $prev['sessions'] ?? 0),
                'pageviews' => $this->compare($cur['screenPageViews'] ?? 0, $prev['screenPageViews'] ?? 0),
                'engagement_rate' => (int) round(($cur['engagementRate'] ?? 0) * 100),
                'avg_engagement_seconds' => (int) round($avg($cur)),
            ],
            'daily' => $this->daily($days, $this->run([
                'dateRanges' => $current,
                'dimensions' => [['name' => 'date']],
                'metrics' => [['name' => 'activeUsers'], ['name' => 'sessions']],
            ])),
            'channels' => $this->top($current, 'sessionDefaultChannelGroup', 'sessions', 8),
            'sources' => $this->top($current, 'sessionSource', 'sessions', 8),
            'pages' => $this->pages($current),
            'devices' => $this->top($current, 'deviceCategory', 'activeUsers', 5),
            'cities' => $this->top($current, 'city', 'activeUsers', 8),
            'events' => $events,
            // These need custom dimensions registered in GA (Admin → Custom definitions); null until then.
            'lead_methods' => $this->optionalTop($current, 'customEvent:method', 'eventCount', 'generate_lead', 6),
            'lead_listings' => $this->optionalTop($current, 'customEvent:listing_name', 'eventCount', 'generate_lead', 10),
        ];
    }

    private function pages(array $ranges): array
    {
        $rows = $this->run([
            'dateRanges' => $ranges,
            'dimensions' => [['name' => 'pagePath']],
            'metrics' => [['name' => 'screenPageViews'], ['name' => 'activeUsers']],
            'orderBys' => [['metric' => ['metricName' => 'screenPageViews'], 'desc' => true]],
            'limit' => 10,
        ]);

        return array_map(fn ($r) => ['path' => $r['dims'][0], 'views' => (int) $r['metrics']['screenPageViews'], 'users' => (int) $r['metrics']['activeUsers']], $rows);
    }

    /** [label => n] for one dimension, biggest first. */
    private function top(array $ranges, string $dimension, string $metric, int $limit, ?string $eventName = null, bool $quiet = false): array
    {
        $body = [
            'dateRanges' => $ranges,
            'dimensions' => [['name' => $dimension]],
            'metrics' => [['name' => $metric]],
            'orderBys' => [['metric' => ['metricName' => $metric], 'desc' => true]],
            'limit' => $limit,
        ];
        if ($eventName) {
            $body['dimensionFilter'] = ['filter' => ['fieldName' => 'eventName', 'stringFilter' => ['value' => $eventName]]];
        }

        $out = [];
        foreach ($this->run($body, $quiet) as $r) {
            $out[$r['dims'][0]] = (int) $r['metrics'][$metric];
        }

        return $out;
    }

    private function optionalTop(array $ranges, string $dimension, string $metric, string $eventName, int $limit): ?array
    {
        try {
            $rows = $this->top($ranges, $dimension, $metric, $limit, $eventName, quiet: true);
            unset($rows['(not set)']);

            return $rows;
        } catch (GoogleDataException) {
            return null;
        }
    }

    private function daily(int $days, array $rows): array
    {
        $byDate = [];
        foreach ($rows as $r) {
            $byDate[$r['dims'][0]] = $r['metrics'];
        }

        $out = ['labels' => [], 'users' => [], 'sessions' => []];
        $tz = config('services.google_data.timezone', 'Asia/Kolkata');
        for ($day = now($tz)->subDays($days - 1)->startOfDay(); $day->lte(now($tz)); $day->addDay()) {
            $m = $byDate[$day->format('Ymd')] ?? [];
            $out['labels'][] = $day->format('d M');
            $out['users'][] = (int) ($m['activeUsers'] ?? 0);
            $out['sessions'][] = (int) ($m['sessions'] ?? 0);
        }

        return $out;
    }

    private function compare(float|int $now, float|int $prev): array
    {
        return [
            'value' => (int) $now,
            'previous' => (int) $prev,
            'change' => $prev > 0 ? (int) round(($now - $prev) / $prev * 100) : null,
        ];
    }

    /** Rows of a two-period report with no other dimension, keyed by period name. */
    private function byRange(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            $out[end($r['dims'])] = $r['metrics'];
        }

        return $out;
    }

    private function pick(array $rows, array $dims, string $metric): float
    {
        foreach ($rows as $r) {
            if ($r['dims'] === $dims) {
                return (float) $r['metrics'][$metric];
            }
        }

        return 0;
    }

    /** Runs one report. Returns [['dims' => [...], 'metrics' => [name => value]], ...]. */
    private function run(array $body, bool $quiet = false): array
    {
        $response = Http::withToken($this->account->token())
            ->timeout(20)
            ->post('https://analyticsdata.googleapis.com/v1beta/properties/'.$this->propertyId().':runReport', $body);

        if (! $response->ok()) {
            $status = $response->status();
            if (! $quiet) {
                Log::error('google.analytics_data.error', ['status' => $status, 'error' => $response->json('error.message')]);
            }
            throw new GoogleDataException(match (true) {
                $status === 403 => 'Google Analytics refused access. In Google Analytics → Admin → Property access management, add '.($this->account->email() ?? 'the service account').' as a Viewer.',
                $status === 404 => 'Google Analytics property '.$this->propertyId().' was not found. Check GA4_PROPERTY_ID.',
                $status === 429 => 'Google Analytics is limiting requests right now. Try again in an hour.',
                default => 'Google Analytics could not send the numbers right now (error '.$status.').',
            });
        }

        $metricNames = array_column($response->json('metricHeaders') ?? [], 'name');
        $rows = [];
        foreach ($response->json('rows') ?? [] as $row) {
            $values = array_column($row['metricValues'] ?? [], 'value');
            $rows[] = [
                'dims' => array_column($row['dimensionValues'] ?? [], 'value'),
                'metrics' => array_combine($metricNames, array_map('floatval', $values)),
            ];
        }

        return $rows;
    }
}
