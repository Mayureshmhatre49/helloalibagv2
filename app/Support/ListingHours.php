<?php

namespace App\Support;

use Carbon\Carbon;

/** Opening hours stored on listings as "HH:MM" opens_at / closes_at, plus closed_on days. */
class ListingHours
{
    /** "10:00 AM – 7:00 PM", or null when either time is missing. */
    public static function range(?string $opens, ?string $closes): ?string
    {
        if (! $opens || ! $closes) {
            return null;
        }

        return self::format($opens) . ' – ' . self::format($closes);
    }

    public static function format(string $time): string
    {
        try {
            return Carbon::parse($time)->format('g:i A');
        } catch (\Throwable) {
            return $time;
        }
    }

    /**
     * Status line for "now" in India: ['open' => bool|null, 'text' => '…'].
     * $closedOn holds day keys such as "mon", "tue".
     */
    public static function status(?string $opens, ?string $closes, array $closedOn = [], ?Carbon $now = null): ?array
    {
        if (! $opens || ! $closes) {
            return null;
        }
        $now = ($now ?? Carbon::now('Asia/Kolkata'))->copy();

        try {
            $open  = Carbon::parse($opens, $now->timezone)->setDateFrom($now);
            $close = Carbon::parse($closes, $now->timezone)->setDateFrom($now);
        } catch (\Throwable) {
            return null;
        }

        if (in_array(strtolower($now->format('D')), array_map('strtolower', $closedOn), true)) {
            return ['open' => false, 'text' => 'Closed today'];
        }

        // Past midnight closing, e.g. 18:00 – 01:00.
        $isOpen = $close->lessThanOrEqualTo($open)
            ? ($now->gte($open) || $now->lt($close))
            : $now->between($open, $close);

        return $isOpen
            ? ['open' => true, 'text' => 'Open now · closes ' . self::format($closes)]
            : ['open' => false, 'text' => 'Closed now · opens ' . self::format($opens)];
    }
}
