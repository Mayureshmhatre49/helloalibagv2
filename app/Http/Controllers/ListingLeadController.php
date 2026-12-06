<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\ListingLead;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

/**
 * Receives navigator.sendBeacon() pings when a visitor taps a listing's
 * WhatsApp or Call button. Needs no cookie or CSRF token (a beacon from a
 * cached page may carry a stale one); instead the request must come from our
 * own pages (Origin / Sec-Fetch-Site), and the route is rate-limited.
 */
class ListingLeadController extends Controller
{
    /** Repeat taps on the same button within this many seconds count once. */
    private const DEDUPE_SECONDS = 30;

    public function store(Request $request): Response
    {
        if (! $this->fromOurSite($request)) {
            return response()->noContent(403);
        }

        $data = $request->validate([
            'listing' => ['required', 'integer', 'min:1'],
            'method' => ['required', Rule::in(ListingLead::METHODS)],
            'path' => ['nullable', 'string', 'max:2000'],
        ]);

        $listing = Listing::approved()->find($data['listing']);
        if (! $listing || $this->isInsider($listing)) {
            return response()->noContent();
        }

        // Double taps and the phone bar + card buttons firing together count once.
        // The key is a keyed hash held briefly in cache, never stored with the lead.
        $key = 'lead:' . hash_hmac('sha256', $request->ip() . '|' . $listing->id . '|' . $data['method'], (string) config('app.key'));
        if (! Cache::add($key, 1, self::DEDUPE_SECONDS)) {
            return response()->noContent();
        }

        ListingLead::create([
            'listing_id' => $listing->id,
            'method' => $data['method'],
            'referrer_path' => $this->cleanPath($data['path'] ?? null),
        ]);

        return response()->noContent();
    }

    /** Reject cross-site posts so other sites can't inflate counts from visitors' browsers. */
    private function fromOurSite(Request $request): bool
    {
        $site = $request->headers->get('Sec-Fetch-Site');
        if ($site !== null && ! in_array($site, ['same-origin', 'none'], true)) {
            return false;
        }

        $origin = $request->headers->get('Origin');
        if ($origin !== null && $origin !== 'null') {
            return parse_url($origin, PHP_URL_HOST) === $request->getHost();
        }

        return $origin === null;
    }

    /** Admins and the listing's own owner testing their buttons don't count. */
    private function isInsider(Listing $listing): bool
    {
        $user = auth()->user();

        return $user && ($user->isAdmin() || $user->id === $listing->created_by);
    }

    /** Path only: no query string or fragment, which could carry personal data. */
    private function cleanPath(?string $path): ?string
    {
        if (! is_string($path) || ! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return null;
        }
        $path = strtok($path, '?#') ?: '/';

        return mb_substr($path, 0, 255);
    }
}
