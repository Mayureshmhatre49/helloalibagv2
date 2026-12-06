<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\ListingClaim;
use App\Models\ListingLead;
use App\Models\ListingViewLog;
use App\Models\MapApiUsageLog;
use App\Models\NewsletterSubscriber;
use App\Models\PlanInterest;
use App\Models\Review;
use App\Models\SupportTicket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;

/**
 * Numbers for the admin Analytics page, all from the site's own database.
 * Every "change" compares the chosen period with the same-length period before it.
 */
class AdminOverview
{
    public const PERIODS = [7, 28, 90];

    private CarbonImmutable $from;
    private CarbonImmutable $prevFrom;

    public function __construct(public readonly int $days = 28)
    {
        $today = CarbonImmutable::today();
        $this->from = $today->subDays($days - 1);
        $this->prevFrom = $this->from->subDays($days);
    }

    public function todo(): array
    {
        $paidCategoryIds = Category::whereIn('slug', Category::PAID_SLUGS)->pluck('id');

        return [
            ['label' => 'Listings waiting for approval', 'count' => Listing::pending()->count(), 'route' => route('admin.listings.index', ['status' => 'pending']), 'icon' => 'approval'],
            ['label' => 'Paid listings waiting for payment', 'count' => Listing::pending()->whereIn('category_id', $paidCategoryIds)->whereNull('payment_received_at')->count(), 'route' => route('admin.listings.index', ['status' => 'pending']), 'icon' => 'payments'],
            ['label' => 'Ownership claims to check', 'count' => ListingClaim::pending()->count(), 'route' => route('admin.claims.index'), 'icon' => 'verified_user'],
            ['label' => 'Reviews to moderate', 'count' => Review::pending()->count(), 'route' => route('admin.reviews.index'), 'icon' => 'reviews'],
            ['label' => 'Open support tickets', 'count' => SupportTicket::active()->count(), 'route' => route('admin.support.index'), 'icon' => 'support_agent'],
            ['label' => 'Live listings without photos', 'count' => Listing::approved()->doesntHave('images')->count(), 'route' => route('admin.listings.approved'), 'icon' => 'hide_image'],
        ];
    }

    /** Current value, previous value and % change for a period-count query. */
    private function compare(callable $count): array
    {
        // The current period runs to the end of today, so nothing from this second is missed.
        $now = (int) $count($this->from, CarbonImmutable::tomorrow());
        $prev = (int) $count($this->prevFrom, $this->from);

        return [
            'value' => $now,
            'previous' => $prev,
            'change' => $prev > 0 ? round(($now - $prev) / $prev * 100) : null,
        ];
    }

    public function leads(): array
    {
        $enquiries = $this->compare(fn ($a, $b) => Inquiry::where('created_at', '>=', $a)->where('created_at', '<', $b)->count());
        $views = $this->compare(fn ($a, $b) => ListingViewLog::where('viewed_on', '>=', $a->toDateString())
            ->where('viewed_on', '<', $b->toDateString())
            ->sum('views'));

        // WhatsApp / call taps recorded by our own beacon (counts without cookie consent).
        $taps = fn (string $method) => $this->compare(fn ($a, $b) => ListingLead::where('method', $method)
            ->where('created_at', '>=', $a)->where('created_at', '<', $b)->count());
        $whatsapp = $taps('whatsapp');
        $calls = $taps('call');
        $total = $this->compare(fn ($a, $b) => Inquiry::where('created_at', '>=', $a)->where('created_at', '<', $b)->count()
            + ListingLead::where('created_at', '>=', $a)->where('created_at', '<', $b)->count());

        return [
            'enquiries' => $enquiries,
            'whatsapp' => $whatsapp,
            'calls' => $calls,
            'total' => $total,
            'views' => $views,
            'rate' => $views['value'] > 0 ? round($enquiries['value'] / $views['value'] * 100, 1) : null,
            'total_rate' => $views['value'] > 0 ? round($total['value'] / $views['value'] * 100, 1) : null,
        ];
    }

    /** One point per day: listing views and enquiries. */
    public function daily(): array
    {
        $views = ListingViewLog::where('viewed_on', '>=', $this->from->toDateString())
            ->selectRaw('viewed_on as d, SUM(views) as n')->groupBy('viewed_on')->pluck('n', 'd');
        $enquiries = Inquiry::where('created_at', '>=', $this->from)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as n')->groupBy('d')->pluck('n', 'd');

        $out = ['labels' => [], 'views' => [], 'enquiries' => []];
        for ($day = $this->from; $day->lte(CarbonImmutable::today()); $day = $day->addDay()) {
            $key = $day->toDateString();
            $out['labels'][] = $day->format('d M');
            $out['views'][] = (int) ($views[$key] ?? 0);
            $out['enquiries'][] = (int) ($enquiries[$key] ?? 0);
        }

        return $out;
    }

    /** Listings ranked by views in the period, with their enquiries and rate. */
    public function topListings(int $limit = 10): array
    {
        $views = ListingViewLog::where('viewed_on', '>=', $this->from->toDateString())
            ->selectRaw('listing_id, SUM(views) as n')->groupBy('listing_id')->pluck('n', 'listing_id');
        $enquiries = Inquiry::where('created_at', '>=', $this->from)
            ->selectRaw('listing_id, COUNT(*) as n')->groupBy('listing_id')->pluck('n', 'listing_id');

        $ids = $views->keys()->merge($enquiries->keys())->unique();

        return Listing::with('category')->whereIn('id', $ids)->get()
            ->map(fn (Listing $l) => [
                'listing' => $l,
                'views' => (int) ($views[$l->id] ?? 0),
                'enquiries' => (int) ($enquiries[$l->id] ?? 0),
            ])
            ->map(fn ($r) => $r + ['rate' => $r['views'] > 0 ? round($r['enquiries'] / $r['views'] * 100, 1) : null])
            ->sortByDesc(fn ($r) => [$r['views'], $r['enquiries']])
            ->take($limit)->values()->all();
    }

    public function enquiriesByCategory(): array
    {
        return Inquiry::where('inquiries.created_at', '>=', $this->from)
            ->join('listings', 'listings.id', '=', 'inquiries.listing_id')
            ->join('categories', 'categories.id', '=', 'listings.category_id')
            ->selectRaw('categories.name as name, COUNT(*) as n')
            ->groupBy('categories.name')->orderByDesc('n')
            ->pluck('n', 'name')->map(fn ($n) => (int) $n)->all();
    }

    public function supply(): array
    {
        return [
            'new_owners' => $this->compare(fn ($a, $b) => User::whereHas('role', fn ($q) => $q->where('slug', 'owner'))->where('created_at', '>=', $a)->where('created_at', '<', $b)->count()),
            'new_users' => $this->compare(fn ($a, $b) => User::where('created_at', '>=', $a)->where('created_at', '<', $b)->count()),
            'new_listings' => $this->compare(fn ($a, $b) => Listing::where('created_at', '>=', $a)->where('created_at', '<', $b)->count()),
            'live_by_category' => Listing::approved()->join('categories', 'categories.id', '=', 'listings.category_id')
                ->selectRaw('categories.name as name, COUNT(*) as n')->groupBy('categories.name')->orderByDesc('n')
                ->pluck('n', 'name')->map(fn ($n) => (int) $n)->all(),
            'live' => Listing::approved()->count(),
            'verified' => Listing::approved()->where('is_verified', true)->count(),
        ];
    }

    public function revenue(): array
    {
        return [
            'plan_interest' => $this->compare(fn ($a, $b) => PlanInterest::where('created_at', '>=', $a)->where('created_at', '<', $b)->count()),
            'plan_interest_total' => PlanInterest::count(),
            'plan_interest_by_plan' => PlanInterest::selectRaw('plan, COUNT(*) as n')->groupBy('plan')->pluck('n', 'plan')->map(fn ($n) => (int) $n)->all(),
            'paid_listings' => Listing::approved()->whereNotNull('payment_received_at')->count(),
            'newsletter' => NewsletterSubscriber::whereNotNull('confirmed_at')->count(),
            'newsletter_new' => $this->compare(fn ($a, $b) => NewsletterSubscriber::whereNotNull('confirmed_at')->where('confirmed_at', '>=', $a)->where('confirmed_at', '<', $b)->count()),
        ];
    }

    public function costs(): array
    {
        $monthStart = CarbonImmutable::today()->startOfMonth();
        $costs = [
            'map_hits' => MapApiUsageLog::where('usage_date', '>=', $monthStart->toDateString())
                ->selectRaw('usage_type, SUM(hits) as n')->groupBy('usage_type')->pluck('n', 'usage_type')->map(fn ($n) => (int) $n)->all(),
            'ai' => null,
        ];

        // AI spend ledger (added with the listing writer follow-up). Skipped until that table exists.
        if (class_exists(\App\Models\AiUsage::class) && Schema::hasTable('ai_usage')) {
            $costs['ai'] = [
                'today' => (float) \App\Models\AiUsage::where('created_at', '>=', CarbonImmutable::today())->sum('cost_usd'),
                'month' => (float) \App\Models\AiUsage::where('created_at', '>=', $monthStart)->sum('cost_usd'),
                'month_calls' => \App\Models\AiUsage::where('created_at', '>=', $monthStart)->count(),
            ];
        }

        return $costs;
    }
}
