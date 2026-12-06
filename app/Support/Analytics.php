<?php

namespace App\Support;

/**
 * Server-side queue for Google Analytics events. A controller queues an event
 * (an enquiry sent, a sign-up), and the next public page rendered for that
 * visitor sends it, but only if they accepted analytics cookies.
 *
 * Never put personal data in params: no names, emails or phone numbers.
 */
class Analytics
{
    private const KEY = '_analytics_events';

    public static function enabled(): bool
    {
        return filled(config('services.ga4.measurement_id'));
    }

    /** @param array<string, string|int|float|bool|null> $params */
    public static function queue(string $event, array $params = []): void
    {
        if (! self::enabled() || ! app()->bound('session')) {
            return;
        }

        $events = session()->get(self::KEY, []);
        $events[] = [$event, array_filter($params, fn ($v) => $v !== null && $v !== '')];
        session()->put(self::KEY, array_slice($events, -10));
    }

    /** @return array<int, array{0: string, 1: array}> */
    public static function pull(): array
    {
        return app()->bound('session') ? (array) session()->pull(self::KEY, []) : [];
    }

    /** Analytics is skipped for admins so our own browsing doesn't count. */
    public static function shouldTrack(): bool
    {
        if (! self::enabled()) {
            return false;
        }
        $user = auth()->user();

        return ! ($user && method_exists($user, 'isAdmin') && $user->isAdmin());
    }

    /** Non-personal context for a listing, shared by view and lead events. */
    public static function listingParams($listing): array
    {
        return [
            'listing_id' => $listing->id,
            'listing_name' => $listing->title,
            'listing_category' => $listing->category?->slug,
            'listing_area' => $listing->area?->name,
        ];
    }
}
